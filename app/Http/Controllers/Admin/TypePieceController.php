<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTypePieceRequest;
use App\Http\Requests\UpdateTypePieceRequest;
use App\Models\TypePiece;
use App\Services\AuditService;
use Inertia\Inertia;
use Inertia\Response;

class TypePieceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/TypePieces/Index', $this->indexData());
    }

    /** Formulaire de création (même page, modale ouverte automatiquement). */
    public function create(): Response
    {
        return Inertia::render('Admin/TypePieces/Index', $this->indexData() + [
            'creation' => true,
        ]);
    }

    /** Formulaire de modification (même page, modale ouverte automatiquement). */
    public function edit(TypePiece $typePiece): Response
    {
        return Inertia::render('Admin/TypePieces/Index', $this->indexData() + [
            'edition' => $typePiece,
        ]);
    }

    public function store(StoreTypePieceRequest $request)
    {
        $type = TypePiece::create($request->validated());
        AuditService::log('type_piece.cree', $type, ['code' => $type->code]);

        return redirect()
            ->route('admin.type-pieces.index')
            ->with('success', "Le type de pièce {$type->libelle} a été créé.");
    }

    public function update(UpdateTypePieceRequest $request, TypePiece $typePiece)
    {
        $typePiece->update($request->validated());
        AuditService::log('type_piece.modifie', $typePiece, ['code' => $typePiece->code]);

        return redirect()
            ->route('admin.type-pieces.index')
            ->with('success', "Le type de pièce {$typePiece->libelle} a été modifié.");
    }

    public function destroy(TypePiece $typePiece)
    {
        if (in_array($typePiece->code, ['pieces_scannees', 'attestation_hebergement'], true)) {
            return back()->with('error', 'Ce type de pièce est requis par le formulaire citoyen : il ne peut pas être supprimé.');
        }

        if ($typePiece->piecesJointes()->exists()) {
            return back()->with('error', 'Ce type de pièce est utilisé par des pièces jointes : il ne peut pas être supprimé.');
        }

        AuditService::log('type_piece.supprime', $typePiece, ['code' => $typePiece->code, 'libelle' => $typePiece->libelle]);
        $typePiece->delete();

        return back()->with('success', 'Type de pièce supprimé.');
    }

    private function indexData(): array
    {
        return [
            'types' => TypePiece::orderBy('concerne')->orderBy('libelle')->get(),
        ];
    }
}
