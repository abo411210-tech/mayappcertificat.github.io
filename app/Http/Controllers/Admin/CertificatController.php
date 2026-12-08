<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificat;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificatController extends Controller
{
    public function index(Request $request): Response
    {
        $terme = trim((string) $request->input('q'));

        $certificats = Certificat::with([
            'demande:id,reference,commune_id,user_id',
            'demande.demandeur:id,nom,prenom',
            'demande.commune:id,nom_fr',
            'emetteur:id,nom,prenom',
        ])
            ->when($terme !== '', function ($query) use ($terme) {
                $query->where(function ($q) use ($terme) {
                    $q->where('numero', 'like', "%{$terme}%")
                        ->orWhere('code_verification', 'like', "%{$terme}%")
                        ->orWhereHas('demande', function ($d) use ($terme) {
                            $d->where('reference', 'like', "%{$terme}%")
                                ->orWhereHas('demandeur', function ($u) use ($terme) {
                                    $u->where('nom', 'like', "%{$terme}%")
                                        ->orWhere('prenom', 'like', "%{$terme}%");
                                });
                        });
                });
            })
            ->when($request->input('statut') === 'valide', fn ($q) => $q->valides())
            ->when($request->input('statut') === 'revoque', fn ($q) => $q->revoques())
            ->when($request->input('statut') === 'expire', fn ($q) => $q->expires())
            ->latest('date_emission')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Certificat $certificat) => [
                'id' => $certificat->id,
                'numero' => $certificat->numero,
                'statut' => $certificat->statut(),
                'date_emission' => $certificat->date_emission?->toDateString(),
                'date_expiration' => $certificat->date_expiration?->toDateString(),
                'revoque_at' => $certificat->revoque_at?->toIso8601String(),
                'motif_revocation' => $certificat->motif_revocation,
                'demande' => $certificat->demande ? [
                    'id' => $certificat->demande->id,
                    'reference' => $certificat->demande->reference,
                ] : null,
                'demandeur' => $certificat->demande?->demandeur
                    ? trim($certificat->demande->demandeur->prenom.' '.$certificat->demande->demandeur->nom)
                    : null,
                'commune' => $certificat->demande?->commune?->nom_fr,
                'emetteur' => $certificat->emetteur
                    ? trim($certificat->emetteur->prenom.' '.$certificat->emetteur->nom)
                    : null,
            ]);

        return Inertia::render('Admin/Certificats/Index', [
            'certificats' => $certificats,
            'filtres' => [
                'q' => $terme,
                'statut' => $request->input('statut'),
            ],
        ]);
    }

    public function download(Certificat $certificat): StreamedResponse
    {
        abort_unless($certificat->fichierExiste(), 404, 'Le fichier du certificat est introuvable.');

        return Storage::disk(Certificat::DISK)->download(
            $certificat->chemin_pdf,
            $certificat->numero.'.pdf'
        );
    }

    public function revoquer(Request $request, Certificat $certificat): RedirectResponse
    {
        $data = $request->validate([
            'motif_revocation' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'motif_revocation.required' => 'Le motif de révocation est obligatoire.',
            'motif_revocation.min' => 'Le motif doit contenir au moins 10 caractères.',
        ]);

        if ($certificat->estRevoque()) {
            return back()->with('error', 'Ce certificat est déjà révoqué.');
        }

        $certificat->revoquer($data['motif_revocation']);

        AuditService::log('certificat.revoque', $certificat, [
            'numero' => $certificat->numero,
            'motif' => $data['motif_revocation'],
        ]);

        return back()->with('success', "Le certificat {$certificat->numero} a été révoqué.");
    }
}
