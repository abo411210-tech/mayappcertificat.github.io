<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Archive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchiveController extends Controller
{
    public function index(Request $request): Response
    {
        $terme = trim((string) $request->input('q'));

        $archives = Archive::with([
            'demande:id,reference,commune_id',
            'demande.commune:id,nom_fr',
        ])
            ->when($terme !== '', function ($query) use ($terme) {
                $query->whereHas('demande', fn ($d) => $d->where('reference', 'like', "%{$terme}%"));
            })
            ->latest('archivee_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(function (Archive $archive) {
                $existe = $archive->fichierExiste();

                return [
                    'id' => $archive->id,
                    'demande' => $archive->demande ? [
                        'id' => $archive->demande->id,
                        'reference' => $archive->demande->reference,
                    ] : null,
                    'commune' => $archive->demande?->commune?->nom_fr,
                    'archivee_at' => $archive->archivee_at?->toIso8601String(),
                    'purge_prevue_le' => $archive->purge_prevue_le?->toDateString(),
                    'fichier_existe' => $existe,
                    // Le fichier peut disparaître entre le test et la lecture : on ne casse pas la page.
                    'integre' => $existe ? rescue(fn () => $archive->integre(), false) : false,
                    'taille' => $existe
                        ? rescue(fn () => Storage::disk(Archive::DISK)->size($archive->chemin_archive), null)
                        : null,
                ];
            });

        return Inertia::render('Admin/Archives/Index', [
            'archives' => $archives,
            'filtres' => ['q' => $terme],
        ]);
    }

    public function download(Archive $archive): StreamedResponse
    {
        abort_unless($archive->fichierExiste(), 404, 'Le fichier de l’archive est introuvable.');

        return Storage::disk(Archive::DISK)->download(
            $archive->chemin_archive,
            'archive-demande-'.$archive->demande_id.'.json'
        );
    }
}
