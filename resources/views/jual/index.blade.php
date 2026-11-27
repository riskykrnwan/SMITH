{{-- Catat jual (docs/desain/layar/jual.md). Pemilik dan pekerja, layar sama. --}}
<x-app-shell judul="Catat penjualan">
    <div class="s-jual" data-s-jual>
        <x-page-head judul="Catat penjualan" subjudul="Pilih barang yang dibeli, atur jumlahnya, lalu simpan." />

        @if ($dibatalkan)
            <x-note ikon="arrow-counter-clockwise" role="status" class="s-jual__kabar">
                Penjualan {{ $dibatalkan }} dibatalkan. Stok sudah dikembalikan. Pesanannya dikembalikan ke panel supaya bisa dikoreksi lalu disimpan lagi.
            </x-note>
        @endif
        @if ($galatBatal)
            <p class="s-field__galat s-jual__kabar" role="alert"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $galatBatal }}</span></p>
        @endif

        <div class="s-jual__isi">
            <section class="s-kartu s-jual__katalog" aria-label="Daftar barang">
                <label class="s-cari-barang">
                    <i class="ph-bold ph-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" class="s-cari-barang__isian" placeholder="Cari barang atau scan barcode"
                        aria-label="Cari barang atau scan barcode" autocomplete="off" enterkeyhint="search" data-s-jual-cari>
                    <i class="ph ph-barcode s-cari-barang__barcode" aria-hidden="true"></i>
                </label>

                @if ($kategori->count() > 1)
                    <div class="s-chip-baris" role="group" aria-label="Kategori" data-s-chip-tunggal data-s-jual-kategori>
                        <x-chip value="" aktif>Semua</x-chip>
                        @foreach ($kategori as $k)
                            <x-chip :value="$k->id">{{ $k->nama }}</x-chip>
                        @endforeach
                    </div>
                @endif

                @if ($barang->isEmpty())
                    <div class="s-jual__kosong">
                        <p class="s-jual__kosong-judul">Belum ada barang di kasir</p>
                        <p class="teks-sekunder mb-0">
                            @if (auth()->user()->adalahPemilik())
                                Tambahkan barang di Data barang supaya bisa dijual di sini.
                            @else
                                Minta pemilik toko menambahkan barang di Data barang.
                            @endif
                        </p>
                    </div>
                @else
                    <div class="s-jual__grid">
                        @foreach ($barang as $b)
                            <x-product-tile :id="$b['id']" :nama="$b['nama']" :harga="$b['harga']" :satuan="$b['satuan']"
                                :gambar="$b['gambar']" :stok="$b['stok']" :status="$b['status']"
                                :kategori="$b['kategori_id']" :barcode="$b['barcode']" />
                        @endforeach
                    </div>
                    <p class="s-jual__kosong teks-sekunder" role="status" data-s-jual-tak-cocok hidden>Tidak ada barang yang cocok. Coba kata lain atau pilih Semua.</p>
                @endif
            </section>

            <x-cart id="pesanan" :action="route('jual.simpan')" :awal="$keranjang" class="s-kartu s-jual__keranjang">
                @if ($errors->any())
                    <p class="s-field__galat" role="alert">
                        <i class="ph-duotone ph-warning" aria-hidden="true"></i>
                        <span>{{ $errors->first('item') ?: $errors->first() }}</span>
                    </p>
                @endif
            </x-cart>
        </div>
    </div>

    {{-- Keputusan 3: stok kurang boleh dijual setelah dikonfirmasi. --}}
    @if ($stokKurang)
        <x-modal id="dialog-stok-kurang" judul="Tetap catat?" buka>
            @foreach ($stokKurang as $k)
                <p>{{ $k['nama'] }}: stok tercatat {{ $k['teks'] }}, dijual {{ $k['diminta_teks'] }}.</p>
            @endforeach
            <p class="mt-2">Bila tetap dicatat, stok menjadi minus dan ditandai perlu dicek di Sisa stok.</p>
            <x-slot:aksi>
                <x-button type="submit" form="pesanan" name="tetap_catat" value="1" varian="primary" penuh>Tetap catat</x-button>
                <x-button varian="text" data-bs-dismiss="modal">Ubah jumlah</x-button>
            </x-slot:aksi>
        </x-modal>
    @endif

    @if ($disimpan)
        <x-modal id="dialog-simpan" judul="Penjualan disimpan" centang buka data-s-jual-disimpan>
            {{ $ringkasDisimpan }}. Stok sudah dikurangi.
            <x-slot:aksi>
                <x-button varian="primary" penuh data-bs-dismiss="modal">Catat penjualan baru</x-button>
                @can('batalkan', $disimpan)
                    <form method="POST" action="{{ route('penjualan.batal', $disimpan) }}">
                        @csrf
                        <x-button type="submit" varian="text">Batalkan penjualan ini</x-button>
                    </form>
                @endcan
            </x-slot:aksi>
        </x-modal>
    @endif
</x-app-shell>
