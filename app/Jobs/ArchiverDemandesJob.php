<?php

namespace App\Jobs;

use App\Enums\StatutDemande;
use App\Models\Demande;
use App\Services\ArchiveService;
use App\Services\AuditService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ArchiverDemandesJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 600;

    public int $uniqueFor = 3600;

    public function __construct(private int $delaiJours = 365) {}

    public function handle(ArchiveService $archives): void
    {
        $total = 0;
        $conservation = (int) config('archivage.conservation_annees', 10);

        Demande::query()
            // Seuls les dossiers clos (certificat délivré ou demande rejetée) sont archivés.
            ->whereIn('statut', [StatutDemande::Delivree, StatutDemande::Rejetee])
            ->whereNotNull('traitee_at')
            ->where('traitee_at', '<', now()->subDays($this->delaiJours))
            ->whereDoesntHave('archive')
            ->chunkById(200, function ($demandes) use ($archives, $conservation, &$total) {
                foreach ($demandes as $demande) {
                    try {
                        $archives->archiver($demande, $conservation);
                        $total++;
                    } catch (\Throwable $e) {
                        Log::warning("Archivage impossible pour la demande #{$demande->id} : {$e->getMessage()}");
                    }
                }
            });

        AuditService::log('demandes.archivees', null, ['total' => $total]);
        Log::info("Archivage terminé : {$total} demande(s).");
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function failed(\Throwable $e): void
    {
        Log::error('ArchiverDemandesJob a échoué : '.$e->getMessage());
    }
}
