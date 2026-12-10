# Keamanan WarungKita (tugas MIS 8)

Kebijakan, risiko, dan kontrol yang **wajib diimplementasikan**, bukan hanya ditulis di laporan. Tampilan yang berkaitan ada di `layar/keamanan.md`.

## Kontrol yang diimplementasikan

| No | Syarat tugas | Implementasi di Laravel | Terlihat di aplikasi |
|---|---|---|---|
| 1 | Login dan logout | Rute `GET/POST /masuk`, `POST /keluar` (dengan `@csrf`). Masuk memakai `nama_pengguna` atau `no_hp` + kata sandi. | Layar Masuk, tombol Keluar, toast "Anda sudah keluar." |
| 2 | Authentication | Guard `web` dengan model `Pengguna` (`config/auth.php`). Middleware `auth` di semua rute aplikasi. Akun `status = nonaktif` ditolak saat masuk dan sesinya diakhiri. | Tamu yang membuka `/beranda` diarahkan ke `/masuk`. |
| 2 | Authorization | Middleware `peran:pemilik` untuk rute khusus pemilik, `peran:pemilik,pekerja` untuk rute toko lainnya, dan `peran:pemasok` untuk halaman pemasok (`layar/pemasok-masuk.md`, `kirim-barang.md`); data pemasok difilter ke `pemasok_id` akunnya di server; pemberitahuan difilter ke penerimanya (`Pemberitahuan::untuk`); Policy per model (`BarangPolicy`, `PesananPolicy`, `PengetahuanPolicy`, ...); global scope `toko_id` di setiap model bertoko. Menu disembunyikan **dan** rute ditolak di server. | Menu pekerja dan pemasok berbeda; halaman 403 "Halaman ini khusus pemilik" atau "Halaman ini tidak tersedia" (pemasok). Data toko lain menjawab 404. |
| 3 | Password hashing | `Hash::make` (bcrypt bawaan Laravel, cost 12) lewat cast `'kata_sandi' => 'hashed'`. Kata sandi tidak pernah disimpan atau dicatat dalam bentuk asli. Minimal 8 karakter. Ganti kata sandi pekerja oleh pemilik. | Bantuan "Paling sedikit 8 karakter." di Daftar dan Tambah akun. |
| 4 | Session management | `SESSION_DRIVER=database`, `SESSION_LIFETIME=120` (menit tanpa aktivitas), `session()->regenerate()` setelah masuk, `invalidate()` + `regenerateToken()` saat keluar, cookie `http_only`, `same_site=lax`, `secure` di HTTPS. "Tetap masuk di perangkat ini" = remember token. | Lembar "Sesi berakhir"; menonaktifkan akun pekerja membuatnya keluar di permintaan berikutnya. |
| 5 | Input validation | Satu `FormRequest` per form. Aturan utama di bawah. Galat tampil di bawah kolom. Semua keluaran Blade memakai `{{ }}` (di-escape); `{!! !!}` dilarang untuk data pengguna. Query lewat Eloquent/parameter binding. | Pesan galat per kolom. |
| + | Pembatasan percobaan | `RateLimiter`: masuk 5 kali per menit per nama pengguna + IP; kata sandi saat ini di form Ubah akun dan Ganti kata sandi 5 kali salah per menit per akun (satu hitungan untuk kedua form); kirim pesanan online 5 per 10 menit per IP. | "Terlalu banyak percobaan masuk. Coba lagi dalam 58 detik." |
| + | Jejak | `riwayat_stok`, `dicatat_oleh`, `dibatalkan_oleh`, `ditangani_oleh`, `dibuat_oleh`, `diubah_oleh` mencatat siapa melakukan apa. Penolakan 403 dan masuk gagal ditulis ke log aplikasi (tanpa kata sandi). | Riwayat stok menampilkan nama pengguna; "Percobaan ini tercatat." |

