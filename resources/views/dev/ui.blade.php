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
        ['teks-logo', 'WarungKita', 'Teks logo', '18px / 800, spasi 0.06em'],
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
        ['chart-bar', 'Rekap'],
        ['tag', 'Data barang'],
        ['arrow-counter-clockwise', 'Retur dan penyesuaian'],
        ['truck', 'Pemasok'],
        ['gear-six', 'Pengaturan'],
    ];

    $ikonLain = ['download-simple', 'paper-plane-tilt', 'info', 'shopping-bag', 'money', 'scales', 'calendar-blank', 'storefront', 'warning'];
    $ikonBold = ['caret-down', 'caret-left', 'caret-double-left', 'caret-double-right', 'list', 'plus', 'x', 'check'];
    $ikonRegular = ['bell', 'question', 'magnifying-glass', 'barcode'];

    // Data contoh dari docs/desain/data-contoh.md. Bukan data lapangan.
    $satuanBeli = ['karton', 'dus', 'bal', 'karung', 'sak', 'papan', 'renteng', 'pak', 'lusin', 'kodi', 'slop', 'ikat'];
    $satuanJual = ['botol', 'bungkus', 'sachet', 'butir', 'pcs', 'kg', 'gram', 'liter', 'papan', 'renteng', 'pak'];
    $kategori = ['Sembako', 'Makanan', 'Minuman', 'Bumbu dan saus', 'Kemasan', 'Sabun dan kebersihan'];
    $pemasok = ['Agen Sembako Maju', 'Distributor Minuman'];
    $barangPilih = [1 => 'Beras', 2 => 'Minyak goreng', 3 => 'Gula pasir', 4 => 'Mi instan', 5 => 'Air mineral'];

    $stok = [
        ['air', 'Air mineral', 'Minuman', '0 dus', '0 botol', '3 dus', 'bad', 'Habis'],
        ['minyak', 'Minyak goreng', 'Sembako', '3 karton', '36 botol', '5 karton', 'warn', 'Menipis'],
        ['beras', 'Beras', 'Sembako', '1 karung', '25 kg', '2 karung', 'warn', 'Menipis'],
        ['gula', 'Gula pasir', 'Sembako', '4 bal', '80 bungkus', '2 bal', 'ok', 'Aman'],
        ['mi', 'Mi instan', 'Makanan', '6 dus', '240 bungkus', '3 dus', 'ok', 'Aman'],
    ];
    $kolomStok = [
        'Barang',
        ['label' => 'Sisa', 'kanan' => true],
        ['label' => 'Setara', 'kanan' => true],
        ['label' => 'Batas pesan', 'kanan' => true],
        'Status',
        ['label' => 'Aksi', 'tersembunyi' => true],
    ];
@endphp

