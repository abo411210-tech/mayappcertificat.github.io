<?php

namespace App\Console\Commands;

use App\Models\Certificat;
use App\Services\CertificatService;
use Illuminate\Console\Command;

class RegenererCertificats extends Command
{
    protected $signature = 'certificats:regenerer
        {--commune= : Code de la commune à traiter uniquement (ex. 35001)}
        {--force : Regénérer même si le domaine de vérification ne résout pas}';

    protected $description = 'Regénère les PDF de tous les certificats délivrés avec le modèle courant (en-tête officiel, signature et cachet APC de la commune)';

    public function handle(CertificatService $certificats): int
    {
        $hote = parse_url((string) config('certificats.url_verification'), PHP_URL_HOST);

        // En production, un domaine qui ne résout pas produirait des QR codes morts.
        if (app()->isProduction() && filled($hote) && ! $this->domaineResolu($hote)) {
            $this->error("Le domaine « {$hote} » ne résout pas dans le DNS : les QR codes seraient inutilisables.");

            if (! $this->option('force')) {
                $this->line('Corrigez CERTIFICAT_VERIFICATION_URL, ou relancez avec --force.');

                return self::FAILURE;
            }

            $this->warn('Regénération forcée malgré un domaine non résolu.');
        }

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

    private function domaineResolu(string $hote): bool
    {
        $enregistrements = @dns_get_record($hote, DNS_A | DNS_AAAA);

        if (is_array($enregistrements) && $enregistrements !== []) {
            return true;
        }

        return filter_var(gethostbyname($hote), FILTER_VALIDATE_IP) !== false;
    }
}
