{{--
    Kerangka aplikasi setelah masuk (docs/desain/layar/00-kerangka.md). Satu markup, tiga tata letak:
    - laptop >= 1180px: sidebar 264px, bisa diciutkan jadi rel 88px (disimpan di localStorage)
    - tablet 700–1179px: rel 88px permanen + laci dari tombol menu
    - HP < 700px: tanpa sidebar, laci dari tombol menu
--}}
@props(['judul' => null])

@php
    $pengguna = auth()->user();
    $menu = new \App\Support\Menu($pengguna);
    $grup = $menu->grup();
    $pemberitahuan = $menu->pemberitahuan();
    $belumDibaca = $menu->belumDibaca();
    $tersimpan = $menu->terbaru();
    $peran = $pengguna->labelPeran();
    // Pemasok tidak memakai pencarian (rute cari menolak pemasok) dan tidak membuka Catatan toko.
    $pemasok = $pengguna->adalahPemasok();
    // Teks kotak cari mengikuti yang boleh dicari tiap peran (CariService).
    $teksCari = $pengguna->adalahPemilik() ? 'Cari barang, nota, pemasok, pesanan' : 'Cari barang atau pesanan';
    $inisial = mb_strtoupper(mb_substr($pengguna->nama, 0, 1));
    // Kartu paket disembunyikan sampai fitur langganan dibuat (config warungkita.tampil_paket, 00-kerangka.md).
    $ujiCoba = config('warungkita.tampil_paket') && $pengguna->adalahPemilik() && $pengguna->toko?->paket === 'uji_coba';
@endphp

