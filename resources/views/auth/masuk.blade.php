{{--
    Masuk dan Daftar toko baru (docs/desain/layar/masuk-daftar.md, screenshot Auth.png, AuthHP.png, DaftarHP.png;
    keadaan terkunci dan sesi berakhir: layar/keamanan.md, screenshot baru/MasukTerkunciHP.png, SesiBerakhirHP.png).
    Satu tampilan untuk dua tab: /masuk ($tab = masuk) dan /daftar ($tab = daftar).
--}}
@php
    $masuk = $tab === 'masuk';

    // Keadaan terkunci: sisa detik dari MasukRequest (flash). Tombol nonaktif sejak HTML, jadi tetap terkunci tanpa skrip;
    // server juga menolak sampai waktunya habis.
    $tunggu = $masuk ? (int) session(\App\Http\Requests\MasukRequest::SESI_TUNGGU, 0) : 0;

    // Galat masuk yang tidak boleh menyebut kolom mana yang salah tampil di kotak di atas tombol, bukan di bawah kolom.
    $galatNama = $errors->first('nama_pengguna');
    $galatKotak = $errors->first('umum') ?: $errors->first('daftar');
    if ($masuk && ($tunggu > 0 || in_array($galatNama, [\App\Http\Requests\MasukRequest::PESAN_GAGAL, \App\Http\Middleware\PastikanAkunAktif::PESAN], true)
        || str_starts_with((string) $galatNama, 'Terlalu banyak'))) {
        $galatKotak = $tunggu > 0 ? null : $galatNama;
        $galatNama = '';
    }

    // "Tetap masuk" tercentang bawaan; setelah gagal mengikuti pilihan terakhir.
    $tetapMasuk = old('nama_pengguna') === null ? true : (bool) old('tetap_masuk');
@endphp

