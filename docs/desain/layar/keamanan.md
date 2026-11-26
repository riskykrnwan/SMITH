# Keadaan keamanan yang tampil di aplikasi

Untuk tugas MIS 8 ("keamanan harus terlihat pada aplikasi"). Kebijakan dan tabel risiko ada di `../keamanan.md`.

Screenshot (`screenshot/baru/`): `MasukTerkunciHP.png`, `AksesDitolakLaptop.png`, `SesiBerakhirHP.png`.

## Masuk dikunci sementara (`MasukTerkunciHP`)

Layar Masuk yang sama dengan `AuthHP.png`. Setelah 5 kali gagal dalam 1 menit untuk nama pengguna + IP yang sama (`RateLimiter` Laravel): kotak bahaya dengan ikon `lock-key`, teks tebal "Terlalu banyak percobaan masuk." lalu "Coba lagi dalam 58 detik. Lupa kata sandi? Pekerja minta pemilik toko mengganti kata sandi." Tombol Masuk nonaktif (abu `#B9C4BC`) dengan hitung mundur "Masuk (tunggu 58 detik)". Galat biasa (belum terkunci) tetap "Nama pengguna atau kata sandi tidak cocok." tanpa menyebut mana yang salah.

## Akses ditolak (`AksesDitolakLaptop`)

Halaman 403 di dalam kerangka aplikasi (menu pekerja). Judul "Akses ditolak", kartu tengah maksimal 560px: ubin `lock-key` kuning 64px, "Halaman ini khusus pemilik", teks "Akun Anda (Pekerja) tidak punya akses ke <nama layar>. Bila perlu, minta pemilik toko membukakannya.", tombol "Kembali ke Catat jual", catatan kecil "Kode 403. Percobaan ini tercatat." Untuk tamu yang belum masuk, arahkan ke /masuk (bukan 403). Saran: data toko lain (salah `toko_id`) dijawab 404, bukan 403, supaya keberadaannya tidak bocor.

## Sesi berakhir (`SesiBerakhirHP`)

Lembar bawah (HP) atau dialog (tablet, laptop) di atas lapisan gelap: ubin `clock-countdown` daun, "Sesi berakhir", "Anda keluar otomatis setelah 2 jam tanpa aktivitas, supaya akun aman bila HP dipakai orang lain. Penjualan yang sudah disimpan tetap aman.", tombol "Masuk lagi". Muncul saat permintaan berikutnya mendapat 419/401. Bila "Tetap masuk di perangkat ini" dicentang saat masuk, sesi diperpanjang lewat remember token.

## Keluar

Tetap seperti desain: "Keluar" di menu avatar (laptop, tablet) dan dasar laci (HP). Keluar = POST `/keluar` dengan token CSRF, sesi dihapus dan ID sesi diganti, lalu kembali ke /masuk dengan toast "Anda sudah keluar."
