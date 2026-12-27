{{--
    Halaman depan untuk tamu (docs/desain/layar/landing.md; screenshot Landing-1..3.png, LandingHP-1..5.png;
    sumber-canvas/Landing.src.html). Tanpa kerangka aplikasi. Semua angka dan nama toko adalah data contoh tampilan.
    Teks paket dipakai apa adanya dari desain; tidak ada angka harga atau batas paket (database.md Keputusan 10).
--}}
@php
    $barang = fn (string $nama) => asset('aset/barang-'.$nama.'.svg');

    $hari = [
        ['07.00', 'Toko buka', 'Pekerja masuk ke WarungKita dari HP masing-masing.', 'storefront', false],
        ['10.00', 'Pembeli ramai', 'Setiap penjualan dicatat dengan beberapa ketukan.', 'receipt', false],
        ['13.20', 'Minyak menipis', 'Minyak goreng masuk daftar barang yang perlu dipesan.', 'warning', true],
        ['15.00', 'Pesan ke pemasok', 'Pemilik mengirim pesanan lewat WhatsApp dari daftar itu.', 'chat-circle-text', false],
        ['21.00', 'Toko tutup', 'Rekap hari itu sudah tersedia untuk pemilik.', 'chart-bar', false],
    ];

    $peran = [
        // Keputusan 11: pekerja membuka Catat jual, Pesanan online, Sisa stok, dan Catatan toko (baca saja).
        ['Catat jual', true], ['Pesanan online', true], ['Sisa stok', true], ['Catatan toko', true], ['Beranda', false], ['Barang masuk', false], ['Pesan ke pemasok', false],
        ['Rekap harian', false], ['Data barang dan harga', false], ['Akun pekerja dan paket', false],
    ];

    $paket = [
        ['Gratis', 'Untuk mencoba di toko kecil.', ['Satu akun pemilik', 'Catat jual dan sisa stok', 'Jumlah barang dibatasi'], 'Daftar toko', false],
        ['Toko', 'Untuk toko dengan pekerja.', ['Semua fitur', 'Beberapa akun pekerja', 'Beranda, rekap harian, dan riwayat stok'], 'Daftar toko', true],
        ['Pendampingan', 'Untuk toko yang ingin langsung jalan.', ['Semua fitur paket Toko', 'Data barang kami isikan', 'Pekerja dilatih di toko'], 'Tanya lewat WhatsApp', false],
    ];

    $tanya = [
        ['Apakah WarungKita bisa dipakai di HP?', 'Bisa. WarungKita dibuka lewat browser dan tampilannya menyesuaikan HP, tablet, maupun laptop. Tidak perlu memasang aplikasi dari Play Store.'],
        ['Bagaimana kalau barang dibeli per karton tapi dijual per botol?', 'Atur isi satu karton di data barang. Setelah itu barang masuk dicatat per karton, penjualan per botol, dan sisa stok dihitung otomatis.'],
        ['Siapa yang membuat akun pekerja?', 'Pemilik, dari halaman Pengaturan. Pekerja hanya melihat Catat jual, Pesanan online, Sisa stok, dan Catatan toko.'],
        ['Data barang saya banyak. Harus diketik satu per satu?', 'Impor dari Excel sedang dikembangkan; untuk sekarang barang ditambah lewat Data barang.'],
        ['Berapa harganya?', 'Selama masa uji coba tidak dipungut biaya. Harga setiap paket diumumkan setelah uji coba selesai.'],
    ];
@endphp