Aturan validasi utama (saran yang dipakai):
- Masuk: `nama_pengguna` wajib; `kata_sandi` wajib.
- Akun: bagian depan `nama_pengguna` 3–30 karakter, huruf kecil, angka, titik, strip (bagian toko selalu dari server); mengubah nama pengguna atau nomor HP akun sendiri wajib kata sandi saat ini; `kata_sandi` minimal 8; `no_hp` angka 10–15 digit.
- Barang: nama wajib maks 120; `harga_jual` bilangan bulat ≥ 0; `isi_per_satuan_beli` > 0; `batas_pesan` ≥ 0; kategori dan satuan harus milik toko yang sama.
- Penjualan, barang masuk, penyesuaian: minimal satu baris; jumlah > 0 (maks 3 desimal); barang milik toko; retur dan rusak tidak melebihi stok.
- Pesanan online: lihat `layar/toko-online.md`.
- Catatan: judul wajib maks 160; isi wajib maks 10.000 karakter; jenis `sop` atau `faq`.
- Kirim barang (pemasok, `KirimBarangRequest`): nomor surat jalan wajib maks 60; tanggal kirim wajib, tidak setelah hari ini; catatan maks 500; minimal satu barang; jumlah > 0 (maks 3 desimal); harga rupiah bulat ≥ 0; barang harus barang pemasok akun itu di toko akun itu. Toko, pemasok, dan status tidak pernah diambil dari isian.
- Terima kiriman (`TerimaKirimanRequest`): jumlah diterima 0 sampai jumlah dikirim (maks 3 desimal); harga koreksi hanya pemilik (`prohibited` untuk pekerja). Tolak (`TolakKirimanRequest`): alasan wajib maks 255. Kabari otomatis (`KabariOtomatisRequest`): hanya pemilik.

Uji yang wajib ada (feature test): pekerja ditolak 403 di rute pemilik; pemasok ditolak 403 di semua rute selain halamannya dan hanya melihat barang dan nota miliknya (`PemasokMasukTest`); pemasok hanya mengirim barang miliknya ke tokonya, tidak bisa menerima atau menolak, tidak bisa mengubah kiriman yang sudah diproses; pekerja tidak menerima harga beli dan tidak bisa mengoreksi harga; kiriman hanya bisa diterima sekali termasuk dua permintaan bersamaan; pemberitahuan tidak bocor ke pengguna atau toko lain (`KirimanTest`, `PemberitahuanStokTest`); pengguna toko A mendapat 404 untuk data toko B; tamu diarahkan ke /masuk; kata sandi tersimpan sebagai hash; percobaan masuk ke-6 dalam semenit ditolak; form dengan data tidak valid tidak menyimpan apa pun.

### Status penerapan di kode (dicocokkan tahap 5b, 28 November 2026)

"Ada" = sudah berjalan dan diuji. "Belum" = layarnya belum dibangun; kodenya ditulis bersama layar itu.

