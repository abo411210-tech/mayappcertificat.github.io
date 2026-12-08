<?php

namespace App\Http\Controllers;

use App\Models\Demande;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        // Chaque rôle ne voit que les demandes qu'il est autorisé à consulter.
        $demandes = Demande::visiblePour($user);

        return Inertia::render('Dashboard', [
            'stats' => [
                'total' => (clone $demandes)->count(),
                'en_attente' => (clone $demandes)->enAttente()->count(),
                'validees' => (clone $demandes)->validees()->count(),
                'rejetees' => (clone $demandes)->rejetees()->count(),
            ],
            'recentes' => $demandes
                ->latest('created_at')
                ->limit(5)
                ->get(['id', 'reference', 'statut', 'created_at']),
        ]);
    }
}
