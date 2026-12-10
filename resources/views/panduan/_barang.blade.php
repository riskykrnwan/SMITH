{{--
    Langkah 2: Isi barang pertama. "Isi sendiri" memakai aturan Tambah barang (Data barang) ditambah sisa sekarang
    sebagai stok awal; "Minta dibantu" hanya tautan WhatsApp ke tim WarungKita (database.md, tanpa tabel).
    Pilihan cara mengisi hanya mengganti tampilan (CSS :has), tidak dikirim ke server.
--}}
@php
    $cara = old('cara', 'sendiri');
@endphp

<div class="s-panduan-cara" role="radiogroup" aria-label="Cara mengisi">
    <label class="s-panduan-cara__item">
        <input type="radio" name="cara" value="sendiri" form="form-panduan" @checked($cara !== 'bantu')>
        <span class="s-panduan-cara__judul">Isi sendiri</span>
        <span class="s-panduan-cara__ket">Ketik barang satu per satu.</span>
    </label>
    <label class="s-panduan-cara__item">
        <input type="radio" name="cara" value="bantu" form="form-panduan" @checked($cara === 'bantu')>
        <span class="s-panduan-cara__judul">Minta dibantu</span>
        <span class="s-panduan-cara__ket">Kirim foto daftar barang atau nota, tim kami yang mengisi.</span>
    </label>
</div>

<div class="s-panduan-sendiri">
    @if ($barang->isNotEmpty())
        <ul class="s-panduan-daftar" aria-label="Barang yang sudah ditambahkan">
            @foreach ($barang as $b)
                <li class="s-panduan-daftar__baris">
                    <span class="s-ubin-barang s-ubin-barang--kecil" aria-hidden="true"><i class="ph-duotone ph-package"></i></span>
                    <span class="s-panduan-daftar__teks"><b>{{ $b['nama'] }}</b><span>{{ $b['detail'] }}</span></span>
                </li>
            @endforeach
        </ul>
    @endif

    <form id="form-panduan" method="POST" action="{{ route('panduan.barang') }}" class="s-panduan__form" novalidate data-s-panduan-barang>
        @csrf
        <div class="s-panduan-grid">
            <x-field label="Nama barang" name="nama" maxlength="120" autocomplete="off" placeholder="contoh: Air mineral 600 ml"
                class="s-panduan-grid__penuh" />
            <x-combobox label="Kategori" name="kategori" :opsi="$opsiKategori" tambah="kategori" placeholder="Pilih atau ketik kategori" />
            <x-combobox label="Dibeli per" name="satuan_beli" :opsi="$opsiBeli" :value="$bawaanBeli" tambah="satuan"
                judul-grup="Satuan yang sering dipakai" placeholder="Pilih" data-s-panduan-beli />
            <x-field :label="'Isi satu '.$namaBeli" name="isi" angka inputmode="decimal" autocomplete="off" placeholder="contoh: 24"
                data-s-panduan-isi />
            <x-combobox label="Dijual per" name="satuan_jual" :opsi="$opsiJual" :value="$bawaanJual" tambah="satuan"
                judul-grup="Satuan yang sering dipakai" placeholder="Pilih" data-s-panduan-jual />
            <x-field :label="'Harga jual per '.$namaJual" name="harga_jual" angka inputmode="numeric" autocomplete="off" placeholder="Rp0"
                data-s-panduan-harga />
            <x-field label="Sisa sekarang" name="sisa" inputmode="decimal" autocomplete="off" opsional :akhiran="$namaBeli"
                keterangan="Dicatat sebagai stok awal. Kosongkan bila belum dihitung." data-s-panduan-sisa />
        </div>
        <div>
            <x-button type="submit" varian="secondary" ikon="plus" gaya-ikon="bold" name="aksi" value="tambah" data-teks-memuat="Menyimpan…">
                Simpan dan tambah lagi
            </x-button>
        </div>
    </form>
</div>

<div class="s-panduan-bantu">
    <ol class="s-panduan-bantu__langkah">
        <li>Foto daftar barang, rak, atau nota pembelian terakhir.</li>
        <li>Kirim lewat WhatsApp ke tim kami.</li>
        <li>Data barang muncul di toko Anda, lalu tinggal diperiksa.</li>
    </ol>
    @if ($whatsappTim)
        <x-button ikon="whatsapp-logo" :href="$whatsappTim" target="_blank" rel="noopener noreferrer">Kirim foto lewat WhatsApp</x-button>
    @else
        <p class="s-panduan-bantu__kosong">Nomor WhatsApp tim belum tersedia. Sementara itu, isi barang sendiri atau tekan Lewati dulu.</p>
    @endif
</div>
