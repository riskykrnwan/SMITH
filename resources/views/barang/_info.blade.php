{{--
    Kalimat kotak info di kartu Satuan. Kalimat yang sama disusun resources/js/barang.js (fungsi kalimatInfo)
    saat form diisi; ubah keduanya bersamaan.
--}}
@php
    $isiTampil = is_string($isi) || is_numeric($isi) ? trim((string) $isi) : '';
@endphp
@if (! $beli || ! $jual)
    Pilih satuan beli dan satuan jual. Barang masuk dicatat per satuan beli, penjualan per satuan jual.
@elseif (mb_strtolower($beli) === mb_strtolower($jual))
    Dibeli dan dijual per {{ $jual }}, jadi isinya 1. Barang masuk dan penjualan sama-sama dicatat per {{ $jual }}.
@else
    1 {{ $beli }} berisi {{ $isiTampil !== '' ? $isiTampil : '...' }} {{ $jual }}. Barang masuk dicatat per {{ $beli }}, penjualan per {{ $jual }}, dan stok tampil dalam keduanya.
@endif
