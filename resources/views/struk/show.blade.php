{{--
    Struk penjualan 58 mm (tahap 6, layar/jual.md "Struk"). Rapi saat dicetak lewat dialog cetak peramban (halaman
    cetak bernama "struk", lebar 58 mm). Bilah alat di atas struk tidak ikut tercetak.
--}}
<x-layouts.dasar :judul="'Struk '.$nomor" class="s-badan-struk">
    <div class="s-struk-halaman">
        <div class="s-struk-halaman__alat" data-s-tidak-dicetak>
            <a href="{{ $kembali }}" class="s-kembali"><i class="ph-bold ph-caret-left" aria-hidden="true"></i>Kembali</a>
            <x-button varian="dark" ikon="printer" data-s-cetak>Cetak struk</x-button>
        </div>

        <main id="isi-utama" class="s-struk" aria-label="Struk {{ $nomor }}">
            @if ($dibatalkan)
                <p class="s-struk__batal">DIBATALKAN</p>
            @endif

            <header class="s-struk__kepala">
                <h1>{{ $toko->nama }}</h1>
                @if ($toko->lokasi)<p>{{ $toko->lokasi }}</p>@endif
                @if ($nomorToko)<p>WA {{ $nomorToko }}</p>@endif
            </header>

            <dl class="s-struk__info">
                <div><dt>Tanggal</dt><dd>{{ $tanggal }}</dd></div>
                <div><dt>No.</dt><dd>{{ $nomor }}</dd></div>
                <div><dt>Kasir</dt><dd>{{ $kasir }}</dd></div>
                @if ($penjualan->pesanan)
                    <div><dt>Pesanan</dt><dd>{{ $penjualan->pesanan->kode }}</dd></div>
                @endif
            </dl>

            <ul class="s-struk__barang">
                @foreach ($barang as $b)
                    <li>
                        <span class="s-struk__nama">{{ $b['nama'] }}</span>
                        <span class="s-struk__baris"><span>{{ $b['rincian'] }}</span><span>{{ $b['subtotal'] }}</span></span>
                    </li>
                @endforeach
            </ul>

            <dl class="s-struk__jumlah">
                <div class="s-struk__total"><dt>Total</dt><dd>{{ $total }}</dd></div>
                <div><dt>Metode</dt><dd>{{ $metode }}</dd></div>
                <div><dt>Uang diterima</dt><dd>{{ $uang }}</dd></div>
                <div><dt>Kembalian</dt><dd>{{ $kembalian }}</dd></div>
            </dl>

            @if ($dibatalkan)
                <p class="s-struk__catatan">Penjualan ini dibatalkan{{ $penjualan->dibatalkan_pada ? ' '.$penjualan->dibatalkan_pada->format('H.i') : '' }}. Stok sudah dikembalikan.</p>
            @endif
            <p class="s-struk__terima-kasih">Terima kasih</p>
        </main>
    </div>
</x-layouts.dasar>