<x-layouts.dasar class="s-badan-landing">
    <x-slot:kepala>
        <meta name="description" content="WarungKita membantu toko kebutuhan harian, kelontong, sembako, dan minimarket mencatat penjualan dan sisa stok dari HP.">
    </x-slot:kepala>

    <header class="s-landing-atas">
        <div class="s-landing__wadah s-landing-atas__isi">
            <a href="{{ route('awal') }}" class="s-landing-merek" aria-label="WarungKita, halaman depan">
                <img src="{{ asset('aset/logo-warungkita.svg') }}" alt="" width="40" height="40">
                <span>WarungKita</span>
            </a>
            <nav aria-label="Bagian halaman" class="s-landing-atas__nav">
                <a href="#fitur">Fitur</a>
                <a href="#cara-kerja">Cara kerja</a>
                <a href="#paket">Paket</a>
                <a href="#tanya">Pertanyaan</a>
            </nav>
            <span class="s-landing-atas__aksi">
                <x-button varian="text" :href="route('masuk')" class="s-landing-atas__masuk">Masuk</x-button>
                <x-button :href="route('daftar')">Daftar toko</x-button>
            </span>
        </div>
    </header>

    <main id="isi-utama">
        {{-- Hero --}}
        <section class="s-landing-hero" aria-labelledby="judul-hero">
            <div class="s-landing__wadah s-landing-hero__teks">
                <h1 id="judul-hero" class="s-landing-hero__judul">Catat jualan, stok toko terhitung sendiri</h1>
                <p class="s-landing-hero__lead">WarungKita membantu toko kebutuhan harian, kelontong, sembako, dan minimarket. Pekerja mencatat penjualan dari HP, pemilik melihat sisa stok dan rekap dari mana saja.</p>
                <div class="s-landing-hero__aksi">
                    <x-button besar :href="route('daftar')">Daftar toko gratis</x-button>
                    <x-button besar varian="secondary" href="#cara-kerja">Lihat cara kerja</x-button>
                </div>
                <p class="s-landing-hero__catatan">Gratis selama masa uji coba. Bisa dibuka di HP, tablet, dan laptop.</p>
            </div>
            {{-- SVG ditanam langsung supaya animasinya (SMIL, sekali putar) bisa dihentikan bila gerak dikurangi (landing.js). --}}
            <div class="s-landing-hero__ilustrasi">
                <div class="s-landing-hero__pasar" data-s-landing-pasar>{{ new Illuminate\Support\HtmlString(file_get_contents(public_path('aset/ilustrasi-pasar.svg'))) }}</div>
            </div>
        </section>

        {{-- Dari lapak ke layar pemilik --}}
        <section class="s-landing-pratinjau" aria-labelledby="judul-pratinjau">
            <div class="s-landing__wadah">
                <div class="s-landing__kepala s-landing__kepala--tengah">
                    <h2 id="judul-pratinjau" class="s-landing__h2">Dari lapak ke layar pemilik</h2>
                    <p class="s-landing__sub">Setiap penjualan dan barang masuk langsung tampil di beranda pemilik.</p>
                </div>

                <div class="s-landing-layar" role="img" aria-label="Contoh beranda pemilik: penjualan hari ini, grafik tujuh hari, dan stok menipis">
                    <div class="s-landing-layar__dalam" aria-hidden="true">
                        <div class="s-landing-layar__samping">
                            <span class="s-landing-layar__merek"><img src="{{ asset('aset/logo-warungkita.svg') }}" alt="" width="28" height="28"><b>WarungKita</b></span>
                            <span class="s-landing-layar__menu s-landing-layar__menu--aktif">Beranda</span>
                            <span class="s-landing-layar__menu">Catat jual</span>
                            <span class="s-landing-layar__menu">Sisa stok<b class="s-landing-layar__lencana">3</b></span>
                            <span class="s-landing-layar__menu">Barang masuk</span>
                            <span class="s-landing-layar__menu">Pesan ke pemasok</span>
                            <span class="s-landing-layar__menu">Rekap</span>
                        </div>
                        <div class="s-landing-layar__isi">
                            <span class="s-landing-layar__sapa">Selamat pagi</span>
                            <div class="s-landing-layar__stat">
                                <div><span>Penjualan hari ini</span><b>Rp2.350.000</b><em class="s-landing-pil s-landing-pil--ok">62 transaksi</em></div>
                                <div><span>Barang masuk</span><b>Rp1.150.000</b><em class="s-landing-pil">2 nota</em></div>
                                <div><span>Perlu dipesan</span><b>3 barang</b><em class="s-landing-pil s-landing-pil--bad">1 habis</em></div>
                            </div>
                            <div class="s-landing-layar__bawah">
                                <div class="s-landing-layar__grafik">
                                    <span class="s-landing-layar__judul">Penjualan 7 hari terakhir</span>
                                    <div class="s-landing-batang">
                                        @foreach ([65, 70, 75, 59, 87, 79, 83] as $i => $tinggi)
                                            <span @class(['s-landing-batang__isi', 's-landing-batang__isi--hari-ini' => $i === 6]) style="height: {{ $tinggi }}%"></span>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="s-landing-layar__menipis">
                                    <span class="s-landing-layar__judul">Stok menipis</span>
                                    @foreach ([['air', 'Air mineral', 'Habis', true], ['minyak', 'Minyak goreng', '3 karton', false], ['beras', 'Beras', '1 karung', false]] as [$g, $nama, $sisa, $habis])
                                        <span class="s-landing-layar__barang">
                                            <img src="{{ $barang($g) }}" alt="" width="28" height="28" loading="lazy" decoding="async">
                                            <span>{{ $nama }}</span>
                                            <b @class(['s-landing-layar__habis' => $habis])>{{ $sisa }}</b>
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="s-landing__contoh">Angka di atas hanya contoh tampilan.</p>
            </div>
        </section>

        {{-- Yang dikerjakan WarungKita setiap hari --}}
        <section id="fitur" class="s-landing-fitur" aria-labelledby="judul-fitur">
            <div class="s-landing__wadah">
                <div class="s-landing__kepala">
                    <h2 id="judul-fitur" class="s-landing__h2">Yang dikerjakan WarungKita setiap hari</h2>
                    <p class="s-landing__sub">Empat pekerjaan yang biasanya dicatat di buku atau diingat-ingat, sekarang tersimpan di satu tempat.</p>
                </div>

                <div class="s-landing-blok">
                    <div class="s-landing-blok__teks">
                        <h3 class="s-landing-blok__judul">Penjualan tercatat dalam beberapa ketukan</h3>
                        <p>Barang tampil sebagai tombol bergambar. Pekerja mengetuk barang, mengatur jumlah, lalu menyimpan. Stok berkurang saat itu juga, tanpa menulis ulang di buku.</p>
                        <ul class="s-landing-centang">
                            <li><i class="ph-bold ph-check" aria-hidden="true"></i>Salah catat bisa dibatalkan langsung setelah menyimpan</li>
                            <li><i class="ph-bold ph-check" aria-hidden="true"></i>Setiap penjualan tercatat atas nama pekerja yang mencatat</li>
                        </ul>
                    </div>
                    <div class="s-landing-blok__visual s-landing-ubin" aria-hidden="true">
                        @foreach ([['beras', 'Beras', 'Rp14.000', 'kg', 2], ['minyak', 'Minyak goreng', 'Rp18.000', 'botol', 0], ['gula', 'Gula pasir', 'Rp17.000', 'bungkus', 0], ['mi', 'Mi instan', 'Rp3.500', 'bungkus', 0]] as [$g, $nama, $harga, $satuan, $jumlah])
                            <span @class(['s-landing-ubin__kartu', 's-landing-ubin__kartu--pilih' => $jumlah > 0])>
                                <span class="s-ubin-barang s-landing-ubin__gambar"><img src="{{ $barang($g) }}" alt="" width="32" height="32" loading="lazy" decoding="async"></span>
                                <span class="s-landing-ubin__teks"><b>{{ $nama }}</b><span><b>{{ $harga }}</b> / {{ $satuan }}</span></span>
                                @if ($jumlah)<span class="s-landing-ubin__jumlah">{{ $jumlah }}</span>@endif
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="s-landing-blok s-landing-blok--balik">
                    <div class="s-landing-blok__teks">
                        <h3 class="s-landing-blok__judul">Beli per karton, jual per botol</h3>
                        <p>Isi satu karton, satu karung, atau satu dus cukup diatur sekali. Barang masuk dicatat dalam satuan beli, penjualan dalam satuan jual, dan sisa stok tampil dalam keduanya.</p>
                        <p>Kalau sisa barang turun di bawah batas yang Anda tentukan, barang itu ditandai menipis.</p>
                    </div>
                    <div class="s-landing-blok__visual" aria-hidden="true">
                        <div class="s-landing-putih s-landing-stok">
                            @foreach ([['gula', 'Gula pasir', '4 bal, setara 80 bungkus', 'ok', 'Aman'], ['minyak', 'Minyak goreng', '3 karton, setara 36 botol', 'warn', 'Menipis'], ['air', 'Air mineral', '0 dus', 'bad', 'Habis']] as [$g, $nama, $detail, $varian, $status])
                                <span class="s-landing-stok__baris">
                                    <span class="s-ubin-barang"><img src="{{ $barang($g) }}" alt="" width="28" height="28" loading="lazy" decoding="async"></span>
                                    <span class="s-landing-stok__teks"><b>{{ $nama }}</b><span>{{ $detail }}</span></span>
                                    <x-badge :varian="$varian" :titik="false">{{ $status }}</x-badge>
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="s-landing-blok">
                    <div class="s-landing-blok__teks">
                        <h3 class="s-landing-blok__judul">Pesan ke pemasok tanpa mengetik ulang</h3>
                        <p>Barang yang menipis dikumpulkan per pemasok. Isi pesannya sudah tersusun, jumlahnya bisa diubah, lalu dikirim lewat WhatsApp seperti biasa.</p>
                    </div>
                    <div class="s-landing-blok__visual" aria-hidden="true">
                        <div class="s-landing-putih s-landing-pesan">
                            <span class="s-landing-pesan__kepala">
                                <span class="s-avatar">A</span>
                                <span class="s-landing-pesan__nama"><b>Agen Sembako Maju</b><span>2 barang perlu dipesan</span></span>
                            </span>
                            <span class="s-landing-pesan__gelembung">Halo Agen Sembako Maju, pesanan Toko Berkah Jaya:
