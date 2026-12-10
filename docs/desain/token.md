# Token desain WarungKita

Sumber: logo kelompok (hijau, kuning, krem) dan desain di `screenshot/`. Semua nilai di bawah dipakai persis. Jangan menambah warna baru tanpa alasan.

## Warna

| Nama | Hex | Dipakai untuk |
|---|---|---|
| Hijau | `#2F6B45` | Tombol utama, menu aktif (teks/ikon), tautan teks ("Riwayat", "Ubah"), batang grafik hari ini |
| Hijau tua | `#23472F` | Tombol gelap (Unduh rekap, Buat pesan ke pemasok), kartu "Masa uji coba", teks logo |
| Kuning | `#F2B63F` | Penanda jumlah di kartu barang, langkah aktif stepper, tombol di kartu paket utama |
| Kuning muda (avatar) | `#FBE3A6` | Lingkaran avatar berinisial di top bar dan laci (teks hijau tua) |
| Krem | `#FCF5E9` | Latar gambar barang, latar panel kiri halaman masuk |
| Daun | `#CFE0D0` | Batang grafik hari lain |
| Hijau pucat | `#F6FAF6` | Latar kartu barang terpilih dan baris Tambah di combobox |
| Latar halaman | `#F3F5F1` | Panel isi, latar input pencarian, header tabel |
| Kartu | `#FFFFFF` | Kartu, sidebar, top bar |
| Teks | `#18241C` | Judul dan teks utama |
| Teks sekunder | `#5C6760` | Subjudul, label, keterangan |
| Teks tengah | `#3E4A43` | Tombol "Keluar", ikon menu tidak aktif |
| Garis halus | `#E6E9E4` | Garis di dalam kartu, tepi tombol ikon |
| Garis sangat halus | `#EEF0EC` | Pemisah baris di kartu HP, latar abu muda |
| Tepi netral | `#DDE2DC` | Tepi tombol putih, tepi kartu paket |
| Tepi input | `#8C968F` | Tepi input dan select (kontras cukup untuk dibaca) |

Badge status (latar / teks):

| Status | Latar | Teks |
|---|---|---|
| Aman, Tersimpan, Aktif | `#E7F0E8` | `#23472F` |
| Menipis, peringatan | `#FDF1DC` | `#8A5300` |
| Habis, bahaya | `#FBEAE8` | `#B3261E` |
| Netral (Dibatalkan, "2 nota") | `#F3F5F1` atau `#EEF0EC` | `#3E4A43` |

Bilah kondisi stok: Aman `#2F6B45`, Menipis `#F2B63F`, Habis `#B3261E`. Titik kecil di badge pakai `currentColor`.

## Font

Plus Jakarta Sans, dipasang lokal. Bobot: 400 (isi), 500 (menu), 600 (label), 700 (judul kartu, tombol), 800 (angka besar, logo).

| Peran | Ukuran / bobot | Catatan |
|---|---|---|
| Judul halaman (h1) | 28px (HP 24px) / 700 | letter-spacing -0.02em, line-height 1.25 |
| Angka statistik besar | 30px (Beranda/Sisa stok), 28px (Rekap) / 800 | letter-spacing -0.02em, tabular-nums |
| Total di panel pesanan | 26px / 800 | |
| Judul kartu (h2) | 17px / 700 | |
| Isi dan label | 15px / 400–600 | |
| Teks kecil, tabel, badge | 14px / 500–700 | |
| Keterangan | 12–13px | label sumbu grafik |
| Teks logo "WarungKita" | 18px / 800 | letter-spacing 0.06em, warna hijau tua |

Teks sekunder dan tersier tetap minimal 14px untuk konten yang harus dibaca.

## Radius

Panel isi 24px (hanya tablet dan laptop; di HP panel penuh tanpa radius) • kartu 20px • dialog 24px • tombol, input, select 12px (tombol besar 14px) • tombol ikon 12px, tombol ikon kecil 10px • ubin ikon 12px • badge dan chip 999px • kartu barang 16px.

