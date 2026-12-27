# Pemetaan tugas MIS 8 sampai 12 ke WarungKita

Ringkasan untuk laporan dan untuk memastikan semua syarat ada di aplikasi. Angka di bawah adalah **data contoh** (lihat `data-contoh.md`), bukan data lapangan.

## Tugas 8: keamanan

Lihat `keamanan.md` (kontrol 1–5, enam risiko, kebijakan delapan butir) dan `layar/keamanan.md` (layar Masuk terkunci, 403, Sesi berakhir).

## Tugas 9: modul terintegrasi

| Modul | Layar | Tabel |
|---|---|---|
| Master data | Data barang, Pemasok, Pengaturan (akun, toko, satuan, kategori), Catatan toko | `toko`, `pengguna`, `kategori`, `satuan`, `pemasok`, `barang`, `pengetahuan` |
| Transaksi / operasional | Catat jual, Barang masuk, Retur dan penyesuaian, Pesanan online, Pesan ke pemasok | `penjualan`, `item_penjualan`, `nota_masuk`, `item_nota_masuk`, `penyesuaian`, `pesanan`, `item_pesanan`, `riwayat_stok` |
| Pelaporan | Beranda (dasbor), Rekap (harian, mingguan, bulanan, tahunan), Sisa stok, Riwayat barang | dibaca dari tabel transaksi + `barang` |

Semua modul memakai satu database MySQL. Perubahan stok hanya lewat `StokService`.

```mermaid
flowchart LR
  subgraph Master
    B[barang, satuan, kategori]
    P[pemasok]
    U[pengguna]
  end
  subgraph Transaksi
    J[Catat jual]
    M[Barang masuk]
    R[Retur dan penyesuaian]
    O[Pesanan online selesai]
  end
  S((StokService))
  L[(riwayat_stok + barang.stok_jual)]
  subgraph Laporan
    D[Beranda dasbor]
    K[Rekap harian sampai tahunan]
    T[Sisa stok dan Riwayat]
    Q[Pesan ke pemasok]
  end
  B --> J & M & R & O
  P --> M & Q
  U --> J & M & R & O
  O -->|menjadi penjualan| J
  J & M & R --> S --> L
  L --> D & K & T & Q
  J --> D & K
  M --> D & K
```

Contoh satu transaksi memengaruhi data lain: kasir1 menyimpan penjualan minyak goreng 1 botol. `penjualan` dan `item_penjualan` bertambah; `StokService` mengurangi `barang.stok_jual` 37 → 36 dan menulis `riwayat_stok` (Terjual, −1 botol, sisa 36); Sisa stok menampilkan 3 karton (Menipis, di bawah batas 5 karton); lencana "Sisa stok" dan kartu "Perlu dipesan" ikut menghitung minyak goreng; Pesan ke pemasok memasukkannya ke kelompok Agen Sembako Maju; Beranda dan Rekap menambah Rp18.000 ke penjualan hari ini; tabel analisis menghitung ulang "cukup untuk".

## Tugas 10: layanan digital (pesanan online)

- **Layanan:** online order. Pelanggan memesan dari halaman toko (`layar/toko-online.md`), toko memproses di Pesanan online (`layar/pesanan-online.md`).
- **Pengguna eksternal:** pelanggan toko (warga sekitar, pelanggan langganan) tanpa akun.
- **Alur:** pelanggan buka tautan dari WhatsApp → pilih barang → isi nama, nomor HP, cara terima → kirim → dapat kode pesanan → pesanan muncul di menu Pesanan online (Baru) dengan lencana → pekerja atau pemilik Proses → Siap → pelanggan mengambil atau diantar dan membayar → Tandai selesai → otomatis jadi penjualan dan stok berkurang → pelanggan melihat status dengan kode + nomor HP. Bisa dibatalkan sebelum Selesai.
- **Integrasi:** `pesanan` dan `item_pesanan` di database utama; saat Selesai menulis `penjualan`, `item_penjualan`, `riwayat_stok` lewat `StokService`. Muncul di Beranda (kartu Pesanan online, kolom Sumber), Rekap, dan Riwayat.
- **Manfaat dan model bisnis:** toko menerima pesanan di luar jam ramai tanpa salah catat dari chat; barang habis otomatis tidak tampil. Untuk WarungKita sebagai SaaS, pesanan online cocok menjadi fitur paket berbayar ("Toko"); harga dan batas paket belum ditentukan (Keputusan 10 di `database.md`), jangan mengarang angkanya.

## Tugas 11: pengetahuan (Catatan toko)

- **Bentuk:** SOP dan tanya jawab (FAQ) per toko.
- **Pencarian dan pengelompokan:** cari kata di judul dan isi, saring jenis (SOP / Tanya jawab) dan kategori (Stok, Pemasok, Kasir, Pesanan online).
- **Hak akses:** pemilik menambah, mengubah, menghapus; pekerja membaca dan mencari; pelanggan tidak bisa melihat.
- **Hubungan dengan masalah toko:** cara kerja toko biasanya hanya diketahui pemilik, sehingga pekerja baru salah mencatat barang masuk atau retur. Catatan ditautkan ke layar terkait (Barang masuk, Retur, Pesanan online) lewat `terkait_layar`.

## Tugas 12: dasbor manajemen

Beranda (`layar/beranda.md`, papan `BerandaDasbor*`). Semua angka dihitung dari database.

| Indikator | Jenis | Keputusan yang didukung |
|---|---|---|
| Penjualan hari ini (+% dari kemarin) | Kartu | Apakah hari ini lebih ramai atau sepi; perlu tambah orang jaga atau promosi |
| Barang masuk (nota, pemasok) | Kartu | Berapa uang keluar untuk stok hari ini; cek nota yang belum dicatat |
| Perlu dipesan (habis) | Kartu | Barang mana yang harus dipesan hari ini |
| Penjualan 7 hari | Grafik batang | Hari ramai dan sepi; atur jadwal belanja ke pemasok dan jadwal pekerja |
| Paling sering dibeli, 7 hari | Grafik batang horizontal | Barang yang wajib selalu ada dan diletakkan dekat kasir; prioritas modal |
| Pesanan online | Kartu ringkas | Apakah layanan online dipakai; perlu dipromosikan atau tidak |
| Analisis stok dan penjualan | Tabel analisis | Berapa hari stok bertahan; pesan sekarang, minggu ini, atau tunda; barang yang tidak laku |
| Stok menipis | Daftar | Langsung membuat pesan ke pemasok |

**Skenario keputusan (data contoh, Senin 7 Des 2026):** Kartu "Perlu dipesan" menunjukkan 3 barang dengan 1 habis. Tabel analisis memperlihatkan air mineral habis padahal rata-rata terjual 24 botol per hari dan berada di urutan kedua "Paling sering dibeli" (118 transaksi). Beras tinggal 25 kg dan cukup untuk 2 hari. Minyak goreng cukup untuk 3 hari. Pemilik memutuskan: (1) hari ini memesan air mineral ke Distributor Minuman dan beras ke Agen Sembako Maju lewat tombol "Buat pesan ke pemasok"; (2) minyak goreng ikut dipesan di pesan yang sama ke Agen Sembako Maju supaya hemat ongkos; (3) gula pasir dan mi instan tidak dipesan karena cukup 8 hari. Setelah barang datang dan dicatat di Barang masuk, status di tabel berubah menjadi Aman.
