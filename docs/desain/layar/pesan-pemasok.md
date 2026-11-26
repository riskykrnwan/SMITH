# Pesan ke pemasok (pemilik)

Screenshot: `PesanLaptop.png`, `PesanTablet.png`, `PesanHP.png`.
Judul "Pesan ke pemasok", subjudul "Barang di bawah batas, dikelompokkan per pemasok."

## Susunan

Satu kartu per pemasok, disusun dua kolom di laptop dan tablet, satu kolom di HP.

Isi kartu:
1. Kepala: avatar huruf awal (lingkaran, `#E7F0E8` atau kuning muda), nama pemasok 17px/700, "WhatsApp 08xx xxxx xxxx", pil "2 barang" di kanan.
2. Baris barang: ikon barang, nama, keterangan berwarna ("Sisa 1, batas 2 karung" `#8A5300`; "Habis, batas 3 dus" `#B3261E`), penghitung jumlah pesanan dengan satuan beli ("3 karung").
3. "Isi pesan": kotak hijau muda `#E7F0E8` radius 16px berisi teks pesan.
4. Tombol hijau penuh "Kirim lewat WhatsApp" (`paper-plane-tilt`).
5. Catatan di bawah semua kartu: "Tombol membuka WhatsApp dengan pesan yang sudah terisi. Pesan baru terkirim setelah pemilik menekan kirim."

## Perilaku

- Barang yang tampil: sisa kurang dari batas pesan, dikelompokkan menurut pemasok barang itu.
- Jumlah awal pesanan diatur pemilik dengan penghitung. Desain menunjukkan Beras 3 karung, Minyak goreng 5 karton, Air mineral 5 dus tanpa rumus. Jangan mengarang rumus: mulai dari batas pesan barang dan biarkan pemilik mengubahnya.
- Mengubah jumlah langsung memperbarui isi pesan.
- Isi pesan: `Halo {pemasok}, pesanan {toko}:` lalu satu baris `- {barang} {jumlah} {satuan}` per barang, lalu `Terima kasih.`
- "Kirim lewat WhatsApp" membuka tautan `https://wa.me/{nomor}?text={pesan}` (URL-encode) di tab baru. Aplikasi tidak mengirim pesan sendiri.
- Keadaan kosong bila tidak ada barang yang menipis tidak digambar. Saran kalimat: "Semua barang masih di atas batas pesan."