## Jarak dan ukuran

- Padding isi halaman: laptop `28px 32px 40px`, tablet `24px 24px 36px`, HP `20px 16px 28px`.
- Jarak antar kartu: 20px (laptop, tablet), 12px (HP). Padding kartu: 20px, kartu besar 24px.
- Top bar: tinggi 76px (laptop, tablet), 64px (HP). Panel isi punya margin kanan dan bawah 16px di tablet dan laptop.
- Sidebar: 264px (laptop, terbuka), 88px (rel ikon: laptop diciutkan, dan tablet), laci 292px di HP dan tablet saat dibuka.
- Tinggi input dan tombol: 46–48px. Target sentuh minimal 44px.
- Panel pesanan di Catat jual: lebar 344px (laptop), 320px (tablet), penuh lebar di HP dengan bilah simpan menempel di bawah.
- Kartu barang di Catat jual: lebar minimum 150px (laptop, tablet), 140px (HP), grid otomatis.

## Bayangan

Hampir tanpa bayangan. Kartu dibedakan dari latar lewat warna, bukan bayangan.
- Tombol +/- jumlah: `0 1px 2px rgba(24,36,28,.12)`
- Tooltip grafik: `0 6px 20px rgba(24,36,28,.14)`
- Dropdown combobox: `0 12px 32px rgba(24,36,28,.2)`
- Dialog: `0 20px 48px rgba(24,36,28,.25)` di atas lapisan gelap `rgba(24,36,28,.45)`

## Ikon

Phosphor Icons. Ikon menu, ubin kartu, dan tombol aksi memakai gaya **duotone** 20–24px. Panah, chevron, plus, silang, dan tombol menu memakai gaya **bold** 16–20px. Ikon alat di top bar (`bell`, `question`) dan `barcode` di kolom cari memakai gaya **regular**. Warna ikon mengikuti `currentColor`.

Ikon menu (duotone): Beranda `squares-four`, Catat jual `receipt`, Sisa stok `package`, Barang masuk `tray-arrow-down`, Pesan ke pemasok `chat-circle-text`, Rekap `chart-bar`, Data barang `tag`, Retur dan penyesuaian `arrow-counter-clockwise`, Pemasok `truck`, Pengaturan `gear-six`.

Ikon lain yang dipakai: `download-simple` (Unduh rekap), `paper-plane-tilt` (Kirim lewat WhatsApp), `info` (kotak penjelasan), `shopping-bag`, `money` (kartu Penjualan), `scales` (kartu Selisih uang), `calendar-blank` (tombol tanggal), `magnifying-glass`, `caret-down`, `caret-left`, `caret-double-left`, `caret-double-right`, `list`, `plus`, `x`, `check`, `storefront`, `warning`. Nama persisnya bisa dicari di `sumber-canvas/*.src.html` (cari `__ICD_` untuk duotone dan `<!--IC:` untuk gaya lain).

## Gambar

- Ikon barang: `aset/barang-*.svg`, 40x40, di dalam ubin krem berradius 12px (48px di kartu barang, 36px di baris tabel).
- Ilustrasi: `aset/ilustrasi-*.svg`. Hanya benda dan toko, tanpa manusia.
- Logo: `aset/logo-warungkita.svg` (toko dengan kanopi kuning dan hijau). Berkas ini **sementara**: isinya sama dengan logo lama SMITH (gambar ulang dalam SVG), dipakai sampai logo asli WarungKita (PNG) dipasang. `aset/logo-smith.svg` disimpan sebagai arsip.

## Gerak

- Centang setelah penyimpanan: `aset/animasi-centang-simpan.svg` (SMIL), muncul di dialog "Penjualan disimpan".
- Laci menu: geser dari kiri, lapisan gelap memudar. Esc menutup.
- Dropdown combobox: muncul tanpa gerak berlebih.
- Semua gerak dimatikan saat `prefers-reduced-motion: reduce`.
