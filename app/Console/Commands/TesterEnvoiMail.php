<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TesterEnvoiMail extends Command
{
    protected $signature = 'mail:test {email : Adresse de destination du message de test}';

    protected $description = 'Envoie un email de test pour vérifier la configuration SMTP (Gmail, OVH…).';

    public function handle(): int
    {
        $email = $this->argument('email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Adresse email invalide : {$email}");

            return self::FAILURE;
        }

        $this->info('Configuration utilisée : '.config('mail.default').' ('.config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port').')');

        try {
            Mail::raw(
                "Ceci est un email de test envoyé par l'application de gestion des certificats de résidence.\n\n"
                .'Date : '.now()->format('d/m/Y à H:i:s')."\n"
                .'Application : '.config('app.name')."\n\n"
                ."Si vous lisez ce message, la configuration d'envoi fonctionne.",
                function ($message) use ($email) {
                    $message->to($email)->subject('Test de configuration email — Gestion des certificats');
                },
            );
        } catch (\Throwable $exception) {
            $this->error("Échec de l'envoi : {$exception->getMessage()}");

            return self::FAILURE;
        }

        $this->info("Email de test envoyé à {$email}.");

        if (config('mail.default') === 'log') {
            $this->warn("Le pilote « log » est actif : le message a été écrit dans storage/logs/laravel.log et n'a pas été envoyé réellement.");
        }

        return self::SUCCESS;
    }
}
