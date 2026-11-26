@php
    $palet = [
        'Warna utama' => [
            ['Hijau', '#2F6B45', 'Tombol utama, menu aktif, tautan'],
            ['Hijau tua', '#23472F', 'Tombol gelap, teks logo'],
            ['Kuning', '#F2B63F', 'Penanda jumlah, stepper'],
            ['Kuning muda', '#FBE3A6', 'Avatar'],
            ['Krem', '#FCF5E9', 'Latar gambar barang'],
            ['Daun', '#CFE0D0', 'Batang grafik hari lain'],
        ],
        'Permukaan dan teks' => [
            ['Latar halaman', '#F3F5F1', 'Panel isi, header tabel'],
            ['Kartu', '#FFFFFF', 'Kartu, sidebar, top bar'],
            ['Teks', '#18241C', 'Judul dan teks utama'],
            ['Teks sekunder', '#5C6760', 'Subjudul, label'],
            ['Teks tengah', '#3E4A43', 'Ikon menu tidak aktif'],
        ],
        'Garis dan tepi' => [
            ['Garis halus', '#E6E9E4', 'Garis dalam kartu'],
            ['Garis sangat halus', '#EEF0EC', 'Pemisah baris'],
            ['Tepi netral', '#DDE2DC', 'Tepi tombol putih'],
            ['Tepi input', '#8C968F', 'Tepi input dan select'],
        ],
        'Status' => [
            ['Aman, latar', '#E7F0E8', 'Teks #23472F'],
            ['Menipis, latar', '#FDF1DC', 'Teks #8A5300'],
            ['Habis, latar', '#FBEAE8', 'Teks #B3261E'],
            ['Bilah habis', '#B3261E', 'Bilah kondisi stok'],
        ],
    ];

    $skala = [
        ['teks-judul-halaman', 'Sisa stok', 'Judul halaman', '28px (HP 24px) / 700'],
        ['teks-angka-besar', 'Rp2.450.000', 'Angka statistik besar', '30px / 800'],
        ['teks-angka-rekap', 'Rp1.986.000', 'Angka rekap', '28px / 800'],
        ['teks-total', 'Rp46.000', 'Total di panel pesanan', '26px / 800'],
        ['teks-logo', 'SMITH', 'Teks logo', '18px / 800, spasi 0.06em'],
        ['teks-judul-kartu', 'Stok menipis', 'Judul kartu', '17px / 700'],
        ['teks-label', 'Dijual per', 'Label', '15px / 600'],
        ['teks-isi', 'Dihitung otomatis dari penjualan, barang masuk, dan penyesuaian.', 'Isi', '15px / 400'],
        ['teks-kecil fw-semibold', 'Batas pesan 5 karton', 'Teks kecil, tabel', '14px / 500 sampai 700'],
        ['teks-keterangan', 'Sel Rab Kam Jum Sab Min', 'Keterangan, sumbu grafik', '13px'],
    ];

    $ikonMenu = [
        ['squares-four', 'Beranda'],
        ['receipt', 'Catat jual'],
        ['package', 'Sisa stok'],
        ['tray-arrow-down', 'Barang masuk'],
        ['chat-circle-text', 'Pesan ke pemasok'],
        ['chart-bar', 'Rekap harian'],
        ['tag', 'Data barang'],
        ['arrow-counter-clockwise', 'Retur dan penyesuaian'],
        ['truck', 'Pemasok'],
        ['gear-six', 'Pengaturan'],
    ];

    $ikonLain = ['download-simple', 'paper-plane-tilt', 'info', 'shopping-bag', 'money', 'scales', 'calendar-blank', 'storefront', 'warning'];
    $ikonBold = ['caret-down', 'caret-left', 'caret-double-left', 'caret-double-right', 'list', 'plus', 'x', 'check'];
    $ikonRegular = ['bell', 'question', 'magnifying-glass', 'barcode'];
@endphp

