<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Gestion des certificats de résidence') }}</title>

        <!-- Polices -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900">
        <div class="min-h-screen flex flex-col">
            <!-- En-tête -->
            <header class="bg-white border-b border-gray-100">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center justify-between h-16">
                        <a href="{{ route('accueil') }}" class="flex items-center gap-3">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-indigo-600 text-white font-semibold">APC</span>
                            <span class="font-semibold text-gray-800">{{ config('app.name', 'Gestion des certificats') }}</span>
                        </a>

                        <nav class="flex items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}"
                                   class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                                    Tableau de bord
                                </a>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                        Se déconnecter
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('login') }}"
                                   class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    Se connecter
                                </a>

                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}"
                                       class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                                        S'inscrire
                                    </a>
                                @endif
                            @endauth
                        </nav>
                    </div>
                </div>
            </header>

            <!-- Contenu -->
            <main class="flex-1">
                <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24">
                    <div class="max-w-3xl">
                        <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">
                            Assemblée Populaire Communale
                        </p>

                        <h1 class="mt-3 text-3xl sm:text-4xl font-bold text-gray-900">
                            Demandez et suivez votre certificat de résidence en ligne
                        </h1>

                        <p class="mt-4 text-lg text-gray-600">
                            Déposez votre demande, joignez vos pièces justificatives et suivez son traitement
                            jusqu'à la délivrance de votre certificat. Un service simple, rapide et sécurisé.
                        </p>

                        <div class="mt-8 flex flex-wrap gap-3">
                            @guest
                                <a href="{{ route('register') }}"
                                   class="inline-flex items-center rounded-md bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                                    Déposer une demande
                                </a>
                                <a href="{{ route('login') }}"
                                   class="inline-flex items-center rounded-md border border-gray-300 bg-white px-5 py-3 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                    J'ai déjà un compte
                                </a>
                            @else
                                <a href="{{ route('dashboard') }}"
                                   class="inline-flex items-center rounded-md bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700">
                                    Accéder à mon espace
                                </a>
                            @endguest
                        </div>
                    </div>

                    <div class="mt-16 grid grid-cols-1 gap-6 sm:grid-cols-3">
                        <div class="rounded-lg bg-white p-6 shadow-sm">
                            <h2 class="font-semibold text-gray-900">1. Déposez votre demande</h2>
                            <p class="mt-2 text-sm text-gray-600">
                                Renseignez vos informations et celles de votre hébergeur, puis joignez les pièces requises.
                            </p>
                        </div>

                        <div class="rounded-lg bg-white p-6 shadow-sm">
                            <h2 class="font-semibold text-gray-900">2. Suivez son traitement</h2>
                            <p class="mt-2 text-sm text-gray-600">
                                Consultez à tout moment l'état d'avancement de votre dossier depuis votre espace personnel.
                            </p>
                        </div>

                        <div class="rounded-lg bg-white p-6 shadow-sm">
                            <h2 class="font-semibold text-gray-900">3. Téléchargez votre certificat</h2>
                            <p class="mt-2 text-sm text-gray-600">
                                Une fois validé, votre certificat est disponible au format PDF, muni d'un QR code de vérification.
                            </p>
                        </div>
                    </div>
                </section>
            </main>

            <!-- Pied de page -->
            <footer class="border-t border-gray-100 bg-white">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-sm text-gray-500 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <p>&copy; {{ date('Y') }} {{ config('app.name', 'Gestion des certificats') }}. Tous droits réservés.</p>
                    <p>République Algérienne Démocratique et Populaire</p>
                </div>
            </footer>
        </div>
    </body>
</html>
