# Kerangka aplikasi (semua layar setelah masuk)

Screenshot: `App.png` (master laptop), `MenuLaptopCiut.png`, `MenuTabletBuka.png`, `MenuHPBuka.png`, `MenuPekerjaHPBuka.png`, dan setiap layar di tiga ukuran.

## Tiga tata letak

| | Laptop ≥ 1180px | Tablet 700–1179px | HP < 700px |
|---|---|---|---|
| Menu | Sidebar 264px dengan label. Tombol `caret-double-left` menciutkannya jadi rel 88px (tombol berubah `caret-double-right`) | Rel ikon 88px permanen. Tombol `list` di top bar membuka laci 292px di atas rel | Tanpa sidebar. Tombol `list` membuka laci 292px dari kiri |
| Top bar | 76px: cari, bantuan, lonceng, menu avatar | 76px: tombol menu, cari, bantuan, lonceng, avatar | 64px: tombol menu, logo + WarungKita (di bawah 360px hanya gambar logo), tombol cari, lonceng, avatar |
| Panel isi | Latar `#F3F5F1`, radius 24px, margin kanan dan bawah 16px, padding `28px 32px 40px` | Sama, padding `24px 24px 36px` | Penuh lebar, tanpa radius, padding `20px 16px 28px`, h1 24px |
| Aksi halaman | Tombol di kanan judul | Tombol di kanan judul | Tidak ada di kepala halaman. Aksi dipindah ke dalam isi atau bilah bawah |

Logo di sidebar: `aset/logo-warungkita.svg` 36px + teks "WarungKita" 18px/800, spasi huruf 0,06em.

## Isi menu

Grup **Harian**: Beranda, Catat jual, **Pesanan online** (lencana jumlah pesanan Baru, `shopping-bag`), Sisa stok (lencana 3), **Kiriman masuk** (lencana jumlah kiriman Dikirim, `truck-trailer`, 2 Desember 2026, `kiriman-masuk.md`), Barang masuk, Pesan ke pemasok, Rekap (dulu "Rekap harian"; sejak 2 Desember 2026 berisi tab Harian, Mingguan, Bulanan, Tahunan, `rekap.md`).
Grup **Kelola toko**: Data barang, **Catatan toko** (`book-open-text`), Retur dan penyesuaian, Pemasok, Pengaturan.

Pekerja: Catat jual, Pesanan online (dengan lencana), Sisa stok, Kiriman masuk (dengan lencana), Catatan toko (tanpa judul grup, tanpa lencana stok, tanpa kartu "Masa uji coba"). Halaman Riwayat dapat dibuka dari Sisa stok.

Pemasok (peran baru, 2 Desember 2026, `pemasok-masuk.md`): Sisa stok, Kirim barang (`kirim-barang.md`), Riwayat kiriman, Profil pemasok, tanpa judul grup dan tanpa lencana. Lonceng berisi pemberitahuan tersimpan miliknya. Top bar tanpa kotak cari, tombol cari HP, dan tombol bantuan.

Menu baru (Pesanan online, Catatan toko) ditambahkan untuk tugas MIS 10 dan 11; acuan: `screenshot/baru/MenuBaruHPBuka.png`, `MenuBaruPekerjaHPBuka.png`, dan sidebar di papan laptop baru. Dengan 12 item, sidebar laptop setinggi 800px tidak muat bersama kartu "Masa uji coba": daftar menu boleh digulir (overflow-y auto) dan kartu tetap di dasar.

**Kartu "Masa uji coba" disembunyikan (tahap 10)** sampai fitur langganan dibuat. Kartu hanya tampil bila `config('warungkita.tampil_paket')` bernilai true (env `WARUNGKITA_TAMPIL_PAKET`, bawaan `false`), dan tetap hanya untuk pemilik toko berpaket uji coba. Kolom `toko.paket` tetap ada dan tetap diisi; bagian Paket di Pengaturan tidak berubah.

Item aktif mengikuti halaman. Riwayat menandai "Sisa stok" aktif, Tambah barang menandai "Data barang" aktif. Laptop: item aktif punya garis hijau 4px (radius kanan 4px) di tepi kiri sidebar.

## Top bar

- Cari: petunjuk keyboard "Ctrl K" (laptop). Teks kotak mengikuti peran; lihat "Pencarian" di bawah.
- Bantuan (`question`), lonceng (`bell`; angka kuning = pemberitahuan tersimpan yang belum dibaca, titik kuning bila hanya ada hitungan; isi dan perilaku di `pemberitahuan.md`), avatar + nama ("Pemilik toko") + peran ("Pemilik") + panah. Menu avatar berisi "Keluar".
- HP: "Keluar" ada di dasar laci, di samping avatar dan nama.

## Pencarian

DIPUTUSKAN (pengguna, 1 Desember 2026), kecuali butir bertanda saran.

