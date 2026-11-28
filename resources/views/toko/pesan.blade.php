{{--
    Data pemesan (toko-online.md, screenshot baru/TokoPesanHP.png). Barang diambil dari keranjang di sesi server,
    dengan harga saat ini. Kolom "situs" adalah jebakan robot (tersembunyi dari manusia dan pembaca layar).
--}}
@php
    $cara = old('cara_terima', 'ambil');
@endphp

<x-layouts.toko :toko="$toko" :buka="$buka" judul="Data pemesan" class="s-toko--sempit">
    <a href="{{ route('toko.katalog', $toko) }}" class="s-kembali">
        <i class="ph-bold ph-caret-left" aria-hidden="true"></i>Kembali pilih barang
    </a>

    <div class="s-toko__kepala">
        <h1 class="s-toko__judul s-toko__judul--sedang">Data pemesan</h1>
        <p class="s-toko__sub">Toko memakai data ini untuk menghubungi Anda tentang pesanan ini.</p>
    </div>

    @if ($errors->has('keranjang') || $errors->has('situs'))
        <x-note bahaya ikon="warning" role="alert">{{ $errors->first('keranjang') ?: $errors->first('situs') }}</x-note>
    @endif

    <form method="POST" action="{{ route('toko.kirim', $toko) }}" class="s-toko-form" novalidate data-s-toko-pesan>
        @csrf
        <x-card class="s-toko-form__kartu">
            <x-field label="Nama" name="nama_pelanggan" autocomplete="name" maxlength="120" aria-required="true" />
            <x-field label="Nomor HP atau WhatsApp" name="no_hp" tipe="tel" inputmode="tel" autocomplete="tel" maxlength="20"
                keterangan="Dipakai bersama kode pesanan untuk melihat status." aria-required="true" />

            <div class="s-field">
                <span class="s-field__label" id="label-cara-terima">Cara terima</span>
                <x-segmented label="Cara terima" name="cara_terima" :nilai="$cara" penuh
                    :pilihan="['ambil' => 'Ambil di toko', 'antar' => 'Diantar']" :ikon="['ambil' => 'storefront', 'antar' => 'truck']"
                    data-s-toko-cara />
                @error('cara_terima')
                    <p class="s-field__galat"><i class="ph-duotone ph-warning" aria-hidden="true"></i><span>{{ $message }}</span></p>
                @enderror
            </div>

            <div data-s-toko-alamat @if ($cara !== 'antar' && ! $errors->has('alamat_antar')) hidden @endif>
                <x-field label="Alamat antar" name="alamat_antar" tipe="textarea" maxlength="255" autocomplete="street-address"
                    keterangan="Wajib bila memilih Diantar." />
            </div>

            <x-field label="Catatan untuk toko" name="catatan" opsional="(boleh kosong)" maxlength="255" />

            {{-- Jebakan robot: harus kosong. --}}
            <div class="s-jebakan" aria-hidden="true">
                <label for="isian-situs">Situs web</label>
                <input id="isian-situs" type="text" name="situs" value="" tabindex="-1" autocomplete="off">
            </div>
        </x-card>

        <x-card class="s-toko-ringkas" aria-labelledby="judul-ringkasan">
            <h2 id="judul-ringkasan" class="s-toko-ringkas__judul">Ringkasan</h2>
            @if ($hargaBerubah)
                <x-note ikon="info">Harga sudah diperbarui sesuai harga toko saat ini.</x-note>
            @endif
            @if ($terbuang)
                <x-note ikon="info">Barang yang sudah tidak dijual online dikeluarkan dari pesanan.</x-note>
            @endif
            <ul class="s-toko-ringkas__daftar">
                @foreach ($baris as $b)
                    <li><span>{{ $b['nama'] }} {{ $b['jumlah'] }}</span><b>{{ \App\Support\Rupiah::tampil($b['subtotal']) }}</b></li>
                @endforeach
            </ul>
            <div class="s-toko-ringkas__total">
                <span>Total, bayar saat diterima</span>
                <b>{{ \App\Support\Rupiah::tampil($total) }}</b>
            </div>
        </x-card>

        <x-note ikon="shield-check" netral class="s-toko-privasi">
            Nama, nomor HP, dan alamat hanya dilihat oleh {{ $toko->nama }} untuk pesanan ini.
        </x-note>

        <x-button type="submit" penuh ikon="paper-plane-tilt" class="s-toko__lanjut">Kirim pesanan</x-button>
    </form>
</x-layouts.toko>
