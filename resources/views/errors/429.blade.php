{{-- 429: terlalu banyak permintaan (rate limit). Lama tunggu dari header Retry-After bila ada. --}}
@php
    $detik = (int) ($exception->getHeaders()['Retry-After'] ?? 0);
    $kembali = url()->previous();
    $kembali = str_starts_with($kembali, url('/')) && $kembali !== url()->current() ? $kembali : url('/');
@endphp
<x-galat kode="429" judul="Terlalu banyak permintaan" ikon="hourglass-medium" judul-kartu="Tunggu sebentar">
    Ada terlalu banyak permintaan dalam waktu singkat.
    {{ $detik > 0 ? "Coba lagi dalam {$detik} detik." : 'Coba lagi sebentar lagi.' }}
    <x-slot:aksi><x-button :href="$kembali" varian="secondary" ikon="caret-left" gaya-ikon="bold">Kembali</x-button></x-slot:aksi>
</x-galat>