- Beras 3 karung
- Minyak goreng 5 karton
Terima kasih.</span>
                            <span class="s-landing-pesan__tombol">Kirim lewat WhatsApp</span>
                        </div>
                    </div>
                </div>

                <div class="s-landing-blok s-landing-blok--balik s-landing-blok--akhir">
                    <div class="s-landing-blok__teks">
                        <h3 class="s-landing-blok__judul">Rekap harian saat toko tutup</h3>
                        <p>Total penjualan, barang yang masuk, dan selisih uang hari itu. Pemilik bisa membukanya dari rumah tanpa menunggu laporan dari pekerja.</p>
                    </div>
                    <div class="s-landing-blok__visual" aria-hidden="true">
                        <div class="s-landing-putih s-landing-rekap">
                            <span class="s-landing-rekap__tanggal">Senin, 7 Desember 2026</span>
                            <span class="s-landing-rekap__baris"><span>Penjualan, 62 transaksi</span><b>Rp2.350.000</b></span>
                            <span class="s-landing-rekap__baris"><span>Barang masuk, 2 nota</span><b>Rp1.150.000</b></span>
                            <span class="s-landing-rekap__baris s-landing-rekap__baris--selisih">
                                <span><b>Selisih uang</b><small>belum dikurangi sewa, listrik, gaji</small></span>
                                <strong>Rp1.200.000</strong>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Satu hari di toko pasar --}}
        <section id="cara-kerja" class="s-landing-hari" aria-labelledby="judul-hari">
            <div class="s-landing__wadah">
                <div class="s-landing__kepala">
                    <h2 id="judul-hari" class="s-landing__h2">Satu hari di toko pasar</h2>
                    <p class="s-landing__sub">Contoh alur di toko yang buka pukul 07.00 sampai 21.00.</p>
                </div>
                <ol class="s-landing-hari__daftar">
                    @foreach ($hari as [$jam, $judul, $teks, $ikon, $warn])
                        <li class="s-landing-hari__kartu">
                            <span class="s-landing-hari__atas">
                                <span class="s-landing-hari__jam">{{ $jam }}</span>
                                <span @class(['s-ubin', 's-landing-hari__ubin', 's-landing-hari__ubin--warn' => $warn]) aria-hidden="true"><i class="ph-duotone ph-{{ $ikon }}"></i></span>
                            </span>
                            <b>{{ $judul }}</b>
                            <span class="s-landing-hari__teks">{{ $teks }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Pemilik dan pekerja --}}
        <section class="s-landing-peran" aria-labelledby="judul-peran">
            <div class="s-landing__wadah s-landing-peran__isi">
                <div class="s-landing-peran__teks">
                    <h2 id="judul-peran" class="s-landing__h2">Pemilik dan pekerja melihat menu yang berbeda</h2>
                    <p class="s-landing__sub">Pekerja cukup membuka Catat jual, Pesanan online, Sisa stok, dan Catatan toko. Harga, data barang, dan rekap uang tetap di tangan pemilik.</p>
                    <span class="s-landing-peran__ilustrasi">
                        <img src="{{ asset('aset/ilustrasi-peran-dua-hp.svg') }}" alt="" width="200" height="165" loading="lazy" decoding="async">
                    </span>
                </div>
                <div class="s-landing-peran__tabel">
                    <table>
                        <caption class="visually-hidden">Menu yang terlihat oleh pekerja dan pemilik</caption>
                        <thead>
                            <tr><th scope="col">Menu</th><th scope="col">Pekerja</th><th scope="col">Pemilik</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($peran as [$menu, $pekerja])
                                <tr>
                                    <th scope="row">{{ $menu }}</th>
                                    <td>
                                        @if ($pekerja)
                                            <span class="s-landing-ya" role="img" aria-label="Ya"><i class="ph-bold ph-check" aria-hidden="true"></i></span>
                                        @else
                                            <span class="s-landing-tidak" role="img" aria-label="Tidak"></span>
                                        @endif
                                    </td>
                                    <td><span class="s-landing-ya" role="img" aria-label="Ya"><i class="ph-bold ph-check" aria-hidden="true"></i></span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- Paket --}}
        <section id="paket" class="s-landing-paket" aria-labelledby="judul-paket">
            <div class="s-landing__wadah">
                <div class="s-landing__kepala">
                    <h2 id="judul-paket" class="s-landing__h2">Paket</h2>
                    <p class="s-landing__sub">Selama masa uji coba semua fitur terbuka tanpa biaya. Harga setiap paket diumumkan setelah uji coba selesai.</p>
                </div>
                <div class="s-landing-paket__daftar">
                    @foreach ($paket as [$nama, $ket, $isi, $ajak, $utama])
                        <div @class(['s-landing-paket__kartu', 's-landing-paket__kartu--utama' => $utama])>
                            <div class="s-landing-paket__kepala">
                                <h3>{{ $nama }}</h3>
                                <span>{{ $ket }}</span>
                            </div>
                            <span class="s-landing-paket__harga">Harga menyusul</span>
                            <ul class="s-landing-centang s-landing-paket__isi">
                                @foreach ($isi as $baris)
                                    <li><i class="ph-bold ph-check" aria-hidden="true"></i>{{ $baris }}</li>
                                @endforeach
                            </ul>
                            @if ($ajak === 'Tanya lewat WhatsApp')
                                @if ($whatsappTim)
                                    {{-- Teks tombol: "WhatsApp 0812...", nomor tim dari config warungkita.whatsapp_tim dalam format lokal. --}}
                                    <a href="{{ $whatsappTim }}" target="_blank" rel="noopener noreferrer" class="s-landing-paket__tombol">WhatsApp {{ \App\Models\Pengguna::normalkanNoHp(config('warungkita.whatsapp_tim')) }}</a>
                                @else
                                    <span class="s-landing-paket__tombol s-landing-paket__tombol--mati">Kontak tim menyusul</span>
                                @endif
                            @else
                                <a href="{{ route('daftar') }}" class="s-landing-paket__tombol">{{ $ajak }}</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Pertanyaan --}}
        <section id="tanya" class="s-landing-tanya" aria-labelledby="judul-tanya">
            <div class="s-landing__wadah s-landing-tanya__isi">
                <h2 id="judul-tanya" class="s-landing__h2 s-landing-tanya__judul">Pertanyaan yang sering muncul</h2>
                <div class="s-landing-tanya__daftar">
                    @foreach ($tanya as [$t, $j])
                        <details class="s-landing-tanya__item">
                            <summary>{{ $t }}<i class="ph-bold ph-caret-down" aria-hidden="true"></i></summary>
                            <p>{{ $j }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Ajakan penutup --}}
        <section class="s-landing__wadah s-landing-ajak" aria-labelledby="judul-ajak">
            <div class="s-landing-ajak__kotak">
                <div class="s-landing-ajak__teks">
                    <h2 id="judul-ajak" class="s-landing-ajak__judul">Coba WarungKita di toko Anda selama masa uji coba</h2>
                    <p>Daftarkan toko, isi beberapa barang, lalu bagikan akses ke pekerja.</p>
                    <div class="s-landing-ajak__aksi">
                        <a href="{{ route('daftar') }}" class="s-landing-ajak__tombol s-landing-ajak__tombol--kuning">Daftar toko gratis</a>
                        <a href="{{ route('masuk') }}" class="s-landing-ajak__tombol">Masuk</a>
                    </div>
                </div>
                <span class="s-landing-ajak__ilustrasi"><img src="{{ asset('aset/ilustrasi-toko.svg') }}" alt="" width="348" height="249" loading="lazy" decoding="async"></span>
            </div>
        </section>
    </main>

    <footer class="s-landing-bawah">
        <div class="s-landing__wadah s-landing-bawah__isi">
            <span class="s-landing-merek s-landing-merek--kecil">
                <img src="{{ asset('aset/logo-warungkita.svg') }}" alt="" width="30" height="30">
                <span>WarungKita</span>
            </span>
            <nav aria-label="Tautan bawah" class="s-landing-bawah__nav">
                <a href="#fitur">Fitur</a>
                <a href="#paket">Paket</a>
                <a href="{{ route('masuk') }}">Masuk</a>
            </nav>
            <span>© 2026 WarungKita</span>
        </div>
    </footer>
</x-layouts.dasar>
