{{--
    Tombol WarungKita. Varian: primary, dark, secondary, text, icon, bahaya (putih bertepi, teks merah: Hapus barang).
    Contoh:
        <x-button ikon="download-simple" varian="dark">Unduh rekap</x-button>
        <x-button varian="icon" ikon="bell" gaya-ikon="regular" aria-label="Notifikasi" />
        <x-button href="{{ route('stok.riwayat', $barang) }}" varian="text">Riwayat</x-button>
    Varian icon tidak berteks, jadi wajib diberi aria-label.
--}}
@props([
    'varian' => 'primary',
    'ikon' => null,
    'gayaIkon' => 'duotone',
    'href' => null,
    'type' => 'button',
    'besar' => false,
    'penuh' => false,
])

@php
    $varian = in_array($varian, ['primary', 'dark', 'secondary', 'text', 'icon', 'bahaya'], true) ? $varian : 'primary';
    $kelasIkon = match ($gayaIkon) {
        'regular' => 'ph',
        'bold' => 'ph-bold',
        default => 'ph-duotone',
    };
    $kelas = [
        's-btn',
        's-btn--'.$varian,
        's-btn--besar' => $besar,
        's-btn--penuh' => $penuh,
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($kelas) }}>
        @if ($ikon)<i class="{{ $kelasIkon }} ph-{{ $ikon }}" aria-hidden="true"></i>@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($kelas) }}>
        @if ($ikon)<i class="{{ $kelasIkon }} ph-{{ $ikon }}" aria-hidden="true"></i>@endif
        {{ $slot }}
    </button>
@endif
