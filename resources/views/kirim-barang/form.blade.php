{{--
    Kirim barang dan Ubah kiriman (docs/desain/layar/kirim-barang.md). Hanya akun pemasok.
    Satu baris per barang yang dipasok pemasok ini ke toko ini, Habis dan Menipis dulu. Isi jumlah dalam satuan beli
    untuk barang yang dikirim; baris dengan jumlah kosong tidak ikut. Dibuka dari pemberitahuan stok menipis
    (?barang=), jumlah saran sudah terisi dan barisnya ditandai.
--}}
@php
    $ubah = $kiriman !== null;
    $judul = $ubah ? 'Ubah kiriman' : 'Kirim barang';
@endphp

<x-app-shell :judul="$judul">
    <div class="s-kirim">
        <x-page-head :judul="$judul"
            :subjudul="$ubah ? 'Bisa diubah selama toko belum menerima atau menolak kiriman ini.' : 'Barang yang Anda kirim ke '.$toko->nama.'. Toko memeriksa barangnya, lalu menerima atau menolak.'"
            :kembali="$ubah ? ['url' => route('pemasok-saya.kirim.show', $kiriman), 'label' => $kiriman->judul()] : null" />

        <form method="POST" action="{{ $ubah ? route('pemasok-saya.kirim.perbarui', $kiriman) : route('pemasok-saya.kirim.simpan') }}"
            class="s-kirim__isi" novalidate>
            @csrf
            @if ($ubah)
                @method('PUT')
            @endif

            <section class="s-kartu s-kirim__surat" aria-labelledby="judul-surat-jalan">
                <h2 id="judul-surat-jalan" class="s-masuk__judul">Surat jalan</h2>
                <div class="s-kirim__surat-kolom">
                    <x-field label="Nomor surat jalan atau nota" name="nomor_surat_jalan" :value="$nilai['nomor_surat_jalan']" maxlength="60"
                        autocomplete="off" required />
                    <x-field label="Tanggal kirim" name="tanggal_kirim" :value="$nilai['tanggal_kirim']" placeholder="dd/mm/yyyy" inputmode="numeric"
                        maxlength="10" autocomplete="off" required />
                    <x-field label="Catatan" name="catatan" :value="$nilai['catatan']" tipe="textarea" opsional maxlength="500" class="s-kirim__catatan" />
                </div>
            </section>

            <section class="s-kartu s-kirim__barang" aria-labelledby="judul-barang-kirim">
                <div class="s-kirim__kepala">
                    <h2 id="judul-barang-kirim" class="s-masuk__judul">Barang yang dikirim</h2>
                    <p class="s-kartu__catatan">Isi jumlah hanya untuk barang yang dikirim. Jumlah dan harga per satuan beli.</p>
                </div>

                @error('item')
                    <p class="s-field__galat" role="alert"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $message }}</span></p>
                @enderror

                @if ($baris->isEmpty())
                    <div class="s-stok__kosong">
                        <p class="s-stok__kosong-judul">Belum ada barang</p>
                        <p class="teks-sekunder mb-0">Barang muncul di sini setelah pemilik toko memilih Anda sebagai pemasok barang itu.</p>
                    </div>
                @else
                    <ul class="s-kirim__daftar">
                        @foreach ($baris as $b)
                            <li @class(['s-kirim__baris', 'is-dipilih' => $b['dipilih']]) @if ($b['dipilih']) id="barang-saran" @endif>
                                <div class="s-kirim__info">
                                    <span class="s-ubin-barang">
                                        @if ($b['gambar'])
                                            <img src="{{ $b['gambar'] }}" alt="" width="28" height="28" loading="lazy" decoding="async">
                                        @else
                                            <i class="ph-duotone ph-package" aria-hidden="true"></i>
                                        @endif
                                    </span>
                                    <span class="s-kirim__teks">
                                        <span class="s-kirim__nama">
                                            <b>{{ $b['nama'] }}</b>
                                            <x-badge :varian="$b['varian']">{{ $b['label'] }}</x-badge>
                                        </span>
                                        <span>{{ $b['sisa'] }}</span>
                                        <span>{{ $b['isi'] }}@if ($b['saran']). {{ $b['saran'] }}@endif</span>
                                    </span>
                                </div>
                                <div class="s-kirim__kolom">
                                    <x-field label="Jumlah" name="item[{{ $b['id'] }}][jumlah]" :value="$b['jumlah']" angka inputmode="decimal"
                                        autocomplete="off" :akhiran="$b['satuan']" aria-label="Jumlah {{ $b['nama'] }} dalam {{ $b['satuan'] }}" />
                                    <x-field label="Harga per {{ $b['satuan'] }}" name="item[{{ $b['id'] }}][harga]" :value="$b['harga']" angka
                                        inputmode="numeric" autocomplete="off" placeholder="Rp0" aria-label="Harga {{ $b['nama'] }} per {{ $b['satuan'] }}" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <div class="s-kirim__aksi">
                <x-button type="submit" ikon="paper-plane-tilt" data-teks-memuat="{{ $ubah ? 'Menyimpan…' : 'Mengirim…' }}" :disabled="$baris->isEmpty()">
                    {{ $ubah ? 'Simpan perubahan' : 'Kirim ke toko' }}
                </x-button>
                @if ($ubah)
                    <x-button varian="text" :href="route('pemasok-saya.kirim.show', $kiriman)">Batal ubah</x-button>
                @endif
            </div>
        </form>
    </div>
</x-app-shell>
