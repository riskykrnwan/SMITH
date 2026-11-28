{{--
    Status pesanan untuk pelanggan (toko-online.md, screenshot baru/TokoStatusHP.png). Hanya untuk peramban yang
    mengirim pesanan ini atau yang memasukkan kode + nomor HP yang cocok. Tidak menampilkan data pelanggan.
--}}
<x-layouts.toko :toko="$toko" :buka="$buka" judul="Status pesanan" class="s-toko--sempit s-toko--status">
    <div class="s-toko-terkirim">
        @if ($terkirim)
            <span class="s-toko-terkirim__ikon" aria-hidden="true"><i class="ph-duotone ph-check-circle"></i></span>
            <h1 class="s-toko__judul s-toko__judul--sedang">Pesanan terkirim</h1>
            <p class="s-toko__sub">{{ $toko->nama }} akan menghubungi Anda lewat WhatsApp.</p>
        @else
            <h1 class="s-toko__judul s-toko__judul--sedang">Status pesanan</h1>
        @endif
    </div>

    <x-card class="s-toko-kode">
        <span class="s-toko-kode__label">Kode pesanan</span>
        <b class="s-toko-kode__nilai">{{ $pesanan->kode }}</b>
        <span class="s-toko-kode__petunjuk">Simpan kode ini. Untuk melihat status, buka halaman toko lalu pilih Cek pesanan.</span>
    </x-card>

    <x-card class="s-toko-langkah" aria-labelledby="judul-status">
        <h2 id="judul-status" class="s-toko-langkah__judul">Status</h2>
        @if ($dibatalkan)
            <x-note bahaya ikon="x-circle">Pesanan ini dibatalkan toko. Hubungi toko bila ada pertanyaan.</x-note>
        @else
            <ol class="s-toko-langkah__daftar">
                @foreach ($langkah as $l)
                    <li @class(['s-toko-langkah__baris', 'is-lewat' => $l['lewat']])>
                        <span class="s-toko-langkah__titik" aria-hidden="true">
                            @if ($l['lewat'])<i class="ph-bold ph-check"></i>@endif
                        </span>
                        <span class="s-toko-langkah__teks">
                            <b>{{ $l['label'] }}</b>@if ($l['lewat'])<span class="visually-hidden">, sudah</span>@endif
                            <span>{{ $l['keterangan'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-card>

    @if ($waToko)
        <x-button :href="$waToko" varian="secondary" ikon="whatsapp-logo" penuh class="s-toko-hubungi" target="_blank" rel="noopener">
            Hubungi toko
        </x-button>
    @endif
    <x-button :href="route('toko.katalog', $toko)" varian="text" class="s-toko-kembali">Kembali ke halaman toko</x-button>
</x-layouts.toko>