<x-layouts.dasar judul="Halaman uji tampilan">
    <main class="ui-uji">
        <header class="ui-uji__kepala">
            <h1>Halaman uji tampilan</h1>
            <p class="teks-sekunder mt-1 mb-0">Token dan komponen dasar WarungKita. Halaman ini hanya ada di lingkungan lokal. Nama barang, angka, dan pemasok di sini adalah data contoh.</p>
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

        <section class="ui-uji__kartu" aria-labelledby="judul-stat">
            <h2 id="judul-stat">Kartu statistik</h2>
            <p class="teks-sekunder teks-kecil mt-1 mb-0">Laptop dan tablet: tiga kartu. HP: satu kartu, baris dipisah garis. Angka contoh.</p>
            <div class="ui-uji__latar">
                <div class="s-stat-grup">
                    <x-stat ikon="money" label="Penjualan hari ini" nilai="Rp2.350.000" badge="+6%" varian-badge="ok" catatan="dari kemarin" />
                    <x-stat ikon="tray-arrow-down" label="Barang masuk" nilai="Rp1.150.000" badge="2 nota" catatan="dari 2 pemasok" :catatan-di-hp="false" />
                    <x-stat ikon="package" label="Perlu dipesan" nilai="3 barang" badge="1 habis" varian-badge="bad" catatan="air mineral" :catatan-di-hp="false" />
                </div>
            </div>
        </section>

        <section class="ui-uji__kartu" aria-labelledby="judul-isian">
            <h2 id="judul-isian">Isian dan kotak informasi</h2>
            <h3 class="ui-uji__subjudul">Kolom teks, angka, pilih, dan teks panjang</h3>
            <div class="ui-uji__kisi">
                <x-field label="Nama barang" name="uji_nama" value="Air mineral 600 ml" />
                <x-field label="Kode barcode" name="uji_barcode" opsional placeholder="Ketik atau scan" />
                <x-field label="Isi satu dus" name="uji_isi" angka inputmode="numeric" value="24" />
                <x-field label="Harga jual per botol" name="uji_harga" angka inputmode="numeric" value="Rp4.000" keterangan="Harga untuk pembeli." />
                <x-field label="Rentang grafik" name="uji_rentang" tipe="select" :pilihan="['7' => '7 hari', '30' => '30 hari']" value="7" />
                <x-field label="Nama pengguna" name="uji_pengguna" value="kasir1" disabled keterangan="Nama pengguna tidak bisa diubah." />
            </div>
            <div class="ui-uji__kisi mt-3">
                <x-field label="Keterangan" name="uji_keterangan" tipe="textarea" placeholder="Contoh: botol bocor" />
                <x-field label="Nomor WhatsApp" name="uji_wa" value="0812" inputmode="tel"
                    galat="Nomor WhatsApp terlalu pendek. Tulis 10 sampai 13 angka, diawali 08." />
            </div>
            <h3 class="ui-uji__subjudul">Kotak informasi</h3>
            <div class="d-flex flex-column gap-3">
                <x-note>1 dus berisi 24 botol. Barang masuk dicatat per dus, penjualan per botol, dan stok tampil dalam keduanya.</x-note>
                <x-note tebal>Stok minyak goreng berubah dari 36 botol menjadi 35 botol.</x-note>
            </div>
        </section>

        <section class="ui-uji__kartu" aria-labelledby="judul-combobox">
            <h2 id="judul-combobox">Combobox yang bisa tumbuh</h2>
            <p class="teks-sekunder teks-kecil mt-1 mb-0">Ketik untuk menyaring. Bila belum ada, pilih baris "Tambah". Panah atas dan bawah memindah sorotan, Enter memilih, Esc menutup.</p>
            <form id="form-uji-combobox" onsubmit="return false">
                <h3 class="ui-uji__subjudul">Satuan</h3>
                <div class="ui-uji__kisi ui-uji__kisi--satuan">
                    <x-combobox id="cb-dibeli-per" label="Dibeli per" name="satuan_beli" :opsi="$satuanBeli" value="dus" tambah="satuan"
                        judul-grup="Satuan yang sering dipakai" keterangan="Satuan saat barang datang dari pemasok." />
                    <x-field label="Isi satu dus" name="isi_per_satuan_beli" angka inputmode="numeric" value="24" />
                    <x-combobox id="cb-dijual-per" label="Dijual per" name="satuan_jual" :opsi="$satuanJual" value="botol" tambah="satuan"
                        judul-grup="Satuan yang sering dipakai" keterangan="Satuan saat barang dijual ke pembeli." />
                </div>
                <h3 class="ui-uji__subjudul">Kategori, pemasok, dan barang</h3>
                <div class="ui-uji__kisi">
                    <x-combobox id="cb-kategori" label="Kategori" name="kategori" :opsi="$kategori" value="Minuman" tambah="kategori" judul-grup="Kategori" />
                    <x-combobox id="cb-pemasok" label="Pemasok" name="pemasok" :opsi="$pemasok" value="Distributor Minuman" tambah="pemasok" judul-grup="Pemasok" />
                    <x-combobox id="cb-barang" label="Barang" name="barang_id" :opsi="$barangPilih" value="2" placeholder="Cari barang"
                        keterangan="Versi tanpa tambah, untuk Retur dan penyesuaian." />
                </div>
            </form>
        </section>

        <section class="ui-uji__kartu" aria-labelledby="judul-segmen">
            <h2 id="judul-segmen">Tab segmen dan chip</h2>
            <h3 class="ui-uji__subjudul">Saring di Sisa stok</h3>
            <x-segmented label="Saring barang" name="uji_saring" :pilihan="['semua' => 'Semua 5', 'pesan' => 'Perlu dipesan 3']" nilai="semua" />
            <h3 class="ui-uji__subjudul">Jenis penyesuaian (di HP tersusun vertikal)</h3>
            <x-segmented label="Jenis penyesuaian" name="uji_jenis" tumpuk-hp
                :pilihan="['retur' => 'Retur ke pemasok', 'rusak' => 'Rusak atau kedaluwarsa', 'hitung' => 'Hitung ulang']" nilai="retur" />
            <h3 class="ui-uji__subjudul">Sebagai tautan (halaman masuk)</h3>
            <x-segmented label="Masuk atau daftar" :pilihan="['masuk' => 'Masuk', 'daftar' => 'Daftar toko baru']"
                :tautan="['masuk' => '#judul-segmen', 'daftar' => '#judul-segmen']" nilai="masuk" />
            <h3 class="ui-uji__subjudul">Chip kategori (di HP digulir mendatar)</h3>
            <div class="s-chip-baris" role="group" aria-label="Kategori barang" data-s-chip-tunggal>
                <x-chip value="semua" aktif>Semua</x-chip>
                @foreach (['Sembako', 'Makanan', 'Minuman', 'Bumbu dan saus', 'Kemasan'] as $k)
                    <x-chip :value="Str::slug($k)">{{ $k }}</x-chip>
                @endforeach
            </div>
        </section>

        <section class="ui-uji__kartu" aria-labelledby="judul-tabel">
            <h2 id="judul-tabel">Tabel</h2>
            <p class="teks-sekunder teks-kecil mt-1 mb-0">Laptop dan tablet: tabel. HP: daftar baris. Data contoh.</p>
            <x-tabel class="mt-3" judul="Sisa stok semua barang" :kolom="$kolomStok">
                @foreach ($stok as [$gambar, $nama, $kat, $sisa, $setara, $batas, $varian, $status])
                    <tr>
                        <td>
                            <span class="s-barang">
                                <span class="s-ubin-barang s-ubin-barang--kecil"><img src="{{ asset('aset/barang-'.$gambar.'.svg') }}" alt="" width="28" height="28"></span>
                                <span class="s-barang__teks"><span class="s-barang__nama">{{ $nama }}</span><span class="s-barang__detail">{{ $kat }}</span></span>
                            </span>
                        </td>
                        <td class="s-tabel__angka s-tabel__tebal">{{ $sisa }}</td>
                        <td class="s-tabel__angka s-tabel__redup">{{ $setara }}</td>
                        <td class="s-tabel__angka">{{ $batas }}</td>
                        <td><x-badge :varian="$varian">{{ $status }}</x-badge></td>
                        <td class="s-tabel__aksi"><x-button varian="text" href="#judul-tabel" aria-label="Riwayat {{ Str::lower($nama) }}">Riwayat</x-button></td>
                    </tr>
                @endforeach
                <x-slot:hp>
                    @foreach ($stok as [$gambar, $nama, $kat, $sisa, $setara, $batas, $varian, $status])
                        <x-tabel.baris-hp :gambar="asset('aset/barang-'.$gambar.'.svg')" :nama="$nama" :detail="$setara.', batas '.$batas"
                            :nilai="$sisa" href="#judul-tabel">
                            <x-badge :varian="$varian">{{ $status }}</x-badge>
                        </x-tabel.baris-hp>
                    @endforeach
                </x-slot:hp>
            </x-tabel>
        </section>

        <section class="ui-uji__kartu" aria-labelledby="judul-stepper">
            <h2 id="judul-stepper">Penghitung jumlah</h2>
            <h3 class="ui-uji__subjudul">Panel pesanan</h3>
            <div class="ui-uji__baris">
                <x-stepper nama="beras" :nilai="2" name="uji_jumlah_beras" />
                <x-stepper nama="minyak goreng" :nilai="1" />
                <x-stepper nama="air mineral" :nilai="0" />
            </div>
            <h3 class="ui-uji__subjudul">Pesan ke pemasok, dengan satuan</h3>
            <div class="ui-uji__baris">
                <x-stepper nama="beras" :nilai="3" satuan="karung" :min="1" />
                <x-stepper nama="minyak goreng" :nilai="5" satuan="karton" :min="1" :max="10" />
            </div>
        </section>

        <section class="ui-uji__kartu" aria-labelledby="judul-dialog">
            <h2 id="judul-dialog">Dialog</h2>
            <p class="teks-sekunder teks-kecil mt-1 mb-3">Esc menutup. Fokus terkunci di dalam dialog dan kembali ke tombol pembuka setelah ditutup.</p>
            <x-button varian="secondary" data-bs-toggle="modal" data-bs-target="#dialog-uji">Buka dialog penjualan disimpan</x-button>
            <x-modal id="dialog-uji" judul="Penjualan disimpan" centang>
                Rp46.000, 3 barang. Stok sudah dikurangi.
                <x-slot:aksi>
                    <x-button varian="primary" penuh data-bs-dismiss="modal">Catat penjualan baru</x-button>
                    <x-button varian="text" data-bs-dismiss="modal">Batalkan penjualan ini</x-button>
                </x-slot:aksi>
            </x-modal>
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
                    <span class="s-ubin" title="{{ $ikon }}"><i class="ph-duotone ph-{{ $ikon }}" aria-hidden="true"></i><span class="visually-hidden">{{ $ikon }}</span></span>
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
