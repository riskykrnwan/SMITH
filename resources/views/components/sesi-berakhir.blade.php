{{--
    Lembar "Sesi berakhir" (docs/desain/layar/keamanan.md, screenshot baru/SesiBerakhirHP.png).
    HP: lembar bawah. Tablet dan laptop: dialog di tengah. Keduanya di atas lapisan gelap (modal Bootstrap).
    - Di halaman Masuk dibuka langsung ("buka") setelah sesi berakhir; "Masuk lagi" menutup lembar dan memfokuskan form.
    - Di kerangka aplikasi dipasang tertutup dengan "detik" = umur sesi; kerangka.js membukanya bila tidak ada
      aktivitas selama itu. Tidak bisa ditutup (sesi sudah habis); "Masuk lagi" menuju halaman Masuk.
--}}
@props(['buka' => false, 'detik' => null])

<div {{ $attributes->class('modal fade s-dialog s-sesi') }} id="dialog-sesi-berakhir" tabindex="-1" aria-labelledby="dialog-sesi-berakhir-judul"
    aria-describedby="dialog-sesi-berakhir-teks" aria-hidden="true"
    @if ($buka) data-s-modal-buka @endif
    @if ($detik) data-s-sesi="{{ (int) $detik }}" data-bs-backdrop="static" data-bs-keyboard="false" @endif>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content s-sesi__isi">
            <span class="s-sesi__ubin" aria-hidden="true"><i class="ph-duotone ph-clock-countdown"></i></span>
            <h2 id="dialog-sesi-berakhir-judul" class="s-sesi__judul">Sesi berakhir</h2>
            <p id="dialog-sesi-berakhir-teks" class="s-sesi__teks">
                Anda keluar otomatis setelah 2 jam tanpa aktivitas, supaya akun aman bila HP dipakai orang lain.
                Penjualan yang sudah disimpan tetap aman.
            </p>
            @if ($detik)
                <x-button :href="route('masuk')" penuh class="s-sesi__tombol">Masuk lagi</x-button>
            @else
                <x-button penuh class="s-sesi__tombol" data-bs-dismiss="modal" data-s-sesi-fokus="#isian-nama_pengguna">Masuk lagi</x-button>
            @endif
        </div>
    </div>
</div>
