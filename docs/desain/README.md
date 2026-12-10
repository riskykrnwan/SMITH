# Paket desain WarungKita

Acuan desain untuk membangun WarungKita di Laravel. Dibuat dari desain responsif satu web (HP, tablet, laptop) dengan dua peran, pemilik dan pekerja. Peran ketiga, pemasok, ditambahkan 2 Desember 2026 tanpa desain visual (`layar/pemasok-masuk.md`).

Mulai dari `../../CLAUDE.md` di root repositori, lalu `urutan-kerja.md`.

## Isi folder

| Berkas / folder | Isi |
|---|---|
| `token.md` | Warna, font, radius, jarak, bayangan, ikon, gerak |
| `komponen.md` | Komponen berulang dan perilakunya (termasuk combobox yang bisa tumbuh) |
| `data-contoh.md` | Data contoh untuk seeder dan untuk mencocokkan tampilan |
| `database.md` | Skema 15 tabel, alur transaksi stok, peta layar ke tabel, keputusan terbuka |
| `database/` | `erd.png`, `erd.svg`, dan `smith.dbml` (tempel ke dbdiagram.io) |
| `layar/*.md` | Spesifikasi tiap layar |
| `screenshot/*.png` | Acuan visual. Nama berkas: `<Layar><Ukuran>.png`, ukuran HP 390x844, Tablet 1024x768, Laptop 1280x800 |
| `aset/*.svg` | Logo, ilustrasi, ikon barang, animasi centang |
| `sumber-canvas/*.src.html` | Sumber desain asli untuk membaca nilai persis (lihat `BACA-DULU.md` di sana) |
| `urutan-kerja.md` | Tahap pembangunan dan contoh prompt |
| `keamanan.md` | Kontrol keamanan, risiko, kebijakan (tugas MIS 8) |
| `tugas-mis.md` | Pemetaan tugas MIS 8–12, alur data antar modul, skenario keputusan |
| `screenshot/baru/` | Acuan layar tambahan. Digambar setelah desain awal dengan token yang sama; papan bertanda "Penuh" atau setinggi isi |
| `sumber-canvas/baru/` | Generator HTML untuk papan baru (Python + Playwright). Untuk membaca nilai persis layar baru |

## Peta layar

