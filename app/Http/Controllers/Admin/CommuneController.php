<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommuneRequest;
use App\Http\Requests\UpdateCommuneRequest;
use App\Models\Commune;
use App\Services\AuditService;
use Inertia\Inertia;
use Inertia\Response;

class CommuneController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Communes/Index', $this->indexData());
    }

    /** Formulaire de création (même page, modale ouverte automatiquement). */
    public function create(): Response
    {
        return Inertia::render('Admin/Communes/Index', $this->indexData() + [
            'creation' => true,
        ]);
    }

    /** Formulaire de modification (même page, modale ouverte automatiquement). */
    public function edit(Commune $commune): Response
    {
        return Inertia::render('Admin/Communes/Index', $this->indexData() + [
            'edition' => $commune,
        ]);
    }

    public function store(StoreCommuneRequest $request)
    {
        $commune = Commune::create($request->validated());
        AuditService::log('commune.creee', $commune, ['code' => $commune->code]);

        return redirect()
            ->route('admin.communes.index')
            ->with('success', "La commune {$commune->nom_fr} a été créée.");
    }

    public function update(UpdateCommuneRequest $request, Commune $commune)
    {
        $commune->update($request->validated());
        AuditService::log('commune.modifiee', $commune, ['code' => $commune->code]);

        return redirect()
            ->route('admin.communes.index')
            ->with('success', "La commune {$commune->nom_fr} a été modifiée.");
    }

    public function destroy(Commune $commune)
    {
        if ($commune->demandes()->exists() || $commune->users()->exists()) {
            return back()->with('error', 'Cette commune est utilisée par des demandes ou des comptes utilisateurs : elle ne peut pas être supprimée.');
        }

        AuditService::log('commune.supprimee', $commune, ['code' => $commune->code, 'nom_fr' => $commune->nom_fr]);
        $commune->delete();

        return back()->with('success', 'Commune supprimée.');
    }

    private function indexData(): array
    {
        return [
            'communes' => Commune::orderBy('wilaya')
                ->orderBy('nom_fr')
                ->paginate(30)
                ->withQueryString(),
        ];
    }
}
