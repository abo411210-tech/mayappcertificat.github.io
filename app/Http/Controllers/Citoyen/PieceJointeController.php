<?php

namespace App\Http\Controllers\Citoyen;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePieceJointeRequest;
use App\Models\Demande;
use App\Models\PieceJointe;
use App\Services\AuditService;
use App\Services\PieceService;
use Illuminate\Support\Facades\Storage;

class PieceJointeController extends Controller
{
    public function store(StorePieceJointeRequest $request, Demande $demande, PieceService $pieces)
    {
        $piece = $pieces->stocker($demande, (int) $request->type_piece_id, $request->file('fichier'));
        AuditService::log('piece.ajoutee', $piece);

        return back()->with('success', 'Pièce ajoutée.');
    }

    public function destroy(Demande $demande, PieceJointe $piece)
    {
        $this->authorize('update', $demande);
        abort_unless($piece->demande_id === $demande->id, 404);

        Storage::disk('local')->delete($piece->chemin);
        $piece->delete();

        return back();
    }

    /** Téléchargement protégé (citoyen propriétaire, agents de la commune, admin). */
    public function download(Demande $demande, PieceJointe $piece)
    {
        $this->authorize('view', $demande);
        abort_unless($piece->demande_id === $demande->id, 404);
        AuditService::log('piece.consultee', $piece);

        return Storage::disk('local')->download($piece->chemin, $piece->nom_original);
    }
}
