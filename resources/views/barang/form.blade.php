{{--
    Tambah barang dan Ubah barang (docs/desain/layar/data-barang.md). Khusus pemilik.
    Label "Isi satu ...", "Harga jual per ...", satuan di "Pesan ulang kalau sisa", kotak info, dan pratinjau
    diperbarui resources/js/barang.js saat form diisi. Server tetap memvalidasi semuanya (SimpanBarangRequest).
--}}
@php
    $ubah = $barang !== null;
    // Nama satuan terpilih: dari daftar (id) atau teks baru hasil "Tambah satuan" yang dikembalikan setelah gagal validasi.
    $namaPilihan = function (array $opsi, string $kunci, $bawaan) {
        $v = old($kunci, $bawaan);

        return $v === null || $v === '' ? null : ($opsi[$v] ?? (string) $v);
    };
    $namaBeli = $namaPilihan($opsiBeli, 'satuan_beli', $nilai['satuan_beli']);
    $namaJual = $satuanJualTerkunci ? $barang->satuanJual->nama : $namaPilihan($opsiJual, 'satuan_jual', $nilai['satuan_jual']);
    $namaKategori = $namaPilihan($opsiKategori, 'kategori', $nilai['kategori']);
    $isi = old('isi', $nilai['isi']);
    $nama = old('nama', $nilai['nama']);
    $harga = old('harga_jual', $nilai['harga_jual']);
    $tampil = (bool) old('tampil_di_kasir', $nilai['tampil_di_kasir']);
    $tampilOnline = (bool) old('tampil_online', $nilai['tampil_online']);
@endphp