| Kontrol | Status | Lokasi kode | Uji |
|---|---|---|---|
| 1. Rute masuk dan keluar, CSRF | Ada | `routes/web.php` (`masuk`, `masuk.kirim`, `keluar`); `Auth\MasukController`; `@csrf` di `auth/masuk.blade.php` dan form Keluar di `components/app-shell.blade.php` | `AutentikasiTest`, `KeamananTest` |
| 1. Masuk dengan nama pengguna atau nomor HP | Ada | `MasukRequest::cariPengguna()` (nomor HP dinormalkan `Pengguna::normalkanNoHp()`) | `AutentikasiTest::test_masuk_dengan_nomor_hp_dalam_format_apa_pun` |
| 1. Toast "Anda sudah keluar." | Ada | `MasukController::destroy()` (flash `status`), `components/toast.blade.php`, `komponen.js` | `KeamananTest` |
| 2. Guard `web` dengan model `Pengguna` | Ada | `config/auth.php` (`providers.users.model`), `Pengguna::$authPasswordName` | `AutentikasiTest` |
| 2. Middleware `auth` di semua rute aplikasi | Ada | `routes/web.php` grup `auth`, `aktif`; tamu ke `/masuk` lewat `redirectGuestsTo` di `bootstrap/app.php` | `AutentikasiTest::test_tamu_diarahkan_ke_halaman_masuk` |
| 2. Akun nonaktif ditolak dan sesinya diakhiri | Ada | `MasukRequest::authenticate()` (`aktif()`), middleware `PastikanAkunAktif` | `AutentikasiTest` |
| 2. Middleware `peran:pemilik` | Ada | `PastikanPeran`, grup rute pemilik di `routes/web.php` | `PeranTest`, `RekapTest`, `BerandaTest` |
| 2. Policy per model | Ada | `BarangPolicy` (tahap 5b; dipakai di `BarangController` ubah/hapus dan `StokController::riwayat`), `PenjualanPolicy` (`JualController::batal`), `PesananPolicy`, `PengetahuanPolicy` (layarnya belum dibangun) | `KeamananTest`, `PembatalanPenjualanTest` |
| 2. Global scope `toko_id`, data toko lain 404 | Ada | `Models\Scopes\TokoScope`, `Models\Concerns\MilikToko`, `Route::model` di `AppServiceProvider` | `TokoLainTest`, `KeamananTest` |
| 2. Halaman 403 "Halaman ini khusus pemilik" | Ada | `errors/403.blade.php` lewat `components/galat.blade.php` | `KerangkaTest` |
| 3. Hash bcrypt lewat cast `hashed` | Ada | `Pengguna::casts()`; `BCRYPT_ROUNDS` bawaan 12 | `AutentikasiTest::test_kata_sandi_tersimpan_sebagai_hash`, `KeamananTest` (daftar) |
| 3. Kata sandi tidak disimpan atau dicatat asli | Ada | `$exceptions->dontFlash([...'kata_sandi'...])` di `bootstrap/app.php` (tahap 5b; sebelumnya kata sandi ikut tersimpan sebagai isian lama di sesi saat masuk gagal); log masuk tanpa kata sandi | `KeamananTest` |
| 3. Minimal 8 karakter | Ada | `Password::defaults()` di `AppServiceProvider`, `DaftarRequest` | `KeamananTest` |
| 3. Ganti kata sandi pekerja oleh pemilik | Ada (tahap 5e) | `PengaturanController::updatePekerja`, `SimpanPekerjaRequest`, `Rules\KataSandiAman` (tidak sama dengan nama pengguna atau nomor HP); pemilik mengganti kata sandinya sendiri dengan kata sandi lama (`GantiKataSandiRequest`) | `PengaturanTest` |
| 4. `SESSION_DRIVER=database`, `SESSION_LIFETIME=120` | Ada | `.env`, `.env.example`, `config/session.php` | `KeamananTest` |
| 4. `regenerate()` setelah masuk dan daftar | Ada | `MasukController::store()`, `DaftarController::store()` | `AutentikasiTest::test_id_sesi_diganti_saat_masuk` |
| 4. `invalidate()` + `regenerateToken()` saat keluar | Ada | `MasukController::destroy()`, `PastikanAkunAktif` | `AutentikasiTest::test_keluar_menghapus_sesi` |
| 4. Cookie `http_only`, `same_site=lax`, `secure` di HTTPS | Ada | `config/session.php` (`http_only` true, `same_site` lax, `secure` null = otomatis aman bila permintaan HTTPS) | `KeamananTest` |
| 4. "Tetap masuk" = remember token | Ada | `Auth::login($pengguna, tetap_masuk)` di `MasukRequest::authenticate()` | `KeamananTest` |
| 4. Ganti kata sandi atau nonaktifkan mengeluarkan akun dari semua perangkat | Ada (tahap 5e) | Middleware `auth.session` (AuthenticateSession) di grup rute aplikasi; `Services\AkunService` (remember token diganti, baris sesi database dihapus); `PastikanAkunAktif`; pemilik: `logoutOtherDevices` | `PengaturanTest` |
| 4. Lembar "Sesi berakhir" | Ada (tahap 5b) | `components/sesi-berakhir.blade.php`, `autentikasi.js`, `Support\PenandaSesi`, penanganan 419 di `bootstrap/app.php` | `KeamananTest` |
| 5. Satu `FormRequest` per form | Ada | `app/Http/Requests` (Masuk, Daftar, SimpanPenjualan, SimpanBarangMasuk, SimpanBarang, Rekap) | per layar |
| 5. Galat di bawah kolom | Ada | `components/field.blade.php` | per layar |
| 5. `{{ }}`, tidak ada `{!! !!}` untuk data pengguna | Ada | Tidak ada `{!! !!}` di `resources/views` | `KeamananTest` |
| 5. Query lewat Eloquent atau parameter binding | Ada | Seluruh `app/`; `selectRaw` hanya berisi teks tetap | |
| + Batas masuk 5 per menit per nama pengguna + IP | Ada | `MasukRequest::pastikanTidakDibatasi()`, `kunciBatas()`; layar terkunci di `auth/masuk.blade.php` | `AutentikasiTest`, `KeamananTest` |
| + Batas kata sandi saat ini 5 kali salah per menit per akun (Ubah akun dan Ganti kata sandi) | Ada | `App\Rules\KataSandiSaatIni`, dipakai `UbahAkunRequest` dan `GantiKataSandiRequest` | `BatasKataSandiTest` |
| + Batas pendaftaran per IP | Ada (tahap 5b) | `DaftarRequest` (3 pendaftaran berhasil per jam per IP) | `KeamananTest` |
| + Batas pesanan online 5 per 10 menit per IP | Ada (tahap 5c) | Pembatas `pesanan-online` di `AppServiceProvider`, diperiksa `KirimPesananRequest` dan dihitung `TokoPublikController::kirim` setelah pesanan dibuat (salah ketik tidak dihitung). Jebakan robot (kolom `situs`). Cek status pesanan: 5 kegagalan per 10 menit per IP per toko (`CekPesananRequest`) | `TokoOnlineTest`, `KeamananTest` |
| + Jejak siapa melakukan apa | Ada | Kolom `dicatat_oleh`, `dibatalkan_oleh`, `pengguna_id` di `riwayat_stok`, dan seterusnya (`StokService`) | `KonsistensiStokTest`, `RiwayatBarangTest` |
| + Log masuk berhasil, gagal, terkunci, keluar, akses ditolak | Ada (berhasil, terkunci, keluar: tahap 5b) | `MasukController` ("Masuk berhasil", "Keluar"), `MasukRequest` ("Masuk gagal", "Masuk terkunci"), `PastikanPeran` dan `bootstrap/app.php` ("Akses ditolak"), `DaftarController` ("Toko didaftarkan"). Tanpa kata sandi dan tanpa nomor HP. | `KeamananTest` |
| + Header keamanan | Ada (tahap 5b) | Middleware global `HeaderKeamanan`: `X-Frame-Options: DENY`, `Content-Security-Policy: frame-ancestors 'none'`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (kamera hanya `self`), HSTS bila HTTPS | `KeamananTest` |
| + Halaman galat tanpa detail teknis | Ada (tahap 5b) | `errors/403, 404, 419, 429, 500` lewat `components/galat.blade.php`; `Route::fallback` supaya 404 tampil di dalam kerangka | `KeamananTest` |
| 2. Kiriman pemasok: batas peran dan data (2 Desember 2026) | Ada | Rute `peran:pemasok` (Kirim barang) dan `peran:pemilik,pekerja` (Kiriman masuk); `KirimBarangRequest` (barang milik pemasok akun, kiriman pemasok lain 404) dan `KirimanService` (pemeriksaan ulang di transaksi, akun aktif); global scope toko (toko lain 404) | `KirimanTest` |
| 2. Pekerja tanpa harga beli di Kiriman masuk | Ada | `KirimanMasukController` tidak memasukkan harga dan total ke data tampilan pekerja; `TerimaKirimanRequest` menolak harga dari pekerja; `StokService::terimaKiriman` juga menolak | `KirimanTest::test_pekerja_tidak_menerima_harga_beli`, `test_pekerja_tidak_bisa_mengoreksi_harga` |
| + Kiriman diterima sekali saja | Ada | `StokService::terimaKiriman`/`tolakKiriman`: `lockForUpdate` pada baris kiriman dan pemeriksaan status `dikirim` di dalam transaksi; `kiriman.nota_masuk_id` unik; anti kirim ganda di peramban (`komponen.js`) | `KirimanTest::test_kiriman_tidak_bisa_diterima_dua_kali`, `test_dua_permintaan_bersamaan_memakai_kunci_baris_dan_status_dibaca_ulang` |
| 2. Pemberitahuan hanya milik penerimanya | Ada | Tabel `pemberitahuan` dengan `toko_id` (TokoScope) dan `pengguna_id`; `Pemberitahuan::untuk()`; buka dan tandai dibaca lewat POST (CSRF), milik orang lain 404 | `PemberitahuanStokTest::test_pemberitahuan_tidak_bocor_ke_pengguna_atau_toko_lain` |

