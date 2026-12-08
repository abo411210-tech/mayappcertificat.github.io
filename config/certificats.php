<?php

return [
    /*
    |--------------------------------------------------------------------------
    | URL publique de vérification
    |--------------------------------------------------------------------------
    |
    | Base utilisée dans les QR codes des certificats. Laisser vide pour
    | utiliser l'URL de l'application (APP_URL). En production, indiquer
    | l'adresse réellement accessible depuis un téléphone, par exemple :
    | CERTIFICAT_VERIFICATION_URL=https://certificats.mon-domaine.dz
    |
    */
    'url_verification' => env('CERTIFICAT_VERIFICATION_URL'),
];