<x-app-shell :judul="$judul">
    <div class="s-barang-form" data-s-barang-form>
        <x-page-head :judul="$judul" subjudul="Diisi sekali, dipakai di semua pencatatan."
            :kembali="['url' => route('barang.index'), 'label' => 'Data barang']" />

        @if ($galatHapus)
            <x-note ikon="warning" bahaya role="alert" class="s-barang-form__galat">{{ $galatHapus }}</x-note>
        @endif

        <div class="s-barang-form__isi">
            <form method="POST" action="{{ $ubah ? route('barang.update', $barang) : route('barang.store') }}"
                enctype="multipart/form-data" class="s-barang-form__form" novalidate data-s-barang-form-isian>
                @csrf
                @if ($ubah) @method('PUT') @endif

                <x-card judul="Informasi barang" id-judul="judul-informasi" class="s-barang-form__kartu">
                    <div class="s-barang-form__grid s-barang-form__grid--info">
                        <x-field label="Nama barang" name="nama" :value="$nilai['nama']" maxlength="120" autocomplete="off" required
                            data-s-barang-nama />
                        <x-combobox label="Kategori" name="kategori" :opsi="$opsiKategori" :value="$nilai['kategori']" tambah="kategori"
                            placeholder="Pilih atau ketik kategori" data-s-barang-kategori />
                        <x-combobox label="Pemasok" name="pemasok" :opsi="$opsiPemasok" :value="$nilai['pemasok']" tambah="pemasok"
                            placeholder="Pilih atau ketik pemasok" />
                        <x-field label="Kode barcode" name="kode_barcode" :value="$nilai['kode_barcode']" opsional placeholder="Ketik atau scan"
                            maxlength="50" autocomplete="off" />
                    </div>
                </x-card>

                {{--
                    Foto barang (tahap 10). Tanpa foto, gambar dipilih otomatis dari kategori. Pratinjau, "Hapus foto",
                    dan pemeriksaan awal jenis serta ukuran berkas di resources/js/barang.js; server tetap memvalidasi.
                    Tanpa skrip, "Hapus foto" mengirim form dengan hapus_foto=1 (input tersembunyi lebih dulu supaya
                    nilai tombol yang menang).
                --}}
                <x-card judul="Foto barang" id-judul="judul-foto" class="s-barang-form__kartu">
                    <div class="s-barang-foto" data-s-barang-foto data-ada-foto="{{ $adaFoto ? '1' : '0' }}">
                        <span class="s-ubin-barang s-barang-foto__ubin">
                            <img @if ($gambar) src="{{ $gambar }}" @else hidden @endif alt="{{ $nama ?: 'Gambar barang' }}"
                                width="56" height="56" data-s-foto-gambar>
                            <i class="ph-duotone ph-package" aria-hidden="true" data-s-foto-ikon @if ($gambar) hidden @endif></i>
                        </span>
                        <div class="s-barang-foto__isi">
                            <p id="isian-foto-status" class="s-barang-foto__status" aria-live="polite" data-s-foto-status>
                                {{ $adaFoto ? 'Memakai foto barang.' : 'Memakai gambar dari kategori.' }}
                            </p>
                            <div class="s-barang-foto__aksi">
                                <input type="file" id="isian-foto" name="foto" accept="image/*" class="visually-hidden s-barang-foto__berkas"
                                    aria-describedby="isian-foto-status isian-foto-ket @if ($errors->has('foto')) isian-foto-galat @endif"
                                    @if ($errors->has('foto')) aria-invalid="true" @endif data-s-foto-berkas>
                                <label for="isian-foto" class="s-btn s-btn--secondary s-barang-foto__pilih">
                                    <i class="ph-duotone ph-camera" aria-hidden="true"></i>
                                    <span data-s-foto-pilih>{{ $adaFoto ? 'Ganti foto' : 'Pilih foto' }}</span>
                                </label>
                                <input type="hidden" name="hapus_foto" value="{{ $adaFoto && old('hapus_foto') ? '1' : '0' }}" data-s-foto-hapus-isian>
                                <button type="submit" name="hapus_foto" value="1" class="s-btn s-btn--text s-barang-foto__hapus"
                                    data-s-foto-hapus @unless ($adaFoto) hidden @endunless>
                                    <i class="ph-duotone ph-trash" aria-hidden="true"></i>
                                    Hapus foto
                                </button>
                            </div>
                            <p id="isian-foto-ket" class="s-field__ket">JPG, PNG, atau WebP, paling besar 2 MB. Di HP bisa langsung memotret.</p>
                            <p id="isian-foto-galat" class="s-field__galat" @unless ($errors->has('foto')) hidden @endunless data-s-foto-galat>
                                <i class="ph-duotone ph-warning" aria-hidden="true"></i><span data-s-foto-galat-teks>{{ $errors->first('foto') }}</span>
                            </p>
                        </div>
                    </div>
                </x-card>

                <x-card judul="Satuan" id-judul="judul-satuan" class="s-barang-form__kartu">
                    <div class="s-barang-form__grid s-barang-form__grid--satuan">
                        <x-combobox label="Dibeli per" name="satuan_beli" :opsi="$opsiBeli" :value="$nilai['satuan_beli']" tambah="satuan"
                            judul-grup="Satuan yang sering dipakai" keterangan="Satuan saat barang datang dari pemasok." placeholder="Pilih"
                            data-s-barang-beli />
                        <x-field :label="'Isi satu '.($namaBeli ?? 'satuan beli')" name="isi" :value="$nilai['isi']" angka inputmode="decimal"
                            autocomplete="off" data-s-barang-isi />
                        @if ($satuanJualTerkunci)
                            <div class="s-field">
                                <label for="isian-satuan-jual-terkunci" class="s-field__label">Dijual per</label>
                                <input id="isian-satuan-jual-terkunci" type="text" class="s-isian" value="{{ $namaJual }}" disabled
                                    aria-describedby="isian-satuan-jual-terkunci-ket" data-s-barang-jual>
                                <input type="hidden" name="satuan_jual" value="{{ $barang->satuan_jual_id }}">
                                <p id="isian-satuan-jual-terkunci-ket" class="s-field__ket">Tidak bisa diganti karena barang ini sudah punya riwayat stok.</p>
                            </div>
                        @else
                            <x-combobox label="Dijual per" name="satuan_jual" :opsi="$opsiJual" :value="$nilai['satuan_jual']" tambah="satuan"
                                judul-grup="Satuan yang sering dipakai" keterangan="Satuan saat barang dijual ke pembeli." placeholder="Pilih"
                                data-s-barang-jual />
                        @endif
                    </div>
                    <x-note data-s-barang-info>
                        @include('barang._info', ['beli' => $namaBeli, 'jual' => $namaJual, 'isi' => $isi])
                    </x-note>
                </x-card>

                <x-card judul="Harga dan stok" id-judul="judul-harga" class="s-barang-form__kartu">
                    <div class="s-barang-form__grid s-barang-form__grid--harga">
                        <x-field :label="'Harga jual per '.($namaJual ?? 'satuan jual')" name="harga_jual" :value="$nilai['harga_jual']" angka
                            inputmode="numeric" placeholder="Rp0" autocomplete="off" data-s-barang-harga />
                        <x-field label="Pesan ulang kalau sisa" name="batas_pesan" :value="$nilai['batas_pesan']" inputmode="decimal"
                            :akhiran="$namaBeli ?? ''" keterangan="Barang tampil menipis bila sisanya kurang dari angka ini."
                            autocomplete="off" />
                    </div>
                    <label class="s-centang">
                        <input type="hidden" name="tampil_di_kasir" value="0">
                        <input type="checkbox" name="tampil_di_kasir" value="1" @checked($tampil)>
                        <span>Tampilkan di halaman Catat jual</span>
                    </label>
                    <label class="s-centang">
                        <input type="hidden" name="tampil_online" value="0">
                        <input type="checkbox" name="tampil_online" value="1" @checked($tampilOnline)>
                        <span>Tampilkan di toko online</span>
                    </label>
                </x-card>

                <div class="s-barang-form__aksi">
                    @if ($ubah)
                        <x-button varian="bahaya" ikon="trash" data-bs-toggle="modal" data-bs-target="#dialog-hapus-barang"
                            class="s-barang-form__hapus">Hapus barang</x-button>
                    @endif
                    <x-button varian="secondary" :href="route('barang.index')">Batal</x-button>
                    <x-button type="submit" varian="primary">Simpan barang</x-button>
                </div>
            </form>

            <aside class="s-kartu s-barang-form__pratinjau" aria-labelledby="judul-pratinjau">
                <h2 id="judul-pratinjau" class="s-kartu__judul">Tampil di Catat jual</h2>
                <div class="s-produk is-terpilih s-produk--pratinjau" aria-hidden="true">
                    <span class="s-ubin-barang s-produk__ubin">
                        <img @if ($gambar) src="{{ $gambar }}" @else hidden @endif alt="{{ $nama ?: 'Gambar barang' }}" width="34" height="34" data-s-pratinjau-gambar>
                        <i class="ph-duotone ph-package" data-s-pratinjau-ikon @if ($gambar) hidden @endif></i>
                    </span>
                    <span class="s-produk__teks">
                        <span class="s-produk__nama" data-s-pratinjau-nama>{{ $nama ?: 'Nama barang' }}</span>
                        <span class="s-produk__harga"><b data-s-pratinjau-harga>{{ \App\Support\Rupiah::tampil((int) preg_replace('/\D/', '', (string) $harga)) }}</b> <span>/ <span data-s-pratinjau-satuan>{{ $namaJual ?? 'satuan' }}</span></span></span>
                        <span class="s-produk__stok">{{ $ubah ? 'Sisa '.$barang->teksSetara() : 'Stok diisi saat barang masuk' }}</span>
                    </span>
                </div>
                <p class="s-barang-form__bantu">Gambar barang dipilih otomatis dari kategori. Bisa diganti dengan foto barang.</p>
            </aside>
        </div>

        <script type="application/json" data-s-barang-peta>@json($petaGambar)</script>

        @if ($ubah)
            <x-modal id="dialog-hapus-barang" judul="Hapus {{ $barang->nama }}?">
                Barang ini hilang dari Data barang, Catat jual, Sisa stok, dan Barang masuk. Riwayat stok, penjualan, dan nota lama tetap tersimpan.
                <x-slot:aksi>
                    <form method="POST" action="{{ route('barang.destroy', $barang) }}" class="s-barang-form__hapus-form">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" varian="bahaya" penuh>Hapus barang</x-button>
                    </form>
                    <x-button varian="secondary" penuh data-bs-dismiss="modal">Batal</x-button>
                </x-slot:aksi>
            </x-modal>
        @endif
    </div>
</x-app-shell>
