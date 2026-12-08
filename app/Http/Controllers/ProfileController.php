<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    /**
     * Affiche le formulaire de profil.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'status' => session('status'),
        ]);
    }

    /**
     * Met à jour les informations du profil.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($user->isDirty()) {
            DB::transaction(function () use ($user) {
                $user->save();
                AuditService::log('profil.modifie', $user);
            });
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'profile-updated')
            ->with('success', 'Votre profil a été mis à jour.');
    }

    /**
     * Supprime le compte de l'utilisateur connecté.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Empêche de supprimer le dernier administrateur
        if ($user->role?->nom === 'admin'
            && User::whereHas('role', fn ($q) => $q->where('nom', 'admin'))->count() <= 1) {
            abort(422, 'Impossible de supprimer le dernier administrateur.');
        }

        DB::transaction(function () use ($user) {
            AuditService::log('profil.supprime', $user); // avant la suppression
            $user->delete();
        });

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Votre compte a été supprimé.');
    }
}