Catatan: `APP_DEBUG` harus `false` di server sungguhan. Selama `true` (lokal), galat 500 menampilkan halaman debug Laravel, bukan `errors/500`.

## Risiko keamanan

| No | Risiko | Dampak | Kontrol |
|---|---|---|---|
| 1 | Kata sandi ditebak berulang (brute force) atau kata sandi lemah | Orang lain masuk sebagai pemilik, melihat uang, mengubah stok | Hash bcrypt, minimal 8 karakter, batas 5 percobaan per menit, pesan galat tidak menyebut kolom yang salah |
| 2 | Akses melebihi hak: pekerja membuka rekap uang, atau toko A membuka data toko B dengan mengganti ID di URL | Data keuangan bocor, data toko lain terbaca atau berubah | Middleware peran, Policy, global scope `toko_id`, jawaban 403/404, feature test |
| 3 | HP kasir tertinggal dalam keadaan masuk, atau pekerja berhenti kerja | Orang lain mencatat atau membatalkan penjualan atas nama pekerja | Sesi habis 120 menit, tombol Keluar, pemilik menonaktifkan akun, pembatalan pekerja hanya untuk penjualannya sendiri pada hari yang sama |
| 4 | Pesanan palsu atau isian berbahaya di halaman toko publik (spam, skrip) | Waktu toko terbuang, tampilan rusak, skrip berjalan di browser pemilik (XSS) | Validasi, rate limit, CSRF, escape keluaran Blade, stok baru berkurang saat Selesai |
| 5 | Data pribadi pelanggan (nama, nomor HP, alamat) bocor | Pelanggan dirugikan, kepercayaan turun | Hanya pengguna toko itu yang melihat, status pesanan butuh kode + nomor HP, nomor tidak ditulis ke log, HTTPS saat online |
| 7 | Pemasok melihat lebih dari bagiannya: harga jual, penjualan, data pemasok lain, atau data toko lain | Strategi harga dan pemasok pesaing diketahui pemasok | Tiga rute `peran:pemasok` saja, query difilter `pemasok_id` akun di server (bukan dari URL), tanpa harga jual dan penjualan di halaman pemasok, akun dibuat dan dinonaktifkan pemilik, ikut nonaktif saat pemasok dihapus |
| 8 | Kiriman pemasok disalahgunakan: pemasok mengirim barang pemasok lain atau ke toko lain, stok bertambah dua kali karena klik ganda, pekerja mengubah harga beli, atau isi pemberitahuan (harga, stok) terbaca orang lain | Stok dan nilai barang masuk salah, harga beli bocor | Barang dan toko dari akun di server, kunci baris dan status sekali jalan, harga hanya pemilik dan tidak terkirim ke peramban pekerja, pemberitahuan per penerima dengan `toko_id` |
| 6 | Data hilang karena server rusak atau salah hapus | Riwayat penjualan dan stok hilang | Soft delete, pembatalan tanpa hapus, cadangan harian `mysqldump` (saran, saat hosting) |