| Kelompok | Dicari di | Pemilik | Pekerja | Dibuka ke |
|---|---|---|---|---|
| Barang | nama, barcode | ya | ya, tanpa harga | Riwayat barang |
| Nota barang masuk | nomor nota, nama pemasok | ya | tidak | Halaman nota (`barang-masuk.md`) |
| Pemasok | nama, nomor HP | ya | tidak | Ubah pemasok |
| Pesanan online | nama pelanggan, kode | ya | ya | Detail pesanan |

- **Server:** `GET /cari?q=` (`CariController`, `CariService`). Query nota dan pemasok tidak dijalankan untuk pekerja. Yang dikirim hanya judul, keterangan, dan alamat. Semua query memakai `TokoScope`.
- **Batas:** paling banyak 5 hasil per kelompok, mulai dari 2 huruf, dengan jeda 300 ms setelah berhenti mengetik (angka jeda saran). `%` dan `_` dibaca sebagai huruf biasa. Nomor HP boleh ditulis dengan spasi, tanda hubung, atau awalan +62.
- **Teks kotak:** pemilik "Cari barang, nota, pemasok, pesanan", pekerja "Cari barang atau pesanan".
- **Tablet dan laptop:** hasil tampil di bawah kotak. Panah atas dan bawah berpindah hasil. Enter membuka hasil pertama, atau langsung mencari bila hasilnya belum tampil. Esc atau klik di luar menutup hasil.
- **HP:** tombol `magnifying-glass` di header membuka panel selebar layar berisi kotak cari, tombol tutup, dan hasil (`offcanvas-md` Bootstrap, kotak yang sama dengan laptop). Tombol ini tidak ada di screenshot acuan.

## Laci (HP dan tablet)

Lebar 292px, dari kiri, lapisan gelap di belakang. Kepala: logo + tombol silang. Isi: dua grup menu. Dasar: garis tipis, avatar, nama + peran, tombol "Keluar" (putih bertepi). Menutup lewat tombol silang, klik di luar, Esc, atau memilih item menu. `aria-modal`, fokus terkunci di dalam laci dan kembali ke tombol menu saat ditutup.

## Kepala halaman

Tombol kembali (layar anak), h1, subjudul. Judul dan subjudul tiap halaman ada di spesifikasi layar masing-masing. Beranda dan Rekap memiliki tombol tanggal ("Senin, 7 Des 2026", ikon `calendar-blank`) dan tombol gelap "Unduh rekap" (laptop dan tablet saja).

## Rute yang disarankan

Saran, bukan bagian desain. Pemilik mendarat di Beranda, pekerja di Catat jual.

| Layar | Rute | Peran |
|---|---|---|
| Beranda | `/beranda` | pemilik |
| Catat jual | `/jual` | pemilik, pekerja |
| Sisa stok | `/stok` | pemilik, pekerja |
| Riwayat satu barang | `/stok/{barang}` | pemilik, pekerja |
| Barang masuk | `/barang-masuk` | pemilik |
| Nota barang masuk (baca saja) | `/barang-masuk/{nota}` | pemilik |
| Pencarian (JSON) | `/cari` | pemilik, pekerja (hasil dibatasi) |
| Pesan ke pemasok | `/pesan-pemasok` | pemilik |
| Rekap (harian, mingguan, bulanan, tahunan) | `/rekap?periode=...&tanggal=...`, cetak `/rekap/cetak` | pemilik |
| Data barang | `/barang` | pemilik |
| Tambah / ubah barang | `/barang/tambah`, `/barang/{id}/ubah` | pemilik |
| Retur dan penyesuaian | `/penyesuaian` | pemilik |
| Pemasok | `/pemasok` | pemilik |
| Akun masuk pemasok | `/pemasok/{pemasok}/akun` | pemilik |
| Sisa stok, Riwayat kiriman, Profil pemasok | `/pemasok-saya/stok`, `/pemasok-saya/kiriman`, `/pemasok-saya/kiriman/{nota}`, `/pemasok-saya/profil` | pemasok |
| Pengaturan | `/pengaturan` | pemilik |
| Pesanan online | `/pesanan`, `/pesanan/{pesanan}` | pemilik, pekerja |
| Catatan toko | `/catatan`, `/catatan/{id}` | pemilik, pekerja (baca) |
| Tulis / ubah catatan | `/catatan/tulis`, `/catatan/{id}/ubah` | pemilik |
| Halaman toko pelanggan | `/toko/{slug}`, `/toko/{slug}/pesan`, `/toko/{slug}/pesanan/{kode}` | tamu (pelanggan) |
| Halaman depan | `/` | tamu |
| Masuk, daftar | `/masuk`, `/daftar` | tamu |
| Panduan awal | `/mulai` | pemilik baru |
