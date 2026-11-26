# Riwayat satu barang (pemilik dan pekerja)

Screenshot: `RiwayatLaptop.png`, `RiwayatTablet.png`, `RiwayatHP.png`.
Dibuka dari tautan "Riwayat" di Sisa stok. Tombol kembali "Sisa stok", judul "Riwayat minyak goreng", subjudul "Semua kejadian yang mengubah stok barang ini."

## Susunan

1. Kartu ringkasan: ubin ikon 64px, nama + "Sembako, dari Agen Sembako Maju", lalu "Sisa sekarang: 3 karton 36 botol", "Batas pesan: 5 karton", badge status. Di HP ringkasan turun menjadi dua baris: ikon + nama, lalu sisa dan batas berdampingan, badge di bawahnya.
2. Kartu **Keluar dan masuk**:
   - Laptop dan tablet: tabel Waktu, Kejadian (tebal), Oleh, Perubahan (pil: abu untuk minus, hijau untuk plus), Sisa (tebal).
   - HP: daftar baris. Kiri: kejadian tebal + "Hari ini 10.42, kasir1". Kanan: pil perubahan dan "sisa 36".

## Kejadian yang tampil

Terjual (per penjualan atau ringkasan harian "Terjual, 14 transaksi"), Retur (dengan alasan), Masuk dari {pemasok}, Rusak atau kedaluwarsa, Hitung ulang. Urut dari terbaru. Waktu ditulis "Hari ini 10.42", "Kemarin 19.30". Kolom "Oleh" berisi nama pengguna yang mencatat.

Data contoh ada di `data-contoh.md`.
