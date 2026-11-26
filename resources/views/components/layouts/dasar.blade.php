@props(['judul' => null, 'kepala' => null])
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $judul ? $judul.' | SMITH' : 'SMITH' }}</title>
        <link rel="icon" href="{{ asset('aset/logo-smith.svg') }}" type="image/svg+xml">

        {{ $kepala }}

        @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    </head>
    <body {{ $attributes }}>
        {{ $slot }}
    </body>
</html>
