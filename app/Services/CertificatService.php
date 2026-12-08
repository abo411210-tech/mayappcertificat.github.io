<?php

namespace App\Services;

use App\Enums\StatutDemande;
use App\Models\Certificat;
use App\Models\Demande;
use App\Models\Role;
use App\Models\User;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CertificatService
{
    public function __construct(
        private DemandeWorkflowService $workflow,
        private SignatureService $signatures,
        private CachetService $cachets,
    ) {}

    public function emettre(Demande $demande, User $signataire): Certificat
    {
        if ($demande->certificat()->exists()) {
            throw ValidationException::withMessages([
                'statut' => 'Un certificat a déjà été émis pour cette demande.',
            ]);
        }

        if ($demande->statut !== StatutDemande::Validee) {
            throw ValidationException::withMessages([
                'statut' => 'Seule une demande validée peut être délivrée.',
            ]);
        }

        return DB::transaction(function () use ($demande, $signataire) {
            $demande->loadMissing(['demandeur', 'hebergeur', 'commune']);

            $code = Str::random(48);
            $numero = sprintf('CR-%s-%s-%06d', $demande->commune->code, now()->format('Y'), $demande->id);

            $contenu = $this->pdf(
                $demande,
                $numero,
                $code,
                $this->signatures->base64($signataire->signature_path),
                now(),
            );

            $chemin = "certificats/{$demande->id}/{$numero}.pdf";
            Storage::disk(Certificat::DISK)->put($chemin, $contenu);

            $certificat = Certificat::create([
                'demande_id' => $demande->id,
                'numero' => $numero,
                'code_verification' => $code,
                'date_emission' => now()->toDateString(),
                'date_expiration' => now()->addMonths(6)->toDateString(),
                'chemin_pdf' => $chemin,
                'emis_par' => $signataire->id,
            ]);

            $this->workflow->transition($demande, StatutDemande::Delivree, $signataire, "Certificat {$numero} émis");

            return $certificat;
        });
    }

    /**
     * Regénère le PDF d'un certificat déjà délivré avec le modèle courant :
     * en-tête officiel, signature du signataire émetteur et cachet de l'APC
     * de la commune du dossier (nom et wilaya actuels).
     */
    public function regenerer(Certificat $certificat): bool
    {
        if (blank($certificat->chemin_pdf)) {
            return false;
        }

        $certificat->loadMissing(['demande.demandeur', 'demande.hebergeur', 'demande.commune', 'emetteur']);

        $signature = $this->signatures->base64($certificat->emetteur?->signature_path);

        // Si le signataire émetteur n'a plus de signature enregistrée, on
        // reprend celle d'un signataire de la même commune.
        if ($signature === null) {
            $remplacant = User::where('commune_id', $certificat->demande->commune_id)
                ->whereHas('role', fn ($query) => $query->where('nom', Role::SIGNATAIRE))
                ->whereNotNull('signature_path')
                ->first();

            $signature = $this->signatures->base64($remplacant?->signature_path);
        }

        Storage::disk(Certificat::DISK)->put(
            $certificat->chemin_pdf,
            $this->pdf(
                $certificat->demande,
                $certificat->numero,
                $certificat->code_verification,
                $signature,
                $certificat->created_at ?? now(),
            ),
        );

        return true;
    }

    /** Construit le PDF du certificat (contenu binaire). */
    private function pdf(Demande $demande, string $numero, string $code, ?string $signature, \DateTimeInterface $date): string
    {
        $qr = base64_encode(
            (new Writer(new GDLibRenderer(140, 2)))->writeString(Certificat::urlVerification($code))
        );

        return Pdf::setOption(['enable_font_subsetting' => true])->loadView('certificats.pdf', [
            'demande' => $demande,
            'numero' => $numero,
            'qr' => $qr,
            'signature' => $signature,
            'cachet' => $this->cachets->base64($demande->commune),
            'date' => $date,
        ])->setPaper('a4')->output();
    }
}
