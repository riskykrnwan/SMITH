{{--
    Panel pesanan di Catat jual. Baris, jumlah, dan total diisi resources/js/jual.js dari kartu barang
    (x-product-tile) di halaman yang sama; panel ini juga form yang dikirim ke action.
    Laptop dan tablet: kepala, baris, total, dan tombol Simpan di dalam panel.
    HP: panel hanya memuat kepala dan baris; total dan tombol pindah ke bilah bawah yang menempel.
    Contoh:
        <x-cart id="pesanan" :action="route('jual.simpan')" :awal="[['id' => 3, 'jumlah' => 2]]">
            <p class="s-field__galat">...</p>
        </x-cart>
    Isi slot (mis. pesan galat) tampil di atas total.
    awal: isi pesanan saat halaman dimuat (setelah galat validasi atau setelah penjualan disimpan).
--}}
@props(['id' => 'pesanan', 'action', 'awal' => []])

<form id="{{ $id }}" method="POST" action="{{ $action }}" {{ $attributes->class('s-keranjang') }}
    aria-labelledby="{{ $id }}-judul" data-s-keranjang data-awal="{{ json_encode($awal) }}" novalidate>
    @csrf
    <div class="s-keranjang__kepala">
        <span class="s-ubin"><i class="ph-duotone ph-shopping-bag" aria-hidden="true"></i></span>
        <div class="s-keranjang__judul">
            <h2 id="{{ $id }}-judul">Pesanan</h2>
            <span data-s-keranjang-hitung>Belum ada barang</span>
        </div>
        <x-button varian="text" class="s-keranjang__kosongkan" data-s-keranjang-kosongkan hidden>Kosongkan</x-button>
    </div>

    <div class="s-keranjang__kosong" data-s-keranjang-kosong>
        <img src="{{ asset('aset/ilustrasi-tas-belanja.svg') }}" alt="" width="170" height="132">
        <p class="s-keranjang__kosong-judul">Belum ada barang</p>
        <p class="s-keranjang__kosong-teks">
            <span class="d-none d-md-inline">Ketuk barang di sebelah kiri untuk menambah.</span>
            <span class="d-md-none">Ketuk barang di atas untuk menambah.</span>
        </p>
    </div>

    <ul class="s-keranjang__daftar" data-s-keranjang-daftar hidden></ul>

    {{ $slot }}

    <div class="s-keranjang__kaki">
        <p class="s-keranjang__total"><span>Total</span><strong data-s-keranjang-total>Rp0</strong></p>
        <x-button type="submit" varian="primary" penuh class="s-keranjang__simpan" data-s-keranjang-simpan disabled>Simpan penjualan</x-button>
    </div>

    <div data-s-keranjang-isian></div>
    <p class="visually-hidden" aria-live="polite" data-s-keranjang-status></p>

    <template data-s-keranjang-templat>
        <li class="s-keranjang__baris">
            <span class="s-ubin-barang" data-gambar></span>
            <span class="s-barang__teks s-keranjang__barang">
                <span class="s-barang__nama" data-nama></span>
                <span class="s-barang__detail" data-harga></span>
            </span>
            <span class="s-keranjang__kanan">
                <span class="s-keranjang__subtotal" data-subtotal></span>
                <x-stepper nama="barang" :nilai="1" :min="0" />
            </span>
        </li>
    </template>
</form>

{{-- HP: bilah simpan menempel di dasar layar, di luar area gulir. --}}
<div class="s-keranjang-bilah" data-s-keranjang-bilah>
    <p class="s-keranjang-bilah__ringkas">
        <span data-s-keranjang-hitung>Belum ada barang</span>
        <strong data-s-keranjang-total>Rp0</strong>
    </p>
    <x-button type="submit" form="{{ $id }}" varian="primary" besar class="s-keranjang__simpan" data-s-keranjang-simpan disabled>Simpan penjualan</x-button>
</div>
