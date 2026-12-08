<?php

use App\Jobs\ArchiverDemandesJob;
use App\Jobs\PurgerArchivesJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

// Nécessite le cron : * * * * * cd /chemin/projet && php artisan schedule:run >> /dev/null 2>&1

$tz = 'Africa/Algiers';

// 1. Archivage quotidien (le chevauchement est géré par ShouldBeUnique sur le job)
Schedule::job(new ArchiverDemandesJob((int) config('archivage.delai_jours')), 'default')
    ->name('archiver-demandes')
    ->dailyAt('02:00')
    ->timezone($tz)
    ->onOneServer();

// 2. Purge hebdomadaire des archives arrivées à échéance
Schedule::job(new PurgerArchivesJob, 'default')
    ->name('purger-archives')
    ->weeklyOn(0, '03:00') // dimanche
    ->timezone($tz)
    ->onOneServer();

// 3. Vérification hebdomadaire de l'intégrité (SHA-256) des archives
Schedule::command('archives:verifier')
    ->name('verifier-archives')
    ->weeklyOn(1, '04:00') // lundi
    ->timezone($tz)
    ->withoutOverlapping(expiresAt: 120) // efficace ici : la commande s'exécute dans le scheduler
    ->onOneServer()
    ->onFailure(fn () => Log::critical('Anomalie détectée lors de la vérification des archives.'));

// 4. Nettoyage technique
Schedule::command('queue:prune-failed --hours=720')
    ->name('nettoyer-jobs-echoues')
    ->dailyAt('04:30')
    ->timezone($tz);

Schedule::command('auth:clear-resets')
    ->name('nettoyer-jetons-reinitialisation')
    ->dailyAt('04:45')
    ->timezone($tz);
