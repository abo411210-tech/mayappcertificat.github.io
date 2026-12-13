<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pages Inertia
    |--------------------------------------------------------------------------
    |
    | Le paquet cherche par défaut « resources/js/pages » (minuscule). Windows
    | ignore la casse, Linux non : la CI et le serveur de production ne
    | trouvaient donc pas les composants du dossier « Pages ». On déclare ici
    | le chemin exact pour que le comportement soit identique partout.
    |
    */

    'pages' => [

        'ensure_pages_exist' => false,

        'paths' => [
            resource_path('js/Pages'),
        ],

        'extensions' => [
            'js',
            'jsx',
            'svelte',
            'ts',
            'tsx',
            'vue',
        ],

    ],

];