<x-layouts.dasar :judul="$masuk ? 'Masuk' : 'Daftar toko baru'" class="s-badan-tamu">
    @if (session('status'))
        <x-toast>{{ session('status') }}</x-toast>
    @endif

    <div class="s-tamu">
        <aside class="s-tamu__panel" aria-label="Tentang SMITH">
            <span class="s-tamu__merek">
                <img src="{{ asset('aset/logo-smith.svg') }}" alt="" width="40" height="40">
                <span>SMITH</span>
            </span>
            <div class="s-tamu__ajak">
                <p class="s-tamu__slogan">Toko Anda, tercatat rapi setiap hari</p>
                <p class="s-tamu__lead">Pekerja mencatat penjualan dari HP. Sisa stok terhitung sendiri. Pemilik melihat rekap dari mana saja.</p>
            </div>
            <img src="{{ asset('aset/ilustrasi-toko.svg') }}" alt="" class="s-tamu__ilustrasi" width="460" height="320">
        </aside>

        <main id="isi-utama" class="s-tamu__utama">
            {{-- Tautan "Halaman depan" ke Landing (masuk-daftar.md; ditampilkan lagi setelah Landing dibangun, tahap 8). --}}
            <div class="s-tamu__atas">
                <a href="{{ route('awal') }}" class="s-tamu__merek s-tamu__merek--hp" aria-label="SMITH, halaman depan">
                    <img src="{{ asset('aset/logo-smith.svg') }}" alt="" width="34" height="34">
                    <span>SMITH</span>
                </a>
                <a href="{{ route('awal') }}" class="s-tamu__depan">
                    <i class="ph-bold ph-caret-left" aria-hidden="true"></i>Halaman depan
                </a>
            </div>

            <div @class(['s-tamu__tengah', 's-tamu__tengah--atas' => ! $masuk])>
                <div class="s-tamu__isi">
                    <div class="s-tamu__kepala">
                        <h1 class="s-tamu__judul">{{ $masuk ? 'Masuk ke toko Anda' : 'Daftarkan toko Anda' }}</h1>
                        <p class="s-tamu__sub">
                            {{ $masuk
                                ? 'Pemilik dan pekerja masuk di sini. Menu yang tampil menyesuaikan peran.'
                                : 'Isi empat hal ini. Setelah itu kami pandu menyiapkan toko dalam empat langkah.' }}
                        </p>
                    </div>

                    <x-segmented label="Masuk atau daftar" class="s-tamu__tab" :nilai="$tab"
                        :pilihan="['masuk' => 'Masuk', 'daftar' => 'Daftar toko baru']"
                        :tautan="['masuk' => route('masuk'), 'daftar' => route('daftar')]" />

                    @if ($masuk)
                        <form method="POST" action="{{ route('masuk.kirim') }}" class="s-tamu__form" novalidate data-s-masuk-akun>
                            @csrf
                            <x-field label="Nama pengguna atau nomor HP" name="nama_pengguna" placeholder="contoh: kasir1"
                                autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" aria-required="true"
                                :galat="$galatNama" />

                            <x-field label="Kata sandi" name="kata_sandi" sandi autocomplete="current-password" aria-required="true">
                                <x-slot:aksi-label>
                                    <button type="button" class="s-field__aksi" data-bs-toggle="modal" data-bs-target="#dialog-lupa-sandi">
                                        Lupa kata sandi?
                                    </button>
                                </x-slot:aksi-label>
                            </x-field>

                            {{-- Saat terkunci centang dan catatan disembunyikan seperti desain; tampil lagi setelah hitung mundur. --}}
                            <label class="s-centang s-tamu__centang" @if ($tunggu > 0) hidden data-s-tunggu-sembunyi @endif>
                                <input type="checkbox" name="tetap_masuk" value="1" @checked($tetapMasuk)>
                                <span>Tetap masuk di perangkat ini</span>
                            </label>

                            @if ($tunggu > 0)
                                <x-note bahaya ikon="lock-key" class="s-tamu__galat" role="alert" data-s-tunggu-kotak>
                                    <strong>Terlalu banyak percobaan masuk.</strong>
                                    Coba lagi dalam <span data-s-tunggu-angka>{{ $tunggu }}</span> detik.
                                    Lupa kata sandi? Pekerja minta pemilik toko mengganti kata sandi.
                                </x-note>
                            @elseif ($galatKotak)
                                <x-note bahaya ikon="warning" class="s-tamu__galat" role="alert">{{ $galatKotak }}</x-note>
                            @endif

                            <x-button type="submit" penuh class="s-tamu__kirim" :disabled="$tunggu > 0"
                                :data-s-tunggu="$tunggu > 0 ? $tunggu : null">
                                {{ $tunggu > 0 ? "Masuk (tunggu {$tunggu} detik)" : 'Masuk' }}
                            </x-button>
                            <p class="s-tamu__catatan" @if ($tunggu > 0) hidden data-s-tunggu-sembunyi @endif>Pekerja memakai nama pengguna dan kata sandi yang dibuat pemilik toko.</p>
                            <p class="visually-hidden" aria-live="polite" data-s-tunggu-status></p>
                        </form>
                    @else
                        <form method="POST" action="{{ route('daftar.kirim') }}" class="s-tamu__form" novalidate>
                            @csrf
                            <x-field label="Nama Anda" name="nama" autocomplete="name" aria-required="true" maxlength="120" />
                            <x-field label="Nomor WhatsApp" name="no_whatsapp" tipe="tel" inputmode="tel" autocomplete="tel"
                                placeholder="08xx xxxx xxxx" keterangan="Dipakai untuk masuk dan memulihkan akun." aria-required="true" maxlength="20" />
                            <x-field label="Nama toko" name="nama_toko" placeholder="contoh: Toko Berkah Jaya" autocomplete="organization"
                                aria-required="true" maxlength="120" />
                            <x-field label="Kata sandi" name="kata_sandi" tipe="password" autocomplete="new-password"
                                keterangan="Paling sedikit 8 karakter." aria-required="true" :value="null" />

                            @if ($galatKotak)
                                <x-note bahaya ikon="warning" class="s-tamu__galat" role="alert">{{ $galatKotak }}</x-note>
                            @endif

                            <x-button type="submit" penuh class="s-tamu__kirim" data-teks-memuat="Mendaftarkan…">Daftar dan siapkan toko</x-button>
                            <p class="s-tamu__catatan">Hanya pemilik yang mendaftar. Akun pekerja dibuat pemilik setelah toko siap.</p>
                        </form>
                    @endif
                </div>
            </div>
        </main>
    </div>

    @if ($masuk)
        {{-- Lupa kata sandi (masuk-daftar.md keputusan 1): belum ada pemulihan otomatis. --}}
        <x-modal id="dialog-lupa-sandi" judul="Lupa kata sandi?">
            <p><strong>Pekerja:</strong> minta pemilik toko mengganti kata sandi Anda di Pengaturan.</p>
            <p><strong>Pemilik:</strong> hubungi admin SMITH untuk memulihkan akun.</p>
            <x-slot:aksi><x-button penuh data-bs-dismiss="modal">Mengerti</x-button></x-slot:aksi>
        </x-modal>
    @endif

    @if (session('sesi_berakhir'))
        <x-sesi-berakhir buka />
    @endif
</x-layouts.dasar>
