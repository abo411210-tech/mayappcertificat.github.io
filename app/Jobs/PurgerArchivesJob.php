<?php

namespace App\Jobs;

use App\Models\Archive;
use App\Services\AuditService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PurgerArchivesJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 600;

    public int $uniqueFor = 3600;

    public function handle(): void
    {
        $total = 0;

        Archive::purgeables()->chunkById(200, function ($archives) use (&$total) {
            foreach ($archives as $archive) {
                AuditService::log('Purger.archivees', $archive, [
                    'demande_id' => $archive->demande_id,
                ]);

                // Le modèle Archive supprime le fichier physique lors de la suppression.
                $archive->delete();
                $total++;
            }
        });

        Log::info("Purge terminée : {$total} archive(s).");
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function failed(\Throwable $e): void
    {
        Log::error('PurgerArchivesJob a échoué : '.$e->getMessage());
    }
}
