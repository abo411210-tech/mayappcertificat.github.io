<?php

namespace App\Services;

use App\Models\Commune;

/**
 * Génère le cachet rond de l'Assemblée Populaire Communale (APC) apposé
 * sur les certificats de résidence. Le cachet est dessiné à la volée avec
 * la commune et la wilaya concernées, puis intégré au PDF en base64.
 */
class CachetService
{
    /** Couleur de l'encre du cachet (bleu administratif). */
    private const ENCRE = [30, 58, 138];

    private const TAILLE = 500;

    /**
     * Retourne l'image PNG du cachet encodée en base64, prête pour le PDF.
     */
    public function base64(Commune $commune): string
    {
        return base64_encode($this->generer($commune));
    }

    /**
     * Dessine le cachet : double cercle, textes courbes et mentions centrales.
     */
    public function generer(Commune $commune): string
    {
        $taille = self::TAILLE;
        $centre = (int) ($taille / 2);

        $image = imagecreatetruecolor($taille, $taille);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
        imagefill($image, 0, 0, $transparent);
        imagealphablending($image, true);

        $encre = imagecolorallocate($image, ...self::ENCRE);

        $police = $this->police('DejaVuSans.ttf');
        $policeGrasse = $this->police('DejaVuSans-Bold.ttf');

        // Double cercle extérieur.
        $this->cercle($image, $centre, $centre, 232, 7, $encre);
        $this->cercle($image, $centre, $centre, 216, 2, $encre);

        // Textes courbes : partie haute et partie basse.
        $this->texteCourbe(
            $image,
            'RÉPUBLIQUE ALGÉRIENNE DÉMOCRATIQUE ET POPULAIRE',
            $police,
            17,
            $centre,
            $centre,
            186,
            -90.0,
            1,
            $encre,
        );

        $this->texteCourbe(
            $image,
            'ASSEMBLÉE POPULAIRE COMMUNALE',
            $policeGrasse,
            19,
            $centre,
            $centre,
            186,
            90.0,
            -1,
            $encre,
        );

        // Étoiles séparatrices à gauche et à droite.
        $this->etoile($image, $centre + 186, $centre, 13, $encre);
        $this->etoile($image, $centre - 186, $centre, 13, $encre);

        // Mentions centrales.
        $this->texteCentre($image, 'WILAYA DE '.mb_strtoupper($commune->wilaya), $police, 16, $centre, $centre - 68, $encre);
        $this->texteCentre($image, 'APC', $policeGrasse, 62, $centre, $centre + 18, $encre);
        $this->texteCentre($image, mb_strtoupper($commune->nom_fr), $policeGrasse, 30, $centre, $centre + 68, $encre);

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /**
     * Écrit un texte le long d'un arc de cercle, caractère par caractère.
     *
     * @param  float  $angleCentre  angle du milieu du texte (degrés, repère écran)
     * @param  int  $sens  1 = sens horaire (texte du haut), -1 = antihoraire (texte du bas)
     */
    private function texteCourbe(
        \GdImage $image,
        string $texte,
        string $police,
        int $taille,
        int $cx,
        int $cy,
        int $rayon,
        float $angleCentre,
        int $sens,
        int $couleur,
    ): void {
        $caracteres = mb_str_split($texte);
        $largeurs = [];
        $total = 0.0;

        foreach ($caracteres as $caractere) {
            $boite = imagettfbbox($taille, 0, $police, $caractere);
            $largeur = (float) ($boite[2] - $boite[0]);
            $largeurs[] = $largeur;
            $total += $largeur + 1.2;
        }

        $angleTotal = rad2deg($total / $rayon);
        $angle = $sens === 1
            ? deg2rad($angleCentre - $angleTotal / 2)
            : deg2rad($angleCentre + $angleTotal / 2);

        foreach ($caracteres as $index => $caractere) {
            $demi = rad2deg($largeurs[$index] / 2 / $rayon);
            $theta = $angle + ($sens === 1 ? deg2rad($demi) : deg2rad(-$demi));

            $x = $cx + $rayon * cos($theta);
            $y = $cy + $rayon * sin($theta);

            $rotation = $sens === 1
                ? -(rad2deg($theta) + 90)
                : 90 - rad2deg($theta);

            imagettftext($image, $taille, $rotation, (int) round($x), (int) round($y), $couleur, $police, $caractere);

            $pas = rad2deg(($largeurs[$index] + 1.2) / $rayon);
            $angle += ($sens === 1 ? 1 : -1) * deg2rad($pas);
        }
    }

    /** Écrit un texte centré horizontalement sur une ligne de base donnée. */
    private function texteCentre(
        \GdImage $image,
        string $texte,
        string $police,
        int $taille,
        int $cx,
        int $y,
        int $couleur,
    ): void {
        $boite = imagettfbbox($taille, 0, $police, $texte);
        $largeur = $boite[2] - $boite[0];
        $x = (int) round($cx - $largeur / 2);

        imagettftext($image, $taille, 0, $x, $y, $couleur, $police, $texte);
    }

    /** Trace un cercle épaissi. */
    private function cercle(\GdImage $image, int $cx, int $cy, int $rayon, int $epaisseur, int $couleur): void
    {
        for ($i = 0; $i < $epaisseur; $i++) {
            imageellipse($image, $cx, $cy, ($rayon - $i) * 2, ($rayon - $i) * 2, $couleur);
        }
    }

    /** Trace une petite étoile à cinq branches. */
    private function etoile(\GdImage $image, int $cx, int $cy, int $rayon, int $couleur): void
    {
        $points = [];

        for ($i = 0; $i < 10; $i++) {
            $r = $i % 2 === 0 ? $rayon : $rayon / 2.4;
            $angle = deg2rad(-90 + $i * 36);
            $points[] = (int) round($cx + $r * cos($angle));
            $points[] = (int) round($cy + $r * sin($angle));
        }

        imagefilledpolygon($image, $points, $couleur);
    }

    /** Chemin d'une police TTF embarquée avec DomPDF. */
    private function police(string $fichier): string
    {
        return base_path("vendor/dompdf/dompdf/lib/fonts/{$fichier}");
    }
}
