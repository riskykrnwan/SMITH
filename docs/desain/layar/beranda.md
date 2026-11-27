# Beranda (pemilik)

Screenshot: `BerandaLaptop.png`, `BerandaTablet.png`, `BerandaHP.png`.
Judul "Selamat pagi" (sapaan tetap di desain), subjudul "Ringkasan Toko Berkah Jaya hari ini." Nama toko diambil dari profil toko.

## Susunan

**Laptop dan tablet:**
1. Kepala: judul + subjudul di kiri, tombol tanggal (putih) dan "Unduh rekap" (gelap, `download-simple`) di kanan.
2. Tiga kartu statistik sejajar: Penjualan hari ini (`money`), Barang masuk (`tray-arrow-down`), Perlu dipesan (`package`). Angka 30px/800. Catatan: badge hijau "+6%" + "dari kemarin"; badge netral "2 nota" + "dari 2 pemasok"; badge merah "1 habis" + "air mineral".
3. Baris dua kolom (kira-kira 2:1): kartu **Penjualan 7 hari terakhir** (grafik batang, tombol "7 hari") dan kartu **Stok menipis** ("Lihat semua" → Sisa stok; tiga bilah stok; tombol sekunder lebar penuh "Buat pesan ke pemasok" di dasar).
4. Kartu **Penjualan terakhir** ("Lihat rekap" → Rekap): tabel Waktu, Barang, Dicatat oleh, Total, Status (badge Tersimpan hijau, Dibatalkan netral).

**HP:**
1. Judul dan subjudul tanpa tombol.
2. Satu kartu berisi tiga statistik, baris dipisah garis tipis: ubin ikon, label 14px di atas angka 20px/800, catatan ringkas di kanan ("+6% dari kemarin", "2 nota", "1 habis").
3. Kartu grafik: kepala dengan ubin ikon, judul dua baris "Penjualan 7 hari terakhir", tombol "7 hari". Label hari terlihat di bawah batang (Sel, Rab, Kam, Jum, Sab, Min, Hari ini).
4. Di bawahnya: Stok menipis dan Penjualan terakhir sebagai daftar baris (bukan tabel).

## Perilaku

- Grafik: batang hari ini hijau tua, lainnya daun. Hover atau ketuk menampilkan tooltip (tanggal + angka). Tooltip untuk dua batang pertama rata kiri, dua terakhir rata kanan agar tidak terpotong.
- Kartu dan tombol "Lihat semua", "Lihat rekap", "Buat pesan ke pemasok" menuju halaman terkait.
- "Unduh rekap" mengunduh rekap hari terpilih (format belum ditentukan di desain: sarankan PDF atau CSV).
- Pilihan "7 hari" boleh dikembangkan (14 hari, 30 hari). Desain hanya menggambar 7 hari.

## Data

Lihat `data-contoh.md` bagian Beranda. Angka statistik dihitung dari penjualan dan barang masuk hari ini dibanding kemarin.

## Perluasan menjadi dasbor manajemen (tugas MIS 12)

Screenshot (`screenshot/baru/`): `BerandaDasborLaptop.png`, `BerandaDasborTablet.png`, `BerandaDasborHP.png` (setinggi isi). Bagian atas sampai baris grafik + Stok menipis tidak berubah. Di bawahnya ditambah:

1. **Baris dua kolom:**
   - **Paling sering dibeli, 7 hari** (grafik kedua, `trend-up`): lima barang teratas, bilah horizontal 12px radius 4px; barang teratas hijau, lainnya daun; di kanan angka tebal + "transaksi". Catatan kecil: "Jumlah transaksi yang memuat barang itu, 1 sampai 7 Des." Tombol pilihan "Transaksi" (saran: bisa diganti "Jumlah terjual").
   - **Pesanan online** (`shopping-bag`, tombol teks "Buka" ke Pesanan online): tiga kotak Baru (latar kuning muda), Diproses, Siap; garis; "Penjualan online, 7 hari Rp312.000" dan "Bagian dari total penjualan 2%".
