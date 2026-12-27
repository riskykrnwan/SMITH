# Panduan awal (pemilik baru)

Screenshot: `Onboarding.png` (langkah 1, laptop), `OnboardingHP.png` (langkah 1, HP), `OnboardingSelesai.png` (langkah 4, laptop). Sumber: `sumber-canvas/Onboarding.src.html` (teks langkah 2 dan 3 ada di sana).
Muncul sekali setelah pemilik mendaftar toko. Empat langkah: **Toko**, **Barang**, **Pekerja**, **Selesai**.

## Kerangka

- Header putih setinggi 72px: logo + WarungKita di kiri, pil "Langkah N dari 4" di kanan (isi header selebar sekitar 920px di tengah).
- Latar `#F3F5F1`. Stepper empat langkah, lalu satu kartu putih radius 24px selebar sekitar 700px. Dasar kartu dipisah garis tipis dan berisi tombol di kanan.
- Stepper: langkah selesai = lingkaran hijau `#2F6B45` dengan centang putih dan garis penghubung hijau; langkah aktif = lingkaran kuning dengan nomor; langkah berikutnya = lingkaran putih bernomor dan garis abu. Di HP hanya lingkaran dan garis (tanpa label).
- Tombol: "Lanjut" (hijau) di semua langkah kecuali terakhir; "Kembali" mulai langkah 2; "Lewati dulu" di langkah 2 dan 3.

## Langkah 1: Kenalkan toko Anda

Keterangan "Dipakai di pesan ke pemasok dan rekap harian." Ilustrasi toko kecil di kanan atas kartu.
- **Nama toko**
- **Jenis toko**: chip pilih satu (tinggi 42px, radius 12px): Kebutuhan harian, Kelontong, Sembako, Grosir kecil, Minimarket. Terpilih: latar `#E7F0E8`, tepi hijau. Chip tepi putus-putus "Jenis lain" (`plus`) mengubah dirinya menjadi kolom "Ketik jenis toko Anda" supaya pemilik menulis jenis sendiri.
- **Lokasi**
- **Jam buka**: dua kolom waktu "07.00" sampai "21.00", keterangan "Dipakai untuk menentukan kapan rekap harian ditutup."

## Langkah 2: Isi barang pertama

Keterangan "Mulai dari barang yang paling sering dibeli. Sisanya bisa ditambah kapan saja." Dua kartu pilihan (radio, radius 16px, terpilih bertepi hijau 2px dan latar `#F6FAF6`):
- **Isi sendiri** — "Ketik barang satu per satu atau impor dari Excel." Memunculkan form: Nama barang, Dibeli per (combobox bisa tumbuh), "Isi satu {satuan}", Harga jual per botol, Sisa sekarang; tombol "Simpan dan tambah lagi" dan "Impor dari Excel".
- **Minta dibantu** — "Kirim foto daftar barang atau nota, tim kami yang mengisi." Memunculkan tiga langkah kecil: "Foto daftar barang, rak, atau nota pembelian terakhir." → "Kirim lewat WhatsApp ke tim kami." → "Data barang muncul di toko Anda, lalu tinggal diperiksa."; tombol "Kirim foto lewat WhatsApp".

## Langkah 3: Buat akun pekerja

Keterangan "Setiap pekerja punya akun sendiri supaya penjualan tercatat atas namanya." Daftar akun yang sudah dibuat (avatar huruf, nama pengguna, "Kasir. Kata sandi awal dikirim ke WhatsApp pekerja."), lalu form: Nama pengguna, Peran (combobox: Kasir, Pelayan, dan "Tambah peran"; setelah menambah: "Peran baru tersimpan. Hak aksesnya sama dengan pekerja lain."), tombol "Tambah akun". Catatan: "Pekerja hanya melihat Catat jual dan Sisa stok. Akun bisa ditambah atau dinonaktifkan nanti di Pengaturan."

## Langkah 4: Toko siap dipakai

