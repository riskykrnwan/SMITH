# WarungKita — aturan proyek untuk Claude Code

> **Catatan cabang:** cabang `warungkita` memakai nama **WarungKita** untuk mata kuliah Analisis Sistem Informasi. Cabang `main` masih bernama SMITH. Nama database `db_smith` (dan `smith_test` untuk tes), folder `docs/mbd/`, `docs/laporan/`, `docs/desain/sumber-canvas/`, dan `database/smith.dbml` sengaja tidak diubah.

WarungKita adalah aplikasi web pencatatan penjualan dan stok untuk toko kebutuhan harian, kelontong, sembako, dan minimarket. Pekerja mencatat penjualan dari HP, pemilik melihat sisa stok dan rekap dari mana saja. Satu web untuk HP, tablet, dan laptop. Tiga peran yang punya akun: pemilik, pekerja, dan pemasok. Pelanggan memesan tanpa akun.

Proyek ini dipakai untuk dua mata kuliah (MIS dan Kewirausahaan) dengan studi kasus yang sama. Implementasi memakai **Laravel + Blade + Bootstrap 5**.

## Sumber acuan desain

Semua acuan ada di `docs/desain/`. Baca sebelum membuat atau mengubah tampilan apa pun.

- `docs/desain/README.md` — peta: layar mana ada di screenshot mana dan spesifikasi mana
- `docs/desain/token.md` — warna, font, radius, jarak, bayangan, ikon
- `docs/desain/komponen.md` — komponen yang dipakai berulang dan cara memetakannya ke Blade + Bootstrap
- `docs/desain/data-contoh.md` — data contoh untuk seeder dan untuk mencocokkan tampilan
- `docs/desain/database.md` — **skema database (15 tabel)**, ERD, alur transaksi stok, peta layar ke tabel, dan keputusan terbuka. Juga `database/erd.png` dan `database/smith.dbml`.
- `docs/desain/layar/*.md` — spesifikasi tiap layar (isi, perilaku, perbedaan HP/tablet/laptop)
- `docs/desain/screenshot/*.png` — **acuan visual utama**. Hasil akhir harus mirip dengan gambar ini.
- `docs/desain/aset/*.svg` — logo, ilustrasi, ikon barang. Pakai file ini apa adanya, jangan digambar ulang.
- `docs/desain/sumber-canvas/*.src.html` — sumber desain asli. Gunakan hanya untuk membaca nilai persis (padding, ukuran, warna). Formatnya bukan Blade, jangan disalin mentah.
- `docs/desain/keamanan.md` — kontrol keamanan wajib, risiko, dan kebijakan (tugas MIS 8)
- `docs/desain/tugas-mis.md` — pemetaan tugas MIS 8–12 ke layar, tabel, dan alur data
- `docs/desain/screenshot/baru/` — acuan visual layar tambahan (Pesanan online, halaman toko pelanggan, Catatan toko, Beranda dasbor, keamanan, menu baru)
- `docs/desain/urutan-kerja.md` — urutan tahap dan contoh prompt

## Aturan desain (wajib)

- **Font:** Plus Jakarta Sans (400, 500, 600, 700, 800). Pasang lokal lewat `@fontsource/plus-jakarta-sans`, bukan CDN. Angka memakai `font-variant-numeric: tabular-nums`.
- **Warna:** hanya dari `docs/desain/token.md`. Hijau `#2F6B45` (utama), hijau tua `#23472F`, kuning `#F2B63F`, krem `#FCF5E9`, latar halaman `#F3F5F1`, kartu `#FFFFFF`, teks `#18241C`, teks sekunder `#5C6760`. Jangan memakai warna bawaan Bootstrap (biru `#0d6efd` dan kawan-kawannya) di mana pun.
- **Radius:** kartu 20px, panel isi 24px, tombol dan input 12px, badge 999px.
- **Ikon:** Phosphor Icons gaya **duotone** (`@phosphor-icons/web` atau inline SVG dari `@phosphor-icons/core`). Daftar ikon per tempat ada di `komponen.md`. Jangan campur dengan set ikon lain.
- **Bootstrap 5** dipakai lewat Sass: timpa variabel (`$primary`, `$font-family-sans-serif`, `$border-radius`, dan seterusnya) sesuai token. Tampilan bawaan Bootstrap tidak boleh terlihat. Komponen kustom (kartu, badge, tabel, combobox) ditulis sebagai komponen Blade dengan kelas sendiri.
- **Breakpoint:** HP < 700px, tablet 700–1179px, laptop ≥ 1180px. Satu markup, tiga tata letak. Jangan membuat halaman terpisah per perangkat.
- **Bahasa antarmuka:** Indonesia, kalimat biasa (huruf kapital hanya di awal kalimat), menyapa pengguna dengan "Anda". Tanpa label HURUF BESAR, tanpa titik tengah (·) sebagai pemisah, tanpa tanda panah di teks tombol.
- **Gambar:** hanya benda, toko, dan ilustrasi bertema toko. **Tidak ada gambar manusia.**
- **Animasi:** hanya yang menjawab aksi pengguna (centang setelah menyimpan penjualan, buka-tutup menu, dropdown). Hormati `prefers-reduced-motion`.
- **Aksesibilitas:** fokus keyboard terlihat, target sentuh minimal 44px, kontras sesuai token, `aria-label` pada tombol berisi ikon saja.

