<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Contrôle de sécurité à lancer avant (ou juste après) une mise en production.
 * Sort en erreur si un point critique n'est pas conforme.
 */
class VerifierProduction extends Command
{
    protected $signature = 'app:verifier-production';

    protected $description = 'Vérifie la configuration de sécurité avant une mise en production.';

    public function handle(): int
    {
        $verifications = [
            $this->verifier(fn () => app()->isProduction(), 'APP_ENV = production', 'APP_ENV vaut « '.config('app.env').' ».', true),
            $this->verifier(fn () => config('app.debug') === false, 'APP_DEBUG désactivé', 'APP_DEBUG doit être false en production.', true),
            $this->verifier(fn () => filled(config('app.key')), 'APP_KEY définie', 'Générer la clé : php artisan key:generate --show', true),
            $this->verifier(fn () => str_starts_with((string) config('app.url'), 'https://'), 'APP_URL en HTTPS', 'APP_URL doit commencer par https://.', true),
            $this->verifier(
                fn () => filled(config('certificats.url_verification'))
                    && str_starts_with((string) config('certificats.url_verification'), 'https://'),
                'URL des QR codes en HTTPS',
                'CERTIFICAT_VERIFICATION_URL doit être une adresse https:// publique.',
                true,
            ),
            $this->verifier(
                fn () => $this->hoteVerificationResolu(),
                'Le domaine des QR codes existe dans le DNS',
                'Le domaine de CERTIFICAT_VERIFICATION_URL ne résout pas : enregistrer le domaine et son DNS avant de générer des certificats.',
                true,
            ),
            $this->verifier(
                fn () => $this->pageVerificationAccessible(),
                'La page de vérification répond publiquement',
                'CERTIFICAT_VERIFICATION_URL ne répond pas en HTTPS (code 2xx) depuis ce serveur.',
                true,
            ),
            $this->verifier(fn () => config('session.secure') === true, 'Cookies de session sécurisés', 'SESSION_SECURE_COOKIE doit être true.', true),
            $this->verifier(fn () => config('mail.default') !== 'log', 'Envoi réel des emails', 'MAIL_MAILER=log n’envoie rien : configurer un vrai SMTP.', true),
            $this->verifier(fn () => config('queue.default') !== 'sync', 'File d’attente asynchrone', 'QUEUE_CONNECTION=sync bloque les notifications pendant les requêtes.', false),
            $this->verifier(fn () => is_writable(storage_path()), 'Dossier storage/ accessible en écriture', 'Corriger les droits de storage/.', true),
            $this->verifier(fn () => is_writable(base_path('bootstrap/cache')), 'Dossier bootstrap/cache/ accessible en écriture', 'Corriger les droits de bootstrap/cache/.', true),
            $this->verifier(fn () => $this->baseDeDonneesAccessible(), 'Connexion à la base de données', 'Vérifier les variables DB_* et le serveur MySQL.', true),
            $this->verifier(fn () => $this->expediteurConfigure(), 'Expéditeur des emails configuré', 'MAIL_FROM_ADDRESS ne doit pas rester « hello@example.com ».', false),
        ];

        $this->newLine();
        foreach ($verifications as $verification) {
            $this->line(sprintf(
                ' %s %s%s',
                $verification['ok'] ? '<fg=green>✓</>' : ($verification['critique'] ? '<fg=red>✗</>' : '<fg=yellow>!</>'),
                $verification['libelle'],
                $verification['ok'] ? '' : ' — '.$verification['conseil'],
            ));
        }

        $echecs = collect($verifications)->filter(fn ($v) => ! $v['ok'] && $v['critique']);

        $this->newLine();
        if ($echecs->isNotEmpty()) {
            $this->error("{$echecs->count()} point(s) critique(s) à corriger avant la mise en production.");

            return self::FAILURE;
        }

        $this->info('Configuration de production conforme.');

        return self::SUCCESS;
    }

    private function verifier(callable $controle, string $libelle, string $conseil, bool $critique): array
    {
        try {
            $ok = (bool) $controle();
        } catch (Throwable) {
            $ok = false;
        }

        return compact('ok', 'libelle', 'conseil', 'critique');
    }

    private function baseDeDonneesAccessible(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function expediteurConfigure(): bool
    {
        $adresse = (string) config('mail.from.address');

        return filled($adresse)
            && ! in_array($adresse, ['hello@example.com', 'example@example.com'], true);
    }

    private function hoteVerification(): string
    {
        $hote = parse_url((string) config('certificats.url_verification'), PHP_URL_HOST);

        return is_string($hote) ? $hote : '';
    }

    /** Un QR code vers un domaine inexistant (NXDOMAIN) est un certificat invalide. */
    private function hoteVerificationResolu(): bool
    {
        $hote = $this->hoteVerification();

        if ($hote === '') {
            return false;
        }

        $enregistrements = @dns_get_record($hote, DNS_A | DNS_AAAA);

        if (is_array($enregistrements) && $enregistrements !== []) {
            return true;
        }

        return filter_var(gethostbyname($hote), FILTER_VALIDATE_IP) !== false;
    }

    private function pageVerificationAccessible(): bool
    {
        $url = rtrim((string) config('certificats.url_verification'), '/').'/';

        $contexte = stream_context_create([
            'http' => ['method' => 'GET', 'timeout' => 5, 'ignore_errors' => true],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);

        $entetes = @get_headers($url, true, $contexte);

        return is_array($entetes)
            && isset($entetes[0])
            && is_string($entetes[0])
            && preg_match('#^HTTP/\S+\s+2\d\d#', $entetes[0]) === 1;
    }
}
