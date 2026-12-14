<?php

namespace App\Providers;

use App\Session\CustomDatabaseSessionHandler;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Derrière un proxy TLS (Laravel Cloud, Cloudflare...), les URLs générées
        // doivent rester en HTTPS. On se base sur APP_URL en production et sur
        // l'en-tête X-Forwarded-Proto pour les tunnels/proxys en local.
        $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null;

        if (str_starts_with((string) config('app.url'), 'https://') || $forwardedProto === 'https') {
            URL::forceScheme('https');
        }

        Session::extend('custom-database', function ($app) {
            $table = $app['config']->get('session.table');
            $lifetime = $app['config']->get('session.lifetime');
            $connection = $app['db']->connection($app['config']->get('session.connection'));

            return new CustomDatabaseSessionHandler($connection, $table, $lifetime, $app);
        });
    }
}