## Aturan frontend: gerak dan respon (wajib untuk layar baru)

Polanya sudah terpasang di kerangka global (`layouts/dasar.blade.php`, `x-app-shell`, `_gerak.scss`, `kerangka.js`, `komponen.js`). Layar baru tinggal memakainya, jangan membuat versi sendiri.

- **Perpindahan halaman:** crossfade global lewat View Transitions (opt-in `@view-transition` di `<head>` `dasar.blade.php`). Layar baru wajib memakai `x-app-shell` atau `x-layouts.dasar` supaya ikut. Jangan memberi `view-transition-name` baru di layar; nama `s-samping`, `s-topbar`, `s-menu-bawah`, `s-muat`, `s-laci`, dan `s-dialog` sudah dipakai kerangka.
- **Tombol kirim:** semua form otomatis mendapat keadaan memuat (nonaktif, ikon putar, mis. "Menyimpan…") dan anti kirim ganda dari `komponen.js`. Jangan menulis pencegah kirim ganda sendiri di skrip layar. Teks khusus lewat `data-teks-memuat="..."`. Form atau tautan yang menghasilkan unduhan diberi `download` (tautan) atau `data-s-unduh` (form).
- **Hover dan tekan:** elemen yang bisa diklik memakai komponen yang ada (`x-button`, `x-chip`, `x-product-tile`, `x-tabel.baris-hp`, item menu) atau mixin `@include s-tekan(...)` dari `_gerak.scss`. Transisi warna 120–150 ms, tekan sedikit mengecil.
- **Tanpa animasi masuk berulang:** tidak ada animasi muncul per kartu, per baris, atau saat halaman dimuat. Gerak hanya menjawab aksi pengguna dan mati saat `prefers-reduced-motion: reduce`.
- **Gambar:** selalu beri `width` dan `height`; gambar di daftar diberi `loading="lazy" decoding="async"`.

## Aturan data

- Data di desain dan di `data-contoh.md` adalah **data contoh** (Toko Berkah Jaya, Beras, Minyak goreng, dan seterusnya). Ini bukan data lapangan. Pakai untuk seeder dan untuk membandingkan tampilan, dan beri label "contoh" bila ditampilkan sebagai data demo.
- Jangan mengarang data lapangan atau angka yang seolah hasil pengamatan. Jangan menambah nama toko, lokasi, harga, atau barang nyata ke repositori kecuali pengguna menyediakannya.

## Aturan peran

- **Pemilik:** semua menu. Grup "Harian": Beranda, Catat jual, Pesanan online, Sisa stok, Kiriman masuk, Barang masuk, Pesan ke pemasok, Rekap. Grup "Kelola toko": Data barang, Catatan toko, Retur dan penyesuaian, Pemasok, Pengaturan.
- **Pekerja:** **Catat jual**, **Pesanan online** (lihat dan proses), **Sisa stok**, **Kiriman masuk** (terima atau tolak kiriman pemasok, tanpa melihat harga dan tanpa mengoreksi harga), dan **Catatan toko** (baca saja), ditambah halaman **Riwayat** satu barang yang dibuka dari Sisa stok. Harga beli, data barang, rekap uang, dan pengaturan tidak terlihat dan rutenya ditolak di sisi server (middleware/policy), bukan hanya disembunyikan di menu. Setelah masuk, pemilik mendarat di Beranda dan pekerja di Catat jual.
- **Pemasok:** akunnya dibuat pemilik dari halaman Pemasok (satu akun untuk satu pemasok di satu toko); pemilik bisa mengubah nama pengguna, kata sandi, dan status akunnya. Menunya hanya **Sisa stok** (barang yang pemasok langganannya adalah dia), **Kirim barang** (kiriman berisi barang miliknya saja ke tokonya sendiri; bisa diubah atau dibatalkan selama belum diterima atau ditolak), **Riwayat kiriman** (kirimannya dengan status, ditambah nota barang masuk dari dia yang dicatat pemilik), dan **Profil pemasok** (hanya nomor WhatsApp dan jadwal kirim; nama diubah pemilik). Tidak bisa menerima atau menolak kiriman. Tidak melihat harga jual, penjualan, riwayat barang, atau data pemasok lain. Akun nonaktif tidak bisa mengirim. Rute lain ditolak 403 di server, dan data difilter ke `pemasok_id` akunnya di server. Setelah masuk, pemasok mendarat di Sisa stok. Rinci di `docs/desain/layar/pemasok-masuk.md` dan `kirim-barang.md`.
- **Kiriman dan pemberitahuan:** kiriman pemasok diterima (penuh atau sebagian) atau ditolak (alasan wajib) oleh pemilik atau pekerja di Kiriman masuk; hanya pemilik yang mengoreksi harga. Terima membuat nota barang masuk dan menambah stok lewat `StokService` dalam satu transaksi, sekali saja. Pemberitahuan tersimpan (tabel `pemberitahuan`, ikut TokoScope) hanya milik penerimanya: stok menipis dan habis untuk pemilik dan pemasok langganan yang "Kabari otomatis"-nya menyala (diatur pemilik di halaman Pemasok, bawaan mati), kiriman baru untuk pemilik dan pekerja, hasil kiriman untuk pemasok. Rinci di `kiriman-masuk.md` dan `pemberitahuan.md`.
- **Pelanggan (tamu):** hanya halaman toko publik `/toko/{slug}` untuk memesan dan melihat status pesanannya (kode + nomor HP). Tidak punya akun.
- Setiap penjualan tercatat atas nama pekerja yang menyimpannya. Penjualan yang salah bisa dibatalkan setelah disimpan (status "Dibatalkan", stok dikembalikan).

