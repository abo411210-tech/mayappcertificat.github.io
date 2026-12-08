@php
    $locale = str_replace('_', '-', app()->getLocale());
    $isRtl  = in_array(app()->getLocale(), ['ar'], true);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">

    <title inertia>{{ config('app.name', 'Laravel') }}</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

    {{-- Polices (optionnel) : Inter pour le latin, Cairo pour l'arabe --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|cairo:400,600,700&display=swap" rel="stylesheet">

    {{-- Routes Ziggy --}}
    @routes

    @viteReactRefresh
    @vite(['resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])

    @inertiaHead
</head>
<body class="font-sans antialiased">
    @inertia

    <noscript>
        Veuillez activer JavaScript pour utiliser cette application.
    </noscript>
</body>
</html>