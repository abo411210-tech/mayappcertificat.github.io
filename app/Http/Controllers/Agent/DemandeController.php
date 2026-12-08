<?php

namespace App\Http\Controllers\Agent;

use App\Enums\StatutDemande;
use App\Http\Controllers\Controller;
use App\Http\Requests\DecisionRequest;
use App\Http\Requests\VerifierPieceRequest;
use App\Models\Demande;
use App\Models\PieceJointe;
use App\Models\Role;
use App\Services\AuditService;
use App\Services\CertificatService;
use App\Services\DemandeWorkflowService;
use App\Services\SignatureService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class DemandeController extends Controller
{
    public function __construct(private DemandeWorkflowService $workflow) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $demandes = Demande::with(['demandeur:id,nom,prenom', 'commune:id,nom_fr'])
            ->when(! $user->aRole('admin'), fn ($q) => $q->where('commune_id', $user->commune_id))
            ->when($request->statut, fn ($q, $s) => $q->where('statut', $s))
            ->when($request->q, fn ($q, $s) => $q->where('reference', 'like', "%{$s}%"))
            ->where('statut', '!=', StatutDemande::Brouillon)
            ->latest('soumise_at')->paginate(15)->withQueryString();

        return Inertia::render('Agent/Demandes/Index', [
            'demandes' => $demandes,
            'filtres' => $request->only('statut', 'q'),
            'statuts' => collect(StatutDemande::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->libelle()]),
        ]);
    }

    public function show(Demande $demande)
    {
        $this->authorize('traiter', $demande);
        AuditService::log('demande.consultee', $demande);

        return Inertia::render('Agent/Demandes/Show', [
            'demande' => $demande->load(['demandeur', 'commune', 'hebergeur', 'piecesJointes.typePiece', 'decisions.agent:id,nom,prenom', 'historique.auteur:id,nom,prenom', 'certificat']),
            'signatureSignataire' => app(SignatureService::class)->dataUrl(request()->user()->signature_path),
        ]);
    }

    /** Agent d'accueil : prend en charge la demande (soumise → en_verification). */
    public function prendreEnCharge(Request $request, Demande $demande)
    {
        $this->authorize('traiter', $demande);
        abort_unless($request->user()->aRole('agent_accueil', 'chef_service'), 403);

        $this->workflow->transition($demande, StatutDemande::EnVerification, $request->user(), 'Prise en charge');

        return back()->with('success', 'Demande prise en charge.');
    }

    public function verifierPiece(VerifierPieceRequest $request, Demande $demande, PieceJointe $piece)
    {
        $this->authorize('traiter', $demande);
        abort_unless($request->user()->aRole(Role::AGENT_ACCUEIL, Role::CHEF_SERVICE), 403);
        abort_unless($piece->demande_id === $demande->id, 404);

        $piece->update([
            ...$request->validated(),
            'verifie_par' => $request->user()->id,
            'verifie_at' => now(),
        ]);
        AuditService::log('piece.verifiee', $piece, ['statut' => $piece->statut_verification]);

        return back();
    }

    /** Chef de service : valide ou rejette, toujours avec un motif. */
    public function decider(DecisionRequest $request, Demande $demande)
    {
        $this->authorize('traiter', $demande);
        abort_unless($request->user()->aRole(Role::CHEF_SERVICE), 403);

        if ($request->decision === 'validee' && $demande->piecesJointes()->where('statut_verification', '!=', 'conforme')->exists()) {
            return back()->withErrors(['decision' => 'Toutes les pièces doivent être conformes pour valider.']);
        }

        $this->workflow->decider($demande, $request->user(), $request->decision, $request->motif);

        return back()->with('success', 'Décision enregistrée.');
    }

    /** Signataire délégué : appose sa signature électronique et émet le certificat PDF avec QR code. */
    public function delivrer(
        Request $request,
        Demande $demande,
        CertificatService $certificats,
        SignatureService $signatures,
    ) {
        $this->authorize('traiter', $demande);
        abort_unless($request->user()->aRole('signataire'), 403);

        $request->validate([
            'signature' => ['nullable', 'string', 'max:2100000'],
        ], [], ['signature' => 'signature du signataire']);

        $signataire = $request->user();

        if (! $request->filled('signature') && ! $signataire->signature_path) {
            throw ValidationException::withMessages([
                'signature' => 'Vous devez apposer votre signature électronique avant de délivrer le certificat.',
            ]);
        }

        if ($request->filled('signature')) {
            $chemin = "signatures/utilisateurs/{$signataire->id}.png";
            $signatures->enregistrer($request->input('signature'), $chemin, 'signature');
            $signataire->update(['signature_path' => $chemin]);
        }

        $certificats->emettre($demande, $signataire);

        return back()->with('success', 'Certificat délivré et signé électroniquement.');
    }
}
