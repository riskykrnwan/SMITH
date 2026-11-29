{{--
    Kartu barang di Catat jual: ubin krem berisi gambar, nama, harga per satuan jual, dan sisa stok bertitik warna.
    Mengetuk kartu menambah 1 ke pesanan (resources/js/jual.js). Saat ada di pesanan, kartu berubah jadi terpilih
    dengan lingkaran kuning berisi jumlah.
    Contoh:
        <x-product-tile :id="3" nama="Beras" :harga="14000" satuan="kg" gambar="/aset/barang-beras.svg"
            stok="Sisa 25 kg" status="menipis" :kategori="1" />
    status: aman (abu), menipis (cokelat), habis (merah). Gambar kosong = ikon Phosphor "package".
--}}
@props([
    'id',
    'nama',
    'harga',
    'satuan',
    'gambar' => null,
    'stok',
    'status' => 'aman',
    'kategori' => null,
    'barcode' => null,
])

<button type="button" {{ $attributes->class(['s-produk', 's-produk--'.$status]) }}
    data-s-produk="{{ $id }}"
    data-nama="{{ $nama }}"
    data-harga="{{ $harga }}"
    data-satuan="{{ $satuan }}"
    data-gambar="{{ $gambar }}"
    data-kategori="{{ $kategori }}"
    data-barcode="{{ $barcode }}">
    <span class="s-ubin-barang s-produk__ubin">
        @if ($gambar)
            <img src="{{ $gambar }}" alt="{{ $nama }}" width="34" height="34" loading="lazy" decoding="async">
        @else
            <i class="ph-duotone ph-package" aria-hidden="true"></i>
        @endif
    </span>
    <span class="s-produk__teks">
        <span class="s-produk__nama"><span class="visually-hidden">Tambah </span>{{ $nama }}</span>
        <span class="s-produk__harga"><b>{{ \App\Support\Rupiah::tampil($harga) }}</b> <span>/ {{ $satuan }}</span></span>
        <span class="s-produk__stok">{{ $stok }}</span>
    </span>
    <span class="s-produk__jumlah" aria-hidden="true" data-s-produk-jumlah hidden></span>
    <span class="visually-hidden" data-s-produk-dipesan></span>
</button>
