{{--
    Katalog halaman toko publik (toko-online.md, screenshot baru/TokoOnlineHP.png dan TokoOnlineLaptop.png).
    Jumlah disimpan di input jumlah[id] (x-stepper) dan dikirim ke /keranjang; harga dan stok diperiksa server.
    HP: bilah bawah berisi jumlah barang, total, dan "Lanjut pesan". Laptop: panel "Pesanan Anda" di kanan.
--}}
<x-layouts.toko :toko="$toko" :buka="$buka" class="s-toko--katalog">
    <form method="POST" action="{{ route('toko.keranjang', $toko) }}" class="s-toko-katalog" data-s-toko id="form-keranjang">
        @csrf
        <div class="s-toko-katalog__isi">
            <div class="s-toko__kepala">
                <h1 class="s-toko__judul">Pesan dari rumah, ambil atau diantar</h1>
                <p class="s-toko__sub">Pilih barang, kirim pesanan, lalu toko menghubungi Anda. Bayar saat barang diterima.</p>
            </div>

            @error('jumlah')
                <x-note bahaya ikon="warning" role="alert">{{ $message }}</x-note>
            @enderror

            @if ($barang->isEmpty())
                <x-card class="s-kartu__kosong">
                    <p class="s-kartu__kosong-judul">Belum ada barang yang dijual online</p>
                    <p>Coba lagi nanti, atau hubungi toko langsung.</p>
                </x-card>
            @else
                <label class="s-cari-barang">
                    <i class="ph-bold ph-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" class="s-cari-barang__isian" placeholder="Cari barang" aria-label="Cari barang"
                        autocomplete="off" enterkeyhint="search" data-s-toko-cari>
                </label>

                @if ($kategori->count() > 1)
                    <div class="s-chip-baris" role="group" aria-label="Kategori" data-s-chip-tunggal data-s-toko-kategori>
                        <x-chip value="semua" aktif>Semua</x-chip>
                        @foreach ($kategori as $k)
                            <x-chip :value="$k->id">{{ $k->nama }}</x-chip>
                        @endforeach
                    </div>
                @endif

                <ul class="s-toko-grid" data-s-toko-grid>
                    @foreach ($barang as $b)
                        <li @class(['s-toko-barang', 'is-dipilih' => $b['jumlah'] > 0])
                            data-s-toko-barang="{{ $b['id'] }}" data-nama="{{ $b['nama'] }}" data-harga="{{ $b['harga'] }}"
                            data-satuan="{{ $b['satuan'] }}" data-gambar="{{ $b['gambar'] }}" data-kategori="{{ $b['kategori'] }}">
                            {{-- Area gambar 1:1 selebar kartu (tahap 10b): foto memenuhi area, ikon kategori di tengah latar krem. --}}
                            <span @class(['s-toko-barang__gambar', 'is-foto' => $b['foto']])>
                                @if ($b['gambar'])
                                    <img src="{{ $b['gambar'] }}" alt="{{ $b['nama'] }}" width="{{ $b['foto'] ? 400 : 40 }}" height="{{ $b['foto'] ? 400 : 40 }}"
                                        loading="lazy" decoding="async">
                                @else
                                    <i class="ph-duotone ph-package" aria-hidden="true"></i>
                                @endif
                            </span>
                            <span class="s-toko-barang__nama">{{ $b['nama'] }}</span>
                            <span class="s-toko-barang__harga"><b>{{ \App\Support\Rupiah::tampil($b['harga']) }}</b> <span>/ {{ $b['satuan'] }}</span></span>
                            <div class="s-toko-barang__aksi">
                                <button type="button" class="s-toko-barang__tambah" data-s-toko-tambah
                                    @if ($b['jumlah'] > 0) hidden @endif @if ($b['maks'] < 1) disabled @endif>
                                    <i class="ph-bold ph-plus" aria-hidden="true"></i>Tambah<span class="visually-hidden"> {{ $b['nama'] }}</span>
                                </button>
                                <x-stepper :nama="$b['nama']" :nilai="$b['jumlah']" :max="$b['maks']" name="jumlah[{{ $b['id'] }}]"
                                    data-s-toko-stepper :hidden="$b['jumlah'] < 1" />
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="s-toko__kosong-cari" hidden data-s-toko-kosong>Barang yang dicari tidak ada.</p>
            @endif

            <p class="s-toko__catatan">
                Barang yang habis tidak ditampilkan. Halaman ini dibuat dengan WarungKita.
                <a href="{{ route('toko.cek', $toko) }}">Sudah memesan? Cek pesanan</a>
            </p>
        </div>

        @if ($barang->isNotEmpty())
            {{-- Laptop: panel "Pesanan Anda". Isi daftar disusun skrip dari kartu yang dipilih. --}}
            <aside class="s-kartu s-toko-panel" aria-labelledby="judul-pesanan-anda">
                <div class="s-kartu__kepala">
                    <span class="s-ubin"><i class="ph-duotone ph-shopping-bag" aria-hidden="true"></i></span>
                    <h2 id="judul-pesanan-anda" class="s-kartu__judul">Pesanan Anda</h2>
                    <x-badge :titik="false"><span data-s-toko-jumlah>0</span> barang</x-badge>
                </div>
                <p class="s-toko-panel__kosong" data-s-toko-panel-kosong>Belum ada barang. Ketuk Tambah pada barang yang ingin dipesan.</p>
                <ul class="s-toko-panel__daftar" data-s-toko-panel-daftar></ul>
                <div class="s-toko-panel__total">
                    <span>Total</span>
                    <b data-s-toko-total>Rp0</b>
                </div>
                <x-button type="submit" penuh class="s-toko__lanjut" data-s-toko-lanjut>Lanjut pesan</x-button>
                <p class="s-toko__catatan s-toko__catatan--kiri">Bayar saat barang diterima. Harga bisa berubah bila toko mengubah harga sebelum pesanan dikirim.</p>
            </aside>
        @endif
    </form>

    @if ($barang->isNotEmpty())
        <x-slot:bawah>
            {{-- HP: bilah bawah. --}}
            <div class="s-toko-bilah" data-s-toko-bilah>
                <div class="s-toko-bilah__ringkas" aria-live="polite">
                    <span class="s-toko-bilah__jumlah"><span data-s-toko-jumlah>0</span> barang</span>
                    <b class="s-toko-bilah__total" data-s-toko-total>Rp0</b>
                </div>
                <x-button type="submit" form="form-keranjang" class="s-toko__lanjut s-toko-bilah__tombol" data-s-toko-lanjut>Lanjut pesan</x-button>
            </div>
        </x-slot:bawah>
    @endif
</x-layouts.toko>
