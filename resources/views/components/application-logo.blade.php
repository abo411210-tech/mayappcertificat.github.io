@props(['title' => 'APC Résidence'])

<svg
    viewBox="0 0 48 48"
    width="48"
    height="48"
    xmlns="http://www.w3.org/2000/svg"
    role="img"
    aria-label="{{ $title }}"
    {{ $attributes }}
>
    <title>{{ $title }}</title>

    {{-- Bouclier (extérieur) --}}
    <path
        fill-rule="evenodd"
        clip-rule="evenodd"
        d="M24 3.5 42 9.6v12.1c0 10.7-7.4 19.3-18 22.8C13.4 41 6 32.4 6 21.7V9.6L24 3.5Z
           M24 7.8 10.2 12.4v9.3c0 8.6 5.7 15.8 13.8 19 8.1-3.2 13.8-10.4 13.8-19v-9.3L24 7.8Z
           M16.6 23.7 13.6 26.7 20.9 34 32.5 22.4 29.5 19.4 20.9 28 16.6 23.7Z"
    />
</svg>