## Aturan keamanan (wajib, rinci di `docs/desain/keamanan.md`)

- Kata sandi di-hash (cast `hashed`), sesi diperbarui saat masuk dan dihapus saat keluar, `SESSION_LIFETIME=120`.
- Otorisasi di server: middleware peran, Policy, dan global scope `toko_id`. Data toko lain menjawab 404.
- Setiap form memakai FormRequest. Data pengguna ditampilkan hanya dengan `{{ }}`, tidak pernah `{!! !!}`.
- Rate limit untuk masuk (5/menit) dan kirim pesanan online (5/10 menit per IP).

## Aturan logika stok

Dari desain:
- Barang punya **satuan beli** (karton, karung, dus, bal), **isi per satuan beli**, dan **satuan jual** (botol, kg, bungkus). Barang masuk dicatat dalam satuan beli, penjualan dalam satuan jual.
- Layar Sisa stok menampilkan "Sisa" dalam satuan beli dan "Setara" dalam satuan jual (contoh: 3 karton setara 36 botol).
- Sisa stok dihitung otomatis dari penjualan, barang masuk, dan penyesuaian. Halaman Riwayat per barang menampilkan kejadian-kejadian itu.
- Status: **Habis** (sisa 0), **Menipis** (sisa lebih dari 0 tetapi kurang dari batas pesan), **Aman** (sisa sama dengan atau di atas batas pesan). Batas pesan diisi per barang dalam satuan beli. Barang yang "perlu dipesan" adalah yang sisanya kurang dari batas pesan (termasuk yang habis).

Arsitektur stok (rinci di `docs/desain/database.md`):
- Stok disimpan dalam satuan jual di `barang.stok_jual` sebagai cache, dan setiap perubahan ditulis ke tabel `riwayat_stok` dalam transaksi database yang sama. Hanya satu kelas layanan (`StokService`) yang boleh mengubah stok.
- Skema, nama tabel, dan alur transaksi mengikuti `database.md`. Jangan menambah atau mengubah tabel tanpa memperbarui dokumen itu.
- Bagian "Keputusan" di `database.md`: yang bertanda DIPUTUSKAN sudah final (nama pengguna pekerja, tampilan sisa, jual saat stok kurang, pembatalan penjualan, pemasok langganan per barang). Sisanya (jumlah pecahan, harga beli, ubah nota lama, batas paket, dan lain-lain) belum diputuskan: tanyakan ke pengguna sebelum mengarangnya.
- Satuan, kategori, dan pemasok boleh bertambah. Kolom pilih yang bisa tumbuh memakai komponen combobox dengan opsi "+ Tambah ..." (lihat `komponen.md`).

## Cara bekerja

1. Kerjakan **satu layar per tugas**. Jangan menyentuh layar lain kecuali komponen bersama berubah.
2. Sebelum menulis kode layar, lihat screenshot HP, tablet, dan laptop-nya, lalu baca `layar/<nama>.md`.
3. Pakai komponen Blade yang sudah ada (`x-card`, `x-badge`, `x-button`, `x-tabel`, `x-combobox`, dan seterusnya). Jangan menulis ulang gaya yang sama di dua tempat.
4. Setelah selesai, **cek sendiri**: jalankan Playwright, ambil screenshot di lebar 390, 1024, dan 1280, bandingkan dengan acuan di `docs/desain/screenshot/`, sebutkan perbedaannya, lalu perbaiki sampai mirip. Jangan menyatakan selesai sebelum membandingkan.
5. Jangan mengubah token (warna, font, radius) untuk menyesuaikan satu layar. Bila token terasa salah, laporkan dulu.
6. Tulis uji fitur Laravel (feature test) untuk aturan peran, perhitungan stok, dan konsistensi `stok_jual` dengan `riwayat_stok`.
