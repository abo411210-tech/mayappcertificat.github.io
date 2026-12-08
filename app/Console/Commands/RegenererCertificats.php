<?php

namespace App\Console\Commands;

use App\Models\Certificat;
use App\Services\CertificatService;
use Illuminate\Console\Command;

class RegenererCertificats extends Command
{
    protected $signature = 'certificats:regenerer
        {--commune= : Code de la commune à traiter uniquement (ex. 35001)}';

    protected $description = 'Regénère les PDF de tous les certificats délivrés avec le modèle courant (en-tête officiel, signature et cachet APC de la commune)';

    public function handle(CertificatService $certificats): int
    {
        $requete = Certificat::with(['demande.commune', 'emetteur'])->orderBy('id');

        if ($code = $this->option('commune')) {
            $requete->whereHas('demande.commune', fn ($query) => $query->where('code', $code));
        }

        $total = 0;
        $regeneres = 0;

        $requete->chunkById(100, function ($lot) use ($certificats, &$total, &$regeneres) {
            foreach ($lot as $certificat) {
                $total++;

                if (! $certificats->regenerer($certificat)) {
                    $this->warn("Certificat #{$certificat->id} ignoré : chemin PDF manquant.");

                    continue;
                }

                $regeneres++;

                $this->line(sprintf(
                    '✓ %s — %s (%s)',
                    $certificat->numero,
                    $certificat->demande->commune->nom_fr,
                    $certificat->demande->commune->wilaya,
                ));
            }
        });

        $this->info("{$regeneres} certificat(s) regénéré(s) sur {$total}.");

        return self::SUCCESS;
    }
}
