@props(['judul' => null, 'kepala' => null])
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $judul ? $judul.' | WarungKita' : 'WarungKita' }}</title>
        <link rel="icon" href="{{ asset('aset/logo-warungkita.svg') }}" type="image/svg+xml">

        {{-- Plus Jakarta Sans (huruf latin) dimuat lebih awal supaya teks tidak berganti huruf setelah tampil. --}}
        @foreach ([400, 500, 600, 700, 800] as $tebal)
            <link rel="preload" as="font" type="font/woff2" crossorigin
                  href="{{ Vite::asset('node_modules/@fontsource/plus-jakarta-sans/files/plus-jakarta-sans-latin-'.$tebal.'-normal.woff2') }}">
        @endforeach

        {{--
            Perpindahan halaman memudar (cross-document View Transitions). Ditulis di sini, bukan di Sass, supaya
            aturan sudah ada sejak awal halaman dibaca: Chromium membatalkan transisi bila gaya halaman baru dihitung
            sebelum berkas CSS yang memuat aturan ini selesai dimuat. Gaya transisinya di resources/sass/_gerak.scss.
        --}}
        <style>
            @view-transition { navigation: auto; }
            @media (prefers-reduced-motion: reduce) { @view-transition { navigation: none; } }
        </style>

        {{ $kepala }}

        @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    </head>
    <body {{ $attributes }}>
        {{-- Bilah muat: muncul bila perpindahan halaman atau kiriman form lebih dari 150 ms (kerangka.js). --}}
        <div class="s-muat" aria-hidden="true" data-s-muat></div>
        {{ $slot }}
    </body>
</html>
