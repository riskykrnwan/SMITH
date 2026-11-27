{{-- Barang masuk (docs/desain/layar/barang-masuk.md). Khusus pemilik. --}}
<x-app-shell judul="Barang masuk">
    <div class="s-masuk" data-s-masuk>
        <x-page-head judul="Barang masuk" subjudul="Salin isi nota pemasok. Satuan beli diubah ke satuan jual otomatis." />

        @if ($disimpan)
            <x-note ikon="check-circle" role="status" class="s-masuk__kabar">
                Barang masuk dari {{ $disimpan['pemasok'] }} disimpan, total {{ $disimpan['total'] }}.
                Stok {{ $disimpan['barang'] }} barang sudah bertambah.
                @if ($disimpan['pemasok_baru'])
                    Nomor WhatsApp pemasok baru bisa dilengkapi di halaman Pemasok.
                @endif
                <a href="{{ route('stok.index') }}" class="s-masuk__tautan">Lihat sisa stok</a>
            </x-note>
        @endif

        <form method="POST" action="{{ route('barang-masuk.simpan') }}" class="s-masuk__isi" novalidate data-s-masuk-form>
            @csrf

            <div class="s-masuk__utama">
                <section class="s-kartu s-masuk__nota" aria-labelledby="judul-nota">
                    <h2 id="judul-nota" class="s-masuk__judul">Nota pemasok</h2>
                    <div class="s-masuk__nota-kolom">
                        <x-combobox label="Pemasok" name="pemasok" :opsi="$pemasok" tambah="pemasok" placeholder="Pilih atau ketik pemasok" />
                        <x-field label="Nomor nota" name="nomor_nota" placeholder="Boleh dikosongkan" maxlength="60" autocomplete="off" />
                        <x-field label="Tanggal" name="tanggal" :value="$hariIni" placeholder="dd/mm/yyyy" inputmode="numeric"
                            maxlength="10" autocomplete="off" />
                    </div>
                </section>

                <section class="s-kartu s-masuk__daftar" aria-labelledby="judul-barang-nota">
                    <div class="s-masuk__kepala">
                        <h2 id="judul-barang-nota" class="s-masuk__judul">Barang di nota</h2>
                        <x-button varian="secondary" data-s-masuk-tambah>Tambah baris</x-button>
                    </div>

                    @error('item')
                        <p class="s-field__galat" role="alert"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $message }}</span></p>
                    @enderror

                    <div class="s-masuk__baris-daftar" data-s-masuk-daftar>
                        @foreach ($baris as $i => $b)
                            @include('barang-masuk._baris', ['i' => $i, 'b' => $b])
                        @endforeach
                    </div>
                    <p class="s-masuk__kosong teks-sekunder" data-s-masuk-kosong @if ($baris->isNotEmpty()) hidden @endif>
                        Belum ada barang. Tekan Tambah baris untuk mengisi barang dari nota.
                    </p>
                    <p class="visually-hidden" aria-live="polite" data-s-masuk-status></p>

                    <template data-s-masuk-templat>
                        @include('barang-masuk._baris', ['i' => '__i__', 'b' => ['barang_id' => '', 'jumlah' => '', 'satuan' => '', 'harga' => '']])
                    </template>
                </section>
            </div>

            <aside class="s-kartu s-masuk__ringkas" aria-labelledby="judul-ringkasan">
                <h2 id="judul-ringkasan" class="s-masuk__judul">Ringkasan</h2>
                <ul class="s-masuk__ringkas-daftar" data-s-masuk-ringkas></ul>
                <p class="s-masuk__ringkas-kosong teks-sekunder" data-s-masuk-ringkas-kosong>Belum ada barang di nota.</p>
                <p class="s-masuk__total"><span>Total</span><strong data-s-masuk-total>Rp0</strong></p>
                <x-button type="submit" varian="primary" penuh class="s-masuk__simpan">Simpan barang masuk</x-button>
            </aside>
        </form>

        <script type="application/json" data-s-masuk-barang-data>@json($dataBarang)</script>
    </div>
</x-app-shell>
