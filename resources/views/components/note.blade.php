{{--
    Kotak informasi: latar hijau muda, ikon info, teks hijau tua.
    Contoh:
        <x-note>1 dus berisi 24 botol. Barang masuk dicatat per dus, penjualan per botol, dan stok tampil dalam keduanya.</x-note>
        <x-note tebal aria-live="polite">Stok minyak goreng berubah dari 36 botol menjadi 35 botol.</x-note>
    tebal: bobot 600, untuk pratinjau perubahan stok di Retur dan penyesuaian.
    netral: latar abu dan teks abu tua (kotak rumus di bawah tabel analisis Beranda).
    bahaya: latar merah muda dan teks merah (barang belum bisa dihapus).
--}}
@props(['ikon' => 'info', 'tebal' => false, 'netral' => false, 'bahaya' => false])

<div {{ $attributes->class(['s-info', 's-info--tebal' => $tebal, 's-info--netral' => $netral, 's-info--bahaya' => $bahaya]) }}>
    <i class="ph-duotone ph-{{ $ikon }}" aria-hidden="true"></i>
    <div class="s-info__isi">{{ $slot }}</div>
</div>
