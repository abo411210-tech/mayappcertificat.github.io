<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

/*
|--------------------------------------------------------------------------
| Routes d'authentification
|--------------------------------------------------------------------------
|
| Les parcours standards (connexion, inscription, mot de passe oublié,
| réinitialisation, vérification d'e-mail, confirmation du mot de passe,
| double authentification et passkeys) sont entièrement pris en charge par
| Laravel Fortify (voir config/fortify.php et FortifyServiceProvider).
|
| Ce fichier ne déclare donc que les routes complémentaires propres à
| l'application. Il évite volontairement de redéclarer les routes Fortify
| afin de ne pas créer de doublons de noms (login, register, password.*,
| verification.*, deux-facteurs…).
|
*/

Route::middleware('auth')->group(function () {
    // Déconnexion par simple lien GET (Fortify expose déjà POST /logout).
    Route::get('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout.get');

    // Alias des anciennes URLs Breeze encore présentes dans des favoris/liens.
    Route::get('verify-email', fn () => redirect()->route('verification.notice'))
        ->name('verification.notice.legacy');

    Route::get('confirm-password', fn () => redirect()->route('password.confirm'))
        ->name('password.confirm.legacy');
});
