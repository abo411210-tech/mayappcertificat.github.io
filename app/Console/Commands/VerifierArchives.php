<?php

namespace App\Console\Commands;

use App\Models\Archive;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class VerifierArchives extends Command
{
    protected $signature = 'archives:verifier';

    protected $description = "Vérifie l'intégrité (SHA-256) des archives stockées";

    public function handle(): int
    {
        $total = 0;
        $anomalies = 0;

        Archive::query()->chunkById(200, function ($archives) use (&$total, &$anomalies) {
            foreach ($archives as $archive) {
                $total++;

                if ($archive->integre()) {
                    continue;
                }

                $anomalies++;
                $message = "Archive #{$archive->id} (demande #{$archive->demande_id}) altérée ou introuvable.";
                $this->error($message);
                Log::critical($message, ['archive_id' => $archive->id, 'demande_id' => $archive->demande_id]);
            }
        });

        $this->info("{$total} archive(s) vérifiée(s), {$anomalies} anomalie(s).");

        return $anomalies === 0 ? self::SUCCESS : self::FAILURE;
    }
}