<x-layouts.dasar :judul="$judul" class="s-badan-aplikasi">
    <x-slot:kepala>
        {{-- Pasang keadaan sidebar sebelum halaman digambar supaya tidak berkedip. --}}
        <script>try { if (localStorage.getItem('warungkita.menu') === 'ciut') document.documentElement.classList.add('menu-ciut'); } catch (e) {}</script>
    </x-slot:kepala>

    <a href="#isi-utama" class="s-lewati">Langsung ke isi</a>

    <div class="s-app">
        <aside id="menu-samping" class="s-samping" aria-label="Menu">
            <div class="s-samping__kepala">
                <a href="{{ $pengguna->halamanAwal() }}" class="s-logo" aria-label="WarungKita, halaman awal">
                    <img src="{{ asset('aset/logo-warungkita.svg') }}" alt="" class="s-logo__gambar" width="40" height="40">
                    <span class="s-logo__teks" aria-hidden="true">WarungKita</span>
                </a>
                <button type="button" class="s-samping__tombol s-samping__ciutkan" data-menu-ciut="ciutkan"
                        aria-controls="menu-samping" aria-expanded="true" aria-label="Ciutkan menu" title="Ciutkan menu">
                    <i class="ph-bold ph-caret-double-left" aria-hidden="true"></i>
                </button>
            </div>
            <button type="button" class="s-samping__tombol s-samping__lebarkan" data-menu-ciut="lebarkan"
                    aria-controls="menu-samping" aria-expanded="false" aria-label="Lebarkan menu" title="Lebarkan menu">
                <i class="ph-bold ph-caret-double-right" aria-hidden="true"></i>
            </button>

            <nav class="s-samping__nav" aria-label="Menu utama">
                <x-menu :grup="$grup" />
            </nav>

            @if ($ujiCoba)
                <div class="s-promo">
                    <span class="s-promo__kepala">
                        <span class="s-promo__logo"><img src="{{ asset('aset/logo-warungkita.svg') }}" alt="" width="28" height="28"></span>
                        <span class="s-promo__judul">Masa uji coba</span>
                    </span>
                    <span class="s-promo__teks">Semua fitur terbuka sampai uji coba selesai.</span>
                    <x-button varian="secondary" :href="route('pengaturan').'#paket'" penuh class="s-promo__tombol">Lihat paket</x-button>
                </div>
            @endif
        </aside>

        <div class="s-app__kanan">
            <header class="s-topbar">
                <x-button varian="icon" ikon="list" gaya-ikon="bold" class="d-lg-none"
                          data-bs-toggle="offcanvas" data-bs-target="#laci-menu" aria-controls="laci-menu" aria-label="Buka menu" />

                <a href="{{ $pengguna->halamanAwal() }}" class="s-logo s-topbar__logo d-md-none" aria-label="WarungKita, halaman awal">
                    <img src="{{ asset('aset/logo-warungkita.svg') }}" alt="" class="s-logo__gambar" width="32" height="32">
                    <span class="s-logo__teks" aria-hidden="true">WarungKita</span>
                </a>

                {{-- Pencarian (cari.js). Tablet dan laptop: kotak di header. HP: panel selebar layar dari tombol kaca pembesar. --}}
                @unless ($pemasok)
                <div id="panel-cari" class="offcanvas-md offcanvas-top s-cari-panel" tabindex="-1" aria-label="Pencarian"
                     data-bs-backdrop="false" data-s-cari-url="{{ route('cari') }}">
                    <div class="s-cari-panel__kepala">
                        <label class="s-cari">
                            <i class="ph-bold ph-magnifying-glass" aria-hidden="true"></i>
                            <input id="cari-global" type="search" class="s-cari__isian" placeholder="{{ $teksCari }}" aria-label="{{ $teksCari }}"
                                   maxlength="100" autocomplete="off" autocapitalize="none" spellcheck="false" enterkeyhint="search">
                            <kbd class="s-cari__pintas d-none d-lg-inline" aria-hidden="true">Ctrl K</kbd>
                        </label>
                        <x-button varian="icon" ikon="x" gaya-ikon="bold" class="d-md-none"
                                  data-bs-dismiss="offcanvas" data-bs-target="#panel-cari" aria-label="Tutup pencarian" />
                    </div>
                    <div class="s-cari-hasil" data-s-cari-hasil hidden></div>
                    <p class="visually-hidden" role="status" data-s-cari-status></p>
                </div>
                @endunless

                <span class="s-topbar__jarak d-none d-md-block"></span>

                @unless ($pemasok)
                    <x-button varian="icon" ikon="question" gaya-ikon="regular" class="s-btn--bulat d-none d-md-inline-flex"
                              :href="route('catatan.index')" aria-label="Bantuan: catatan toko" title="Bantuan" />

                    <x-button varian="icon" ikon="magnifying-glass" gaya-ikon="regular" class="s-btn--bulat d-md-none"
                              data-bs-toggle="offcanvas" data-bs-target="#panel-cari" aria-controls="panel-cari" aria-label="Cari" />
                @endunless

                {{--
                    Lonceng (layar/pemberitahuan.md): angka = pemberitahuan tersimpan yang belum dibaca; titik bila hanya ada
                    hitungan (kiriman menunggu, pesanan baru, perlu dipesan). Membuka satu pemberitahuan = form POST yang
                    menandainya sudah dibaca lalu membuka tujuannya.
                --}}
                <div class="dropdown">
                    @php
                        $ariaLonceng = collect([
                            $belumDibaca > 0 ? $belumDibaca.' pemberitahuan belum dibaca' : null,
                            ...collect($pemberitahuan)->pluck('teks'),
                        ])->filter()->implode(', ');
                    @endphp
                    <button type="button" class="s-btn s-btn--icon s-btn--bulat s-lonceng" data-bs-toggle="dropdown" aria-expanded="false"
                            aria-label="Pemberitahuan: {{ $ariaLonceng ?: ($tersimpan->isEmpty() ? 'belum ada' : 'tidak ada yang baru') }}" title="Pemberitahuan">
                        <i class="ph ph-bell" aria-hidden="true"></i>
                        @if ($belumDibaca > 0)
                            <span class="s-lonceng__angka" aria-hidden="true" data-s-lonceng-angka>{{ $belumDibaca > 99 ? '99+' : $belumDibaca }}</span>
                        @elseif ($pemberitahuan)
                            <span class="s-lonceng__titik" aria-hidden="true"></span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end s-tarik s-tarik--lonceng">
                        <p class="s-tarik__kepala">Pemberitahuan</p>
                        @foreach ($pemberitahuan as $p)
                            <a class="dropdown-item s-tarik__item" href="{{ $p['url'] }}">
                                <i class="ph-duotone ph-{{ $p['ikon'] }}" aria-hidden="true"></i>{{ $p['teks'] }}
                            </a>
                        @endforeach
                        @if ($pemberitahuan && $tersimpan->isNotEmpty())
                            <hr class="s-tarik__garis">
                        @endif
                        @foreach ($tersimpan as $t)
                            <form method="POST" action="{{ route('pemberitahuan.buka', $t->id) }}">
                                @csrf
                                <button type="submit" @class(['dropdown-item', 's-tarik__kabar', 'is-baru' => ! $t->sudahDibaca()]) data-s-memuat-diam>
                                    <i class="ph-duotone ph-{{ $t->ikon() }}" aria-hidden="true"></i>
                                    <span class="s-tarik__kabar-teks">
                                        <b>{{ $t->judul }}</b>
                                        <span>{{ $t->isi }}</span>
                                        <small>{{ $t->teksWaktu() }}@unless ($t->sudahDibaca()), belum dibaca @endunless</small>
                                    </span>
                                </button>
                            </form>
                        @endforeach
                        @if (! $pemberitahuan && $tersimpan->isEmpty())
                            <p class="s-tarik__kosong">Belum ada pemberitahuan.</p>
                        @endif
                        <div class="s-tarik__kaki">
                            <a href="{{ route('pemberitahuan') }}" class="s-tarik__tautan">Lihat semua</a>
                            @if ($belumDibaca > 0)
                                <form method="POST" action="{{ route('pemberitahuan.baca-semua') }}">
                                    @csrf
                                    <button type="submit" class="s-tarik__tautan">Tandai semua sudah dibaca</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="dropdown">
                    <button type="button" class="s-akun" data-bs-toggle="dropdown" aria-expanded="false"
                            aria-label="Akun: {{ $pengguna->nama }}, {{ $peran }}. Buka menu akun">
                        <span class="s-avatar" aria-hidden="true">{{ $inisial }}</span>
                        <span class="s-akun__nama d-none d-lg-flex" aria-hidden="true">
                            <strong>{{ $pengguna->nama }}</strong>
                            <span>{{ $peran }}</span>
                        </span>
                        <i class="ph-bold ph-caret-down s-akun__panah d-none d-lg-inline" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end s-tarik">
                        <div class="s-tarik__akun">
                            <strong>{{ $pengguna->nama }}</strong>
                            <span>{{ $peran }}</span>
                        </div>
                        <form method="POST" action="{{ route('keluar') }}">
                            @csrf
                            <button type="submit" class="dropdown-item s-tarik__item">
                                <i class="ph-duotone ph-sign-out" aria-hidden="true"></i>Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main id="isi-utama" class="s-panel" tabindex="-1">
                <div class="s-panel__isi">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    {{-- Laci menu (HP dan tablet). Perilaku dari Bootstrap Offcanvas: aria-modal, fokus terkunci, Esc, klik di luar. --}}
    <div class="offcanvas offcanvas-start s-laci" id="laci-menu" tabindex="-1" aria-label="Menu">
        <div class="s-laci__kepala">
            <img src="{{ asset('aset/logo-warungkita.svg') }}" alt="" class="s-logo__gambar" width="40" height="40">
            <span class="s-logo__teks" aria-hidden="true">WarungKita</span>
            <x-button varian="icon" ikon="x" gaya-ikon="bold" data-bs-dismiss="offcanvas" aria-label="Tutup menu" />
        </div>
        <nav class="s-laci__nav" aria-label="Menu utama">
            <x-menu :grup="$grup" laci />
        </nav>
        <div class="s-laci__dasar">
            <span class="s-laci__akun">
                <span class="s-avatar s-avatar--kecil" aria-hidden="true">{{ $inisial }}</span>
                <span class="s-laci__nama">
                    <strong>{{ $pengguna->nama }}</strong>
                    <span>{{ $peran }}</span>
                </span>
            </span>
            <form method="POST" action="{{ route('keluar') }}">
                @csrf
                <x-button type="submit" varian="secondary" class="s-laci__keluar">Keluar</x-button>
            </form>
        </div>
    </div>

    {{--
        Lembar "Sesi berakhir" (layar/keamanan.md): dibuka kerangka.js setelah SESSION_LIFETIME tanpa aktivitas.
        Tidak dipasang bila "Tetap masuk di perangkat ini" dipakai, karena remember token memperpanjang sesi.
    --}}
    @unless (request()->cookies->has(auth()->guard('web')->getRecallerName()))
        <x-sesi-berakhir :detik="config('session.lifetime') * 60" />
    @endunless
</x-layouts.dasar>
