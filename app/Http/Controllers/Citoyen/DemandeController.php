<?php

namespace App\Http\Controllers\Citoyen;

use App\Enums\StatutDemande;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDemandeRequest;
use App\Http\Requests\UpdateDemandeRequest;
use App\Models\Commune;
use App\Models\Demande;
use App\Models\TypePiece;
use App\Services\AuditService;
use App\Services\DemandeWorkflowService;
use App\Services\PieceService;
use App\Services\SignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DemandeController extends Controller
{
    public function __construct(
        private DemandeWorkflowService $workflow,
        private PieceService $pieces,
    ) {}

    public function index(Request $request)
    {
        return Inertia::render('Citoyen/Demandes/Index', [
            'demandes' => $request->user()->demandes()
                ->with('commune:id,nom_fr', 'certificat:id,demande_id,numero')
                ->latest()->paginate(10),
        ]);
    }

    public function create()
    {
        return Inertia::render('Citoyen/Demandes/Create', [
            'communes' => Commune::orderBy('nom_fr')->get(['id', 'nom_fr', 'wilaya']),
            'wilayas' => config('wilayas'),
            'pieceScannee' => TypePiece::where('code', 'pieces_scannees')
                ->where('est_actif', true)
                ->first(['id', 'libelle']),
        ]);
    }

    public function store(StoreDemandeRequest $request)
    {
        $demande = DB::transaction(function () use ($request) {
            $data = $request->validated();

            $commune = Commune::resoudre($data['commune'], $data['wilaya']);

            $demande = Demande::create([
                'reference' => 'TMP-'.bin2hex(random_bytes(8)),
                'user_id' => $request->user()->id,
                'commune_id' => $commune->id,
                'statut' => StatutDemande::Brouillon,
                'adresse_residence' => $data['adresse_residence'],
                'date_debut_hebergement' => $data['date_debut_hebergement'],
                'observations' => $data['observations'] ?? null,
            ]);

            $demande->update(['reference' => sprintf('DR-%s-%06d', now()->format('Y'), $demande->id)]);
            $demande->hebergeur()->create($data['hebergeur']);
            $demande->historique()->create(['user_id' => $request->user()->id, 'nouveau_statut' => 'brouillon']);

            AuditService::log('demande.creee', $demande);

            return $demande;
        });

        // Le scan obligatoire est stocké sur le disque privé, rattaché au type dédié.
        // firstOrCreate garantit qu'un type désactivé ou supprimé ne fasse pas perdre le fichier.
        $typeScan = TypePiece::firstOrCreate(
            ['code' => 'pieces_scannees'],
            [
                'libelle' => 'Les pièces justificatives scannées',
                'concerne' => TypePiece::CONCERNE_HEBERGE,
                'obligatoire' => true,
                'est_actif' => true,
            ],
        );

        if ($request->hasFile('piece_scannee')) {
            $this->pieces->stocker($demande, $typeScan->id, $request->file('piece_scannee'));
        }

        return redirect()->route('citoyen.demandes.show', $demande)
            ->with('success', 'Brouillon enregistré avec les pièces justificatives scannées. Vérifiez le dossier puis soumettez-le.');
    }

    public function show(Demande $demande)
    {
        $this->authorize('view', $demande);

        $demande->load([
            'demandeur:id,nom,prenom,nin',
            'commune',
            'hebergeur',
            'piecesJointes.typePiece',
            'decisions',
            'historique.auteur:id,nom,prenom',
            'certificat',
            'attestation',
        ]);

        $signatures = app(SignatureService::class);

        return Inertia::render('Citoyen/Demandes/Show', [
            'demande' => $demande,
            'typesPieces' => TypePiece::actifs()->get(),
            'attestation' => $demande->attestation ? [
                'signataire_nom' => $demande->attestation->signataire_nom,
                'signataire_heberge_nom' => $demande->attestation->signataire_heberge_nom,
                'signature_hebergeur' => $signatures->dataUrl($demande->attestation->signature_hebergeur_path),
                'signature_heberge' => $signatures->dataUrl($demande->attestation->signature_heberge_path),
                'lieu_signature' => $demande->attestation->lieu_signature,
                'date_signature' => $demande->attestation->date_signature?->format('Y-m-d'),
                'lien_parente' => $demande->attestation->lien_parente,
            ] : null,
        ]);
    }

    public function edit(Demande $demande)
    {
        $this->authorize('update', $demande);

        return Inertia::render('Citoyen/Demandes/Edit', [
            'demande' => $demande->load('hebergeur', 'commune:id,nom_fr,wilaya'),
            'communes' => Commune::orderBy('nom_fr')->get(['id', 'nom_fr', 'wilaya']),
            'wilayas' => config('wilayas'),
        ]);
    }

    public function update(UpdateDemandeRequest $request, Demande $demande)
    {
        $data = $request->validated();

        DB::transaction(function () use ($demande, $data) {
            $commune = Commune::resoudre($data['commune'], $data['wilaya']);

            $demande->update(collect($data)
                ->except(['hebergeur', 'commune', 'wilaya'])
                ->put('commune_id', $commune->id)
                ->all());

            $demande->hebergeur()->updateOrCreate(['demande_id' => $demande->id], $data['hebergeur']);
        });

        AuditService::log('demande.modifiee', $demande);

        return back()->with('success', 'Demande mise à jour.');
    }

    public function destroy(Demande $demande)
    {
        $this->authorize('delete', $demande);
        $demande->delete();
        AuditService::log('demande.supprimee', $demande);

        return redirect()->route('citoyen.demandes.index');
    }

    /** Soumission : vérifie que toutes les pièces obligatoires sont présentes. */
    public function soumettre(Request $request, Demande $demande)
    {
        $this->authorize('update', $demande);

        $manquantes = $demande->piecesObligatoiresManquantes();

        if ($manquantes->isNotEmpty()) {
            return back()->withErrors(['pieces' => 'Pièces manquantes : '.$manquantes->implode(', ')]);
        }

        $this->workflow->transition($demande, StatutDemande::Soumise, $request->user(), 'Demande soumise');

        return redirect()->route('citoyen.demandes.show', $demande)->with('success', 'Demande soumise.');
    }
}