2. **Analisis stok dan penjualan, 7 hari** (tabel analisis, `table`, tombol putih "Unduh"): kolom Barang (ikon, nama, kategori), Terjual, Rata-rata per hari, Sisa, Cukup untuk (tebal), Saran (badge). Urut dari "Cukup untuk" terkecil. Kotak info di bawah menjelaskan rumusnya. HP: tiap barang jadi baris dua tingkat (nama + badge; "Terjual ..., rata-rata ... per hari"; "Sisa ..., cukup untuk ...").
3. **Penjualan terakhir**: tambah kolom **Sumber** (badge netral "Kasir", badge kuning "Online"). Penjualan dari pesanan online menulis "Pesanan PSN-xxxx: ..." di kolom Barang.

Rumus (semua dari database, bukan angka tetap):
- Terjual 7 hari = jumlah `item_penjualan.jumlah` dari penjualan `tersimpan` 7 hari terakhir (termasuk hari ini), satuan jual.
- Rata-rata per hari = terjual ÷ 7, dibulatkan ke bawah untuk tampilan: bilangan bulat bila 1 atau lebih, satu desimal bila di bawah 1 (mis. "0,4 botol"; keputusan 2).
- Cukup untuk = `stok_jual` ÷ rata-rata per hari (nilai yang tidak dibulatkan), dibulatkan ke bawah, dalam hari. Rata-rata 0 → "Tidak laku 7 hari" (badge netral).
- Saran (ambang tetap, database.md Keputusan 14): stok ≤ 0 (juga bila tidak terjual 7 hari, keputusan 1) atau cukup < 3 hari → "Pesan sekarang" (bahaya); < 7 hari → "Pesan minggu ini" (peringatan); selebihnya "Aman".
- Paling sering dibeli = jumlah penjualan `tersimpan` berbeda yang memuat barang itu, 7 hari.
- Penjualan online = jumlah `penjualan.total` yang punya `pesanan.penjualan_id`, 7 hari; bagian = itu ÷ total penjualan 7 hari.

"Unduh" pada tabel analisis mengunduh CSV dengan kolom yang sama (kategori sebagai kolom tersendiri), pemisah titik koma dan BOM UTF-8 (keputusan 4). Keputusan manajerial yang didukung tiap indikator ada di `../tugas-mis.md`.

## Keputusan

Diputuskan pemilik proyek, 28 November 2026. Ambang saran 3 dan 7 hari ada di `database.md` Keputusan 14.

1. **Stok 0 atau kurang dan tidak terjual 7 hari: "Pesan sekarang"**, bukan "Tidak laku 7 hari". Penjualan 0 bisa terjadi justru karena barangnya habis. "Cukup untuk" tampil 0 hari. "Tidak laku 7 hari" (badge netral, tanpa angka "cukup untuk") hanya untuk barang yang stoknya masih ada.
2. **Rata-rata per hari di bawah 1 tampil dengan satu desimal**, dibulatkan ke bawah (3 terjual dalam 7 hari = 0,428 tampil "0,4 botol"). Rata-rata 1 atau lebih tetap dibulatkan ke bawah ke bilangan bulat. "Cukup untuk" dihitung dari rata-rata yang tidak dibulatkan dan hasilnya tetap dibulatkan ke bawah ke hari utuh. CSV memakai tampilan yang sama.
3. **Barang yang sudah dihapus tidak ditampilkan** di "Paling sering dibeli" dan di tabel analisis (termasuk CSV), walau pernah terjual dalam 7 hari terakhir. Penjualannya tetap dihitung di kartu penjualan, grafik, dan bagian penjualan online.
4. **CSV memakai pemisah titik koma (`;`)** supaya langsung terbaca per kolom di Excel berbahasa Indonesia. BOM UTF-8 tetap di awal berkas. Teks dari pengguna yang diawali `=`, `+`, `-`, atau `@` diberi awalan `'` supaya tidak terbaca sebagai rumus.