| Layar | Peran | Spesifikasi | Screenshot |
|---|---|---|---|
| Kerangka (sidebar, laci, top bar) | semua | `layar/00-kerangka.md` | `App`, `MenuLaptopCiut`, `MenuTabletBuka`, `MenuHPBuka`, `MenuPekerjaHPBuka` |
| Beranda | pemilik | `layar/beranda.md` | `BerandaHP`, `BerandaTablet`, `BerandaLaptop` |
| Catat jual | pemilik, pekerja | `layar/jual.md` | `JualHP`, `JualTablet`, `JualLaptop`, `JualPekerjaHP`, `JualBerhasilHP`, `JualBerhasilLaptop` |
| Sisa stok | pemilik, pekerja | `layar/stok.md` | `StokHP`, `StokTablet`, `StokLaptop`, `StokPekerjaHP` |
| Riwayat satu barang | pemilik, pekerja | `layar/riwayat.md` | `RiwayatHP`, `RiwayatTablet`, `RiwayatLaptop` |
| Barang masuk | pemilik | `layar/barang-masuk.md` | `BarangMasukHP`, `BarangMasukTablet`, `BarangMasukLaptop`, `PemasokBaruHP` |
| Pesan ke pemasok | pemilik | `layar/pesan-pemasok.md` | `PesanHP`, `PesanTablet`, `PesanLaptop` |
| Rekap (harian, mingguan, bulanan, tahunan) | pemilik | `layar/rekap.md` | `RekapHP`, `RekapTablet`, `RekapLaptop` (desain awal: harian saja) |
| Data barang, Tambah barang | pemilik | `layar/data-barang.md` | `BarangHP`, `BarangTablet`, `BarangLaptop`, `TambahBarangHP`, `TambahBarangTablet`, `TambahBarangLaptop`, `TambahSatuanLaptop` |
| Retur dan penyesuaian | pemilik | `layar/retur-penyesuaian.md` | `ReturHP`, `ReturTablet`, `ReturLaptop` |
| Pemasok | pemilik | `layar/pemasok.md` | `PemasokHP`, `PemasokTablet`, `PemasokLaptop` |
| Pengaturan | pemilik | `layar/pengaturan.md` | `PengaturanHP`, `PengaturanTablet`, `PengaturanLaptop` |
| Halaman depan | tamu | `layar/landing.md` | `Landing-1..3`, `LandingHP-1..5` |
| Masuk dan daftar | tamu | `layar/masuk-daftar.md` | `Auth`, `AuthHP`, `DaftarHP` |
| Panduan awal | pemilik baru | `layar/panduan-awal.md` | `Onboarding`, `OnboardingHP`, `OnboardingSelesai` |
| **Beranda dasbor** (tambahan) | pemilik | `layar/beranda.md` bagian Perluasan | `baru/BerandaDasborLaptop`, `baru/BerandaDasborTablet`, `baru/BerandaDasborHP` |
| **Pesanan online** | pemilik, pekerja | `layar/pesanan-online.md` | `baru/PesananLaptop`, `baru/PesananTablet`, `baru/PesananHP`, `baru/PesananDetailHP` |
| **Halaman toko pelanggan** | tamu | `layar/toko-online.md` | `baru/TokoOnlineHP`, `baru/TokoOnlineLaptop`, `baru/TokoPesanHP`, `baru/TokoStatusHP` |
| **Catatan toko** | pemilik, pekerja (baca) | `layar/catatan-toko.md` | `baru/CatatanLaptop`, `baru/CatatanTablet`, `baru/CatatanHP`, `baru/CatatanPekerjaHP`, `baru/CatatanBacaHP`, `baru/CatatanTulisLaptop` |
| **Keamanan** (masuk terkunci, 403, sesi berakhir) | semua | `layar/keamanan.md` | `baru/MasukTerkunciHP`, `baru/AksesDitolakLaptop`, `baru/SesiBerakhirHP` |
| **Pengaturan pesanan online** | pemilik | `layar/pengaturan.md` bagian Tambahan | `baru/PengaturanOnlineLaptop` |
| **Menu dengan item baru** | semua | `layar/00-kerangka.md` | `baru/MenuBaruHPBuka`, `baru/MenuBaruPekerjaHPBuka` |
| **Pemasok yang masuk** (Sisa stok, Riwayat kiriman, Profil pemasok) dan akun masuk pemasok | pemasok; akun dibuat pemilik | `layar/pemasok-masuk.md` | Tidak ada (dibangun dengan token dan komponen yang ada) |
| **Kirim barang** (kiriman dari pemasok) | pemasok | `layar/kirim-barang.md` | Tidak ada (pola Barang masuk) |
| **Kiriman masuk** (terima atau tolak kiriman) | pemilik, pekerja (tanpa harga) | `layar/kiriman-masuk.md` | Tidak ada (pola Pesanan online dan Riwayat) |
| **Pemberitahuan** (lonceng, daftar, stok menipis otomatis, Kabari otomatis di Pemasok) | semua | `layar/pemberitahuan.md` | Tidak ada |

## Hal yang perlu diketahui

- **Data contoh.** Nama toko, barang, harga, dan angka di desain adalah data contoh, bukan data lapangan. Jangan menyajikannya sebagai data nyata.
- **Saran dan desain.** Di spesifikasi, bagian berjudul atau berawalan "saran" adalah usulan implementasi yang tidak digambar di desain. Selebihnya mengikuti desain. Bila ragu, screenshot menang.
- **Logo.** `aset/logo-warungkita.svg` untuk sementara sama dengan logo lama SMITH (gambar ulang dalam SVG), sampai logo asli WarungKita (PNG) dipasang. `aset/logo-smith.svg` disimpan sebagai arsip.
- **Hal yang belum digambar di desain:** keadaan hover dan fokus tombol, dialog "Impor dari Excel", form tambah/ubah pemasok, form tambah akun pekerja, keadaan galat, keadaan kosong selain panel pesanan. Bangun dengan token dan komponen yang ada.
- **Cacat yang diketahui di desain:** tabel Akun pekerja di `PengaturanHP.png` terpotong; truk pemasok di hero `LandingHP` terpotong; nota contoh di Barang masuk menaruh air mineral di bawah pemasok yang salah; sapaan "Selamat pagi" di Beranda tetap, tidak mengikuti jam.
