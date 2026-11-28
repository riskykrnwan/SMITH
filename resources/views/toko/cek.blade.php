{{--
    Cek pesanan (toko-online.md): kode + nomor HP harus cocok. Tampil juga saat alamat status dibuka tanpa akses,
    dengan jawaban yang sama baik kodenya ada maupun tidak.
--}}
<x-layouts.toko :toko="$toko" :buka="$buka" judul="Cek pesanan" class="s-toko--sempit">
    <a href="{{ route('toko.katalog', $toko) }}" class="s-kembali">
        <i class="ph-bold ph-caret-left" aria-hidden="true"></i>Kembali ke halaman toko
    </a>

    <div class="s-toko__kepala">
        <h1 class="s-toko__judul s-toko__judul--sedang">Cek pesanan</h1>
        <p class="s-toko__sub">Masukkan kode pesanan dan nomor HP yang dipakai saat memesan.</p>
    </div>

    <form method="POST" action="{{ route('toko.cek.kirim', $toko) }}" class="s-toko-form" novalidate>
        @csrf
        <x-card class="s-toko-form__kartu">
            <x-field label="Kode pesanan" name="kode" :value="$kode" placeholder="PSN-..." autocomplete="off" autocapitalize="characters"
                spellcheck="false" maxlength="20" aria-required="true" />
            <x-field label="Nomor HP atau WhatsApp" name="no_hp" tipe="tel" inputmode="tel" autocomplete="tel" maxlength="20" aria-required="true" />

            @error('cek')
                <x-note bahaya ikon="warning" role="alert">{{ $message }}</x-note>
            @enderror
        </x-card>

        <x-button type="submit" penuh ikon="magnifying-glass" class="s-toko__lanjut" data-teks-memuat="Memeriksa…">Lihat status</x-button>
    </form>
</x-layouts.toko>
