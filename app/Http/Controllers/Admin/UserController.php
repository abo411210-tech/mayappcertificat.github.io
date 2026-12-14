<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Models\Commune;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', User::class);

        return Inertia::render('Admin/Users/Index', [
            'users' => User::with('role:id,nom', 'commune:id,nom_fr')
                ->orderBy('nom')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('Admin/Users/Form', $this->formOptions());
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $user = DB::transaction(function () use ($request) {
            $user = User::create($request->validated());

            // Compte créé par l'administration : l'adresse est validée d'office,
            // aucun lien de vérification ne peut être envoyé sans SMTP.
            $user->forceFill(['email_verified_at' => now()])->save();

            AuditService::log('user.cree', $user);

            return $user;
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', "L'utilisateur {$user->nom} a été créé.");
    }

    public function edit(User $user): Response
    {
        $this->authorize('update', $user);

        return Inertia::render('Admin/Users/Form', [
            'user' => $user->only(['id', 'nom', 'prenom', 'email', 'telephone', 'nin', 'role_id', 'commune_id', 'est_actif']),
        ] + $this->formOptions());
    }

    public function update(StoreUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        DB::transaction(function () use ($user, $data) {
            $user->update($data);
            AuditService::log('user.modifie', $user);
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', "L'utilisateur {$user->nom} a été modifié.");
    }

    /**
     * Valider manuellement l'adresse e-mail d'un compte.
     *
     * Utile tant que l'envoi d'e-mails n'est pas configuré : l'administrateur
     * atteste de la validité de l'adresse et débloque l'accès du compte.
     */
    public function verifierEmail(User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        if ($user->hasVerifiedEmail()) {
            return back()->with('info', "L'adresse e-mail de {$user->nom} est déjà validée.");
        }

        DB::transaction(function () use ($user) {
            $user->forceFill(['email_verified_at' => now()])->save();
            AuditService::log('user.email_verifie', $user);
        });

        return back()->with('success', "L'adresse e-mail de {$user->nom} a été validée.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        abort_if($user->id === auth()->id(), 422, 'Vous ne pouvez pas vous supprimer.');

        DB::transaction(function () use ($user) {
            AuditService::log('user.supprime', $user); // avant la suppression
            $user->delete();
        });

        return back()->with('success', 'Utilisateur supprimé.');
    }

    private function formOptions(): array
    {
        return [
            'roles' => Role::select('id', 'nom')->orderBy('nom')->get(),
            'communes' => Commune::select('id', 'nom_fr')->orderBy('nom_fr')->get(),
        ];
    }
}
