<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Gère les signatures électroniques dessinées en ligne (canvas du navigateur).
 * Les images PNG sont conservées sur le disque privé, jamais exposées telles quelles.
 */
class SignatureService
{
    /** Taille maximale du PNG décodé (1,5 Mo). */
    private const TAILLE_MAX = 1_572_864;

    /**
     * Décode une data URL PNG et retourne le contenu binaire.
     *
     * @throws ValidationException
     */
    public function decoder(string $dataUrl, string $champ = 'signature'): string
    {
        if (! preg_match('#^data:image/png;base64,#', $dataUrl)) {
            throw ValidationException::withMessages([
                $champ => 'La signature doit être une image PNG dessinée dans le formulaire.',
            ]);
        }

        $binaire = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);

        if ($binaire === false || strlen($binaire) < 100) {
            throw ValidationException::withMessages([
                $champ => 'La signature est vide ou illisible.',
            ]);
        }

        if (strlen($binaire) > self::TAILLE_MAX) {
            throw ValidationException::withMessages([
                $champ => 'La signature est trop volumineuse.',
            ]);
        }

        $image = @getimagesizefromstring($binaire);

        if (! $image || $image[2] !== IMAGETYPE_PNG) {
            throw ValidationException::withMessages([
                $champ => 'Le fichier de signature n’est pas une image PNG valide.',
            ]);
        }

        return $binaire;
    }

    /**
     * Décode puis enregistre la signature sur le disque privé.
     */
    public function enregistrer(string $dataUrl, string $chemin, string $champ = 'signature'): string
    {
        Storage::disk('local')->put($chemin, $this->decoder($dataUrl, $champ));

        return $chemin;
    }

    /** Retourne une data URL utilisable dans une balise <img> React. */
    public function dataUrl(?string $chemin): ?string
    {
        $binaire = $this->contenu($chemin);

        return $binaire === null ? null : 'data:image/png;base64,'.base64_encode($binaire);
    }

    /** Retourne le contenu binaire encodé en base64, pour un PDF. */
    public function base64(?string $chemin): ?string
    {
        $binaire = $this->contenu($chemin);

        return $binaire === null ? null : base64_encode($binaire);
    }

    private function contenu(?string $chemin): ?string
    {
        if (! $chemin || ! Storage::disk('local')->exists($chemin)) {
            return null;
        }

        return Storage::disk('local')->get($chemin);
    }
}