<x-layouts.dasar judul="Halaman uji tampilan">
    <main class="ui-uji">
        <header class="ui-uji__kepala">
            <h1>Halaman uji tampilan</h1>
            <p class="teks-sekunder mt-1 mb-0">Token dan komponen dasar SMITH. Halaman ini hanya ada di lingkungan lokal.</p>
        </header>

        <section class="ui-uji__kartu" aria-labelledby="judul-palet">
            <h2 id="judul-palet">Palet</h2>
            @foreach ($palet as $grup => $warna)
                <h3 class="ui-uji__subjudul">{{ $grup }}</h3>
                <div class="ui-uji__palet">
                    @foreach ($warna as [$nama, $hex, $guna])
                        <div class="ui-uji__contoh-warna">
                            <span class="ui-uji__petak" style="background: {{ $hex }}"></span>
                            <span class="ui-uji__nama-warna">
                                <strong>{{ $nama }}</strong>
                                <code>{{ $hex }}</code>
                                <span class="teks-sekunder">{{ $guna }}</span>
                            </span>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </section>

        <section class="ui-uji__kartu" aria-labelledby="judul-huruf">
            <h2 id="judul-huruf">Skala huruf</h2>
            <p class="teks-sekunder teks-kecil mt-1 mb-2">Plus Jakarta Sans, dipasang lokal. Angka memakai tabular-nums. Angka dan teks di bawah hanya contoh.</p>
            @foreach ($skala as [$kelas, $contoh, $peran, $ukuran])
                <div class="ui-uji__skala">
                    <span class="{{ $kelas }}">{{ $contoh }}</span>
                    <span class="teks-kecil teks-sekunder"><strong class="text-body">{{ $peran }}</strong><br>{{ $ukuran }}</span>
                </div>
            @endforeach
        </section>

        <section class="ui-uji__kartu" aria-labelledby="judul-badge">
            <h2 id="judul-badge">Badge</h2>
            <h3 class="ui-uji__subjudul">Status</h3>
            <div class="ui-uji__baris">
                <x-badge varian="ok">Aman</x-badge>
                <x-badge varian="warn">Menipis</x-badge>
                <x-badge varian="bad">Habis</x-badge>
                <x-badge varian="netral">Dibatalkan</x-badge>
                <x-badge varian="ok">Tersimpan</x-badge>
                <x-badge varian="ok">Aktif</x-badge>
            </div>
            <h3 class="ui-uji__subjudul">Tanpa titik</h3>
            <div class="ui-uji__baris">
                <x-badge varian="ok" :titik="false">+6%</x-badge>
                <x-badge varian="warn" :titik="false">-4%</x-badge>
                <x-badge varian="bad" :titik="false">1 habis</x-badge>
                <x-badge varian="netral" :titik="false">2 nota</x-badge>
            </div>
            <h3 class="ui-uji__subjudul">Lencana angka di menu</h3>
            <div class="ui-uji__baris">
                <span class="s-lencana" aria-label="3 perlu dipesan">3</span>
                <span class="s-lencana" aria-label="12 perlu dipesan">12</span>
            </div>
        </section>

        <section class="ui-uji__kartu" aria-labelledby="judul-tombol">
            <h2 id="judul-tombol">Tombol</h2>
            <h3 class="ui-uji__subjudul">Varian</h3>
            <div class="ui-uji__baris">
                <x-button varian="primary">Simpan penjualan</x-button>
                <x-button varian="primary" ikon="plus" gaya-ikon="bold">Tambah barang</x-button>
                <x-button varian="dark" ikon="download-simple">Unduh rekap</x-button>
                <x-button varian="dark" ikon="chat-circle-text">Buat pesan ke pemasok</x-button>
                <x-button varian="secondary" ikon="plus" gaya-ikon="bold">Tambah baris</x-button>
                <x-button varian="secondary">Impor dari Excel</x-button>
                <x-button varian="text">Riwayat</x-button>
                <x-button varian="text">Lihat semua</x-button>
            </div>
            <h3 class="ui-uji__subjudul">Tombol ikon</h3>
            <div class="ui-uji__baris">
                <x-button varian="icon" ikon="bell" gaya-ikon="regular" aria-label="Notifikasi" />
                <x-button varian="icon" ikon="question" gaya-ikon="regular" aria-label="Bantuan" />
                <x-button varian="icon" ikon="caret-double-left" gaya-ikon="bold" aria-label="Ciutkan menu" />
                <x-button varian="icon" ikon="list" gaya-ikon="bold" aria-label="Buka menu" />
                <x-button varian="icon" ikon="calendar-blank" aria-label="Pilih tanggal" />
            </div>
            <h3 class="ui-uji__subjudul">Nonaktif</h3>
            <div class="ui-uji__baris">
                <x-button varian="primary" disabled>Simpan penjualan</x-button>
                <x-button varian="dark" ikon="download-simple" disabled>Unduh rekap</x-button>
                <x-button varian="secondary" disabled>Impor dari Excel</x-button>
                <x-button varian="text" disabled>Riwayat</x-button>
            </div>
            <h3 class="ui-uji__subjudul">Besar dan penuh lebar (bilah simpan di HP)</h3>
            <div style="max-width: 360px">
                <x-button varian="primary" besar penuh>Simpan penjualan</x-button>
            </div>
        </section>

        <section class="ui-uji__kartu" aria-labelledby="judul-ikon">
            <h2 id="judul-ikon">Ikon</h2>
            <h3 class="ui-uji__subjudul">Menu, duotone 24px</h3>
            <div class="ui-uji__ikon-grid">
                @foreach ($ikonMenu as [$ikon, $label])
                    <span class="ui-uji__ikon"><i class="ph-duotone ph-{{ $ikon }} ikon-24" aria-hidden="true"></i>{{ $label }}</span>
                @endforeach
            </div>
            <h3 class="ui-uji__subjudul">Ubin ikon di kepala kartu, duotone hijau</h3>
            <div class="ui-uji__baris">
                @foreach ($ikonLain as $ikon)
                    <span class="ui-uji__ubin" title="{{ $ikon }}"><i class="ph-duotone ph-{{ $ikon }}" aria-hidden="true"></i><span class="visually-hidden">{{ $ikon }}</span></span>
                @endforeach
            </div>
            <h3 class="ui-uji__subjudul">Bold 20px: panah, plus, silang, menu</h3>
            <div class="ui-uji__ikon-grid">
                @foreach ($ikonBold as $ikon)
                    <span class="ui-uji__ikon"><i class="ph-bold ph-{{ $ikon }} ikon-20" aria-hidden="true"></i>{{ $ikon }}</span>
                @endforeach
            </div>
            <h3 class="ui-uji__subjudul">Regular 20px: alat top bar dan kolom cari</h3>
            <div class="ui-uji__ikon-grid">
                @foreach ($ikonRegular as $ikon)
                    <span class="ui-uji__ikon"><i class="ph ph-{{ $ikon }} ikon-20" aria-hidden="true"></i>{{ $ikon }}</span>
                @endforeach
            </div>
        </section>
    </main>
</x-layouts.dasar>
