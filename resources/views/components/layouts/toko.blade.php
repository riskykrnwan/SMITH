{{--
    Kerangka halaman toko publik untuk pelanggan tanpa akun (docs/desain/layar/toko-online.md).
    Tanpa sidebar dan top bar WarungKita. Kepala: ubin storefront, nama toko, lokasi (laptop) dan jam buka, badge Buka/Tutup.
    Pesanan tetap boleh dikirim saat toko tutup.
--}}
@props(['toko', 'buka' => true, 'judul' => null, 'bawah' => null])

<x-layouts.dasar :judul="$judul ? $judul.', '.$toko->nama : $toko->nama" class="s-badan-toko">
    <header class="s-toko-kepala">
        <span class="s-toko-kepala__ubin" aria-hidden="true"><i class="ph-duotone ph-storefront"></i></span>
        <div class="s-toko-kepala__teks">
            <a href="{{ route('toko.katalog', $toko) }}" class="s-toko-kepala__nama">{{ $toko->nama }}</a>
            <span class="s-toko-kepala__jam">
                @if ($toko->lokasi)<span class="s-toko-kepala__lokasi">{{ rtrim($toko->lokasi, '.') }}. </span>@endif{{ $toko->teksJam() }}
            </span>
        </div>
        <x-badge :varian="$buka ? 'ok' : 'netral'">{{ $buka ? 'Buka' : 'Tutup' }}</x-badge>
    </header>

    @if (session('toko_kabar'))
        <x-toast ikon="info">{{ session('toko_kabar') }}</x-toast>
    @endif

    <main id="isi-utama" {{ $attributes->class('s-toko') }}>
        {{ $slot }}
    </main>

    {{ $bawah }}
</x-layouts.dasar>