Keterangan "Bagikan nama pengguna ke pekerja, lalu mulai mencatat penjualan." Animasi centang (`aset/animasi-centang-simpan.svg`) di kanan atas. Tiga baris ringkasan abu muda dengan lingkaran centang hijau: **Profil toko** (nama toko), **Data barang** ("5 barang"), **Akun pekerja** ("2 akun"). Tombol hijau "Buka beranda toko" dan tombol putih "Catat penjualan pertama".

## HP

Kartu hampir penuh lebar (margin 16px). Judul dan ilustrasi berdampingan di kepala kartu. Chip membungkus. Tombol "Lanjut" di dasar kartu, rata kanan.

## Catatan penerapan (tahap 8, DIPUTUSKAN, saran Claude, disetujui pengguna tahap 9)

1. **Alamat per langkah**: `/panduan/toko`, `/panduan/barang`, `/panduan/pekerja`, `/panduan/selesai`. Setelah mendaftar pemilik masuk ke langkah 1. Selama panduan belum selesai, halaman awal pemilik setelah masuk adalah Panduan awal; Beranda dan menu lain tetap bisa dibuka.
2. **Penanda selesai**: satu kolom `toko.panduan_selesai_pada` (migrasi `2026_11_30_000100`, database.md). Terisi saat pemilik menekan "Buka beranda toko" atau "Catat penjualan pertama" di langkah 4. Setelah itu semua alamat panduan menuju Beranda. Toko lama yang jenisnya sudah terisi dianggap sudah lewat panduan.
3. **Langkah 1 wajib** (jenis toko masih kosong setelah mendaftar); langkah 2 sampai 4 dialihkan ke langkah 1 sampai langkah 1 disimpan. Aturan nama, lokasi, dan jam sama dengan profil toko di Pengaturan; jam boleh ditulis "07.00" atau "07:00". "Jenis lain" memunculkan kolom "Ketik jenis toko Anda" (maks 60 karakter, huruf pertama kapital). Lokasi boleh kosong. Nomor WhatsApp toko tidak diubah di sini.
4. **Langkah 2** memakai aturan Tambah barang. Kolom yang ditambahkan dibanding desain: **Kategori** (wajib di Data barang) dan **Dijual per** (satuan jual, diperlukan untuk "Isi satu ..." dan harga). Bawaan: dus dan botol, tanpa pemasok, tampil di Catat jual, tidak tampil online, **batas pesan 0** (diatur nanti di Data barang). "Sisa sekarang" dalam satuan beli, boleh kosong; bila diisi dicatat sebagai stok awal lewat `StokService` (hitung ulang, keterangan "Stok awal (panduan awal)"). Daftar barang yang sudah ditambahkan tampil di atas form. **"Impor dari Excel" tidak ditampilkan** karena belum dibangun (teks "atau impor dari Excel" di kartu Isi sendiri juga dihapus).
5. **"Lanjut" dengan nama barang (atau nama pengguna di langkah 3) kosong** pindah langkah tanpa menyimpan; bila terisi, isian disimpan dulu. "Lewati dulu" selalu pindah tanpa menyimpan.
6. **"Minta dibantu"** hanya tautan `wa.me` ke nomor tim dari `WARUNGKITA_WHATSAPP_TIM`. Bila kosong, tombol diganti keterangan "Nomor WhatsApp tim belum tersedia."
7. **Langkah 3** memakai aturan Tambah akun pekerja (nama pendek, peran = jabatan, kata sandi). Ditambahkan kolom **Kata sandi** karena aplikasi tidak bisa mengirim kata sandi lewat WhatsApp; teks "Kata sandi awal dikirim ke WhatsApp pekerja" diganti "Masuk dengan nama pengguna ini dan kata sandi yang Anda buat". Nama pekerja memakai nama pendek dan bisa diganti di Pengaturan. Catatan bawah disesuaikan dengan Keputusan 11: "Pekerja hanya melihat Catat jual, Pesanan online, Sisa stok, dan Catatan toko."
8. **Langkah 4**: baris ringkasan yang belum diisi (0 barang, 0 akun) memakai lingkaran abu dengan tanda minus dan teks "Belum ada, bisa ditambah di ...".
9. **Tombol tengah di langkah 3** berlabel "Lanjut" sesuai spesifikasi (canvas menulis "Selesai").
