<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Agent;
use App\Http\Controllers\Citoyen;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

// --- Public ---
Route::view('/', 'welcome')->name('accueil');

Route::get('/verification/{code}', [VerificationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('certificats.verifier');

// --- Authentifié (Fortify gère login / 2FA / reset / vérif. e-mail) ---
// La vérification de l'e-mail ne bloque la connexion que si elle est
// explicitement exigée (SMTP opérationnel). Voir config/auth.php.
$middlewaresAuth = ['auth', 'track.login'];

if (config('auth.exiger_verification_email')) {
    $middlewaresAuth[] = 'verified';
}

Route::middleware($middlewaresAuth)->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Ancienne URL conservée : redirige vers /dashboard
    Route::redirect('/tableau-de-bord', '/dashboard');

    // Espace citoyen
    Route::middleware('role:citoyen')->prefix('citoyen')->name('citoyen.')->group(function () {
        Route::resource('demandes', Citoyen\DemandeController::class);
        Route::post('demandes/{demande}/soumettre', [Citoyen\DemandeController::class, 'soumettre'])->name('demandes.soumettre');
        Route::post('demandes/{demande}/pieces', [Citoyen\PieceJointeController::class, 'store'])->name('pieces.store');
        Route::post('demandes/{demande}/attestation', [Citoyen\AttestationController::class, 'store'])->name('attestation.store');
        Route::delete('demandes/{demande}/pieces/{piece}', [Citoyen\PieceJointeController::class, 'destroy'])->name('pieces.destroy');
        Route::get('demandes/{demande}/certificat', [Citoyen\CertificatController::class, 'download'])->name('certificat.download');
    });

    // Téléchargement d'une pièce (citoyen propriétaire ou agent) — contrôlé par la policy
    Route::get('demandes/{demande}/pieces/{piece}', [Citoyen\PieceJointeController::class, 'download'])->name('pieces.download');

    // Espace agent (accueil → chef de service → signataire)
    Route::middleware('role:agent_accueil,chef_service,signataire,admin')->prefix('agent')->name('agent.')->group(function () {
        Route::get('demandes', [Agent\DemandeController::class, 'index'])->name('demandes.index');
        Route::get('demandes/{demande}', [Agent\DemandeController::class, 'show'])->name('demandes.show');
        Route::post('demandes/{demande}/prendre-en-charge', [Agent\DemandeController::class, 'prendreEnCharge'])->name('demandes.prendre');
        Route::patch('demandes/{demande}/pieces/{piece}/verifier', [Agent\DemandeController::class, 'verifierPiece'])->name('pieces.verifier');
        Route::post('demandes/{demande}/decider', [Agent\DemandeController::class, 'decider'])->name('demandes.decider');
        Route::post('demandes/{demande}/delivrer', [Agent\DemandeController::class, 'delivrer'])->name('demandes.delivrer');
        Route::get('demandes/{demande}/certificat', [Citoyen\CertificatController::class, 'download'])->name('certificat.download');
    });

    // Administration
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', Admin\UserController::class)->except('show');

        // Valider manuellement l'adresse e-mail d'un compte (sans SMTP).
        Route::post('users/{user}/verifier-email', [Admin\UserController::class, 'verifierEmail'])
            ->name('users.verifier-email');

        // Routes explicites déclarées avant le resource : sinon « create » serait
        // capturé comme un identifiant par PUT|PATCH /communes/{commune}.
        Route::get('communes/create', [Admin\CommuneController::class, 'create'])->name('communes.create');
        Route::get('communes/{commune}/edit', [Admin\CommuneController::class, 'edit'])->name('communes.edit');
        Route::resource('communes', Admin\CommuneController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('type-pieces/create', [Admin\TypePieceController::class, 'create'])->name('type-pieces.create');
        Route::get('type-pieces/{typePiece}/edit', [Admin\TypePieceController::class, 'edit'])->name('type-pieces.edit');
        Route::resource('type-pieces', Admin\TypePieceController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['type-pieces' => 'typePiece']);

        // Certificats : consultation, téléchargement et révocation.
        Route::get('certificats', [Admin\CertificatController::class, 'index'])->name('certificats.index');
        Route::get('certificats/{certificat}/download', [Admin\CertificatController::class, 'download'])->name('certificats.download');
        Route::post('certificats/{certificat}/revoquer', [Admin\CertificatController::class, 'revoquer'])->name('certificats.revoquer');

        // Archives : consultation, contrôle d'intégrité et téléchargement.
        Route::get('archives', [Admin\ArchiveController::class, 'index'])->name('archives.index');
        Route::get('archives/{archive}/download', [Admin\ArchiveController::class, 'download'])->name('archives.download');

        Route::get('audit', [Admin\AuditController::class, 'index'])->name('audit.index');
    });

    // Profil utilisateur
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Routes d'authentification complémentaires (les parcours standards sont gérés par Fortify).
require __DIR__.'/auth.php';
