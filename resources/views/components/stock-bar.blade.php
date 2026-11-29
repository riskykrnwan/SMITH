{{--
    Bilah stok di kartu "Stok menipis" Beranda (komponen.md): ubin barang, nama, sisa berwarna di kanan,
    bilah 8px (isi kuning, atau merah sangat pendek bila habis), keterangan batas pesan.
    Contoh:
        <x-stock-bar nama="Minyak goreng" gambar="/aset/barang-minyak.svg" sisa="3 karton" :persen="60"
            keterangan="Batas pesan 5 karton" />
        <x-stock-bar nama="Air mineral" gambar="/aset/barang-air.svg" sisa="Habis" habis keterangan="Batas pesan 3 dus" />
    persen: sisa dibanding batas pesan, 0 sampai 100. Habis selalu tampil sebagai isi merah 4%.
--}}
@props(['nama', 'gambar' => null, 'sisa', 'persen' => 0, 'habis' => false, 'keterangan' => null])

@php
    $lebar = $habis ? 4 : max(4, min(100, (int) $persen));
@endphp

<div {{ $attributes->class(['s-bilah-stok', 's-bilah-stok--habis' => $habis]) }}>
    <span class="s-ubin-barang">
        @if ($gambar)
            <img src="{{ $gambar }}" alt="{{ $nama }}" width="26" height="26" loading="lazy" decoding="async">
        @else
            <i class="ph-duotone ph-package" aria-hidden="true"></i>
        @endif
    </span>
    <span class="s-bilah-stok__teks">
        <span class="s-bilah-stok__baris">
            <span class="s-bilah-stok__nama">{{ $nama }}</span>
            <span class="s-bilah-stok__sisa">{{ $sisa }}</span>
        </span>
        <span class="s-bilah-stok__bilah" aria-hidden="true"><span style="width: {{ $lebar }}%"></span></span>
        @if ($keterangan)
            <span class="s-bilah-stok__ket">{{ $keterangan }}</span>
        @endif
    </span>
</div>