## Kebijakan keamanan penggunaan WarungKita

Kebijakan ini ditampilkan di aplikasi (saran: halaman `/kebijakan`, tautan di layar Masuk dan Pengaturan) dan dipakai di laporan.

1. **Satu akun satu orang.** Setiap pekerja punya akun sendiri. Akun dan kata sandi tidak dipinjamkan.
2. **Kata sandi.** Minimal 8 karakter, tidak sama dengan nama pengguna atau nomor HP. Pemilik mengganti kata sandi pekerja bila bocor atau pekerja berhenti.
3. **Pekerja berhenti atau HP hilang.** Pemilik segera menonaktifkan akun pekerja di Pengaturan.
4. **Keluar dari perangkat bersama.** Tekan Keluar bila HP atau komputer dipakai orang lain. Sesi berakhir otomatis setelah 2 jam tanpa aktivitas.
5. **Hak akses.** Pekerja hanya mencatat jual, memproses pesanan online, melihat sisa stok, dan membaca catatan toko. Uang, harga beli, data barang, dan pengaturan hanya untuk pemilik. Pekerja boleh menerima atau menolak kiriman pemasok tanpa melihat harga. Pemasok hanya melihat sisa stok barang yang ia pasok, mengirim barang itu ke toko lewat Kirim barang, melihat kiriman dan notanya sendiri, dan mengubah nomor WhatsApp serta jadwal kirimnya; akunnya dibuat dan dinonaktifkan pemilik, dan pemilik yang memutuskan apakah ia dikabari otomatis saat stok menipis.
6. **Data pelanggan.** Nama, nomor HP, dan alamat pemesan hanya dipakai untuk pesanan itu. Tidak dibagikan, tidak dipakai untuk promosi tanpa izin pelanggan.
7. **Koreksi data.** Data tidak dihapus untuk menutupi kesalahan. Penjualan yang salah dibatalkan, stok yang salah dikoreksi lewat penyesuaian, dan semuanya tercatat di riwayat.
8. **Laporan masalah.** Bila ada aktivitas aneh (penjualan yang tidak dikenal, masuk gagal berulang), pekerja melapor ke pemilik, dan pemilik mengganti kata sandi.
