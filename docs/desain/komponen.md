# Komponen WarungKita

Komponen yang berulang. Bangun sebagai komponen Blade (`resources/views/components/`) dengan kelas sendiri yang ditulis di Sass. Nilai warna dan ukuran ada di `token.md`. Bootstrap dipakai untuk grid, utilitas jarak, dan perilaku (collapse, offcanvas, modal), bukan untuk tampilan.

## Kerangka aplikasi (`x-app-shell`)

Tiga tata letak dari satu markup. Lihat `layar/00-kerangka.md` untuk detail.

- **Laptop ≥ 1180px:** sidebar 264px (bisa diciutkan jadi rel 88px dengan tombol `caret-double-left`), top bar, panel isi berlatar abu radius 24px.
- **Tablet 700–1179px:** rel ikon 88px permanen. Tombol menu di top bar membuka laci 292px di atas rel.
- **HP < 700px:** tanpa sidebar. Top bar 64px (tombol menu, logo, lonceng, avatar). Menu masuk lewat laci 292px dari kiri. Panel isi penuh lebar tanpa radius.

Esc menutup laci. Lapisan gelap menutup laci saat diklik. Fokus dikembalikan ke tombol menu saat laci ditutup.

## Sidebar dan item menu (`x-nav-item`)

- Dua grup dengan judul kecil abu: "Harian" dan "Kelola toko". Pekerja hanya melihat grup "Harian" berisi dua item.
- Item: tinggi 44px, ikon duotone 24px, label 15px/500. Aktif: latar `#E7F0E8`, teks dan ikon `#23472F`, label 700. Di rel, hanya ikon (tooltip dan `aria-label` berisi nama).
- Lencana angka di "Sisa stok" (kuning muda `#FDF1DC`, teks `#8A5300`) = jumlah barang yang perlu dipesan. Hanya untuk pemilik.
- Kartu "Masa uji coba" di dasar sidebar laptop (hijau tua, logo di ubin krem, tombol putih "Lihat paket" menuju Pengaturan). Hanya pemilik dan hanya saat sidebar lebar.
- Di laci HP dan tablet: dasar laci berisi avatar, nama, peran, dan tombol "Keluar". Di laptop, "Keluar" ada di menu avatar top bar.

## Top bar (`x-topbar`)

Laptop dan tablet: kolom cari (tinggi 46px, latar `#F3F5F1`, radius 14px, ikon `magnifying-glass`, petunjuk "Ctrl K" di laptop), tombol bantuan (`question`), lonceng dengan titik kuning, dan menu avatar (nama + peran, panah). HP: tombol menu, logo + "WarungKita", tombol cari (membuka panel cari selebar layar, lihat `layar/00-kerangka.md` "Pencarian"), lonceng, avatar. Avatar berinisial di lingkaran kuning (P pemilik, K pekerja).

## Kepala halaman (`x-page-head`)

Tombol kembali (hanya di layar anak: Riwayat → "Sisa stok", Tambah barang → "Data barang"), judul h1, subjudul abu, dan di kanan (laptop, tablet) aksi utama halaman. Di HP aksi turun ke bawah subjudul atau pindah ke bilah bawah.

## Kartu (`x-card`)

Latar putih, radius 20px, padding 20px (24px untuk kartu besar), tanpa tepi dan tanpa bayangan. Kepala kartu: ubin ikon 42px (tepi `#E6E9E4`, radius 12px, ikon hijau duotone) + judul h2 17px/700, aksi teks di kanan ("Lihat semua", "Lihat rekap").

## Kartu statistik (`x-stat`)

Ubin ikon + label, angka 30px/800, lalu baris catatan: badge kecil + teks abu ("+6% dari kemarin", "2 nota dari 2 pemasok", "1 habis air mineral"). Di HP tiga statistik digabung dalam **satu kartu** dengan baris dipisah garis `#EEF0EC`: ubin, label di atas angka, catatan di kanan.

## Badge (`x-badge`)

Pil 999px, tinggi sekitar 28px, teks 14px/700, titik 6px di depan teks untuk status. Varian: `ok`, `warn`, `bad`, `netral`. Warna di `token.md`. Badge angka kecil (mis. "6%" `+6%`) tanpa titik.

## Tombol (`x-button`)

Tinggi 46–48px, radius 12px, teks 15px/700. Varian:
- `primary` hijau `#2F6B45`, teks putih (Simpan penjualan, Tambah barang)
- `dark` hijau tua `#23472F` (Unduh rekap, Buat pesan ke pemasok)
- `secondary` putih bertepi `#DDE2DC`, teks gelap (Tambah baris, Impor dari Excel, Ubah)
- `text` tanpa latar, teks hijau 700 (Riwayat, Ubah di tabel, Lihat semua)
- `icon` 42px persegi radius 12px, tepi `#E6E9E4`

Ikon duotone atau bold 18px di depan label bila ada. Keadaan hover, fokus, dan nonaktif tidak digambar di desain: pakai fokus berupa cincin 2px hijau dengan jarak 2px, hover latar sedikit lebih gelap, nonaktif memudar.

## Input, select, textarea (`x-field`)

Label 15px/600 di atas. Kolom: tinggi 46px, radius 12px, tepi 1px `#8C968F`, latar putih, teks 15px. Fokus: tepi 2px `#2F6B45`. Angka rata kanan. Keterangan di bawah kolom 14px abu. Kotak informasi (`x-note`): latar `#E7F0E8`, radius 14px, ikon `info`, teks 15px/500, dipakai untuk "1 dus berisi 24 botol..." dan "Stok minyak goreng berubah dari 36 botol menjadi 35 botol."

## Combobox yang bisa tumbuh (`x-combobox`)

Dipakai di semua kolom pilih yang isinya bisa bertambah: **Dibeli per**, **Dijual per** (satuan), **Kategori**, **Pemasok** (di Tambah barang dan Barang masuk). Kolom Barang di Retur dan penyesuaian dan Barang masuk memakai versi tanpa tambah ("Cari barang"). Kolom Satuan di Barang masuk juga tanpa tambah: pilihannya hanya satuan beli dan jual barang di baris itu (layar/barang-masuk.md keputusan 1).

Perilaku:
1. Kolom adalah input teks `role="combobox"` dengan tombol panah di kanan. Fokus atau klik membuka daftar.
2. Daftar di bawah kolom, lebar minimal 260px, radius 14px, bayangan dropdown. Judul grup kecil ("Satuan yang sering dipakai") hanya saat kolom belum diketik. Pilihan terpilih bertanda `check` hijau.
3. Mengetik menyaring pilihan (tanpa membedakan huruf besar-kecil).
4. Bila teks belum ada di daftar dan combobox boleh menambah, muncul teks "Belum ada di daftar." dan baris aksi dengan ubin plus hijau: **Tambah satuan "sisir"** (label menyesuaikan: Tambah kategori, Tambah pemasok).
5. Memilih baris itu menambahkan nilai ke daftar toko, memilihnya, dan menutup daftar. Satuan diubah ke huruf kecil. Kategori dan pemasok diberi huruf kapital di awal kata.
6. Keterangan di bawah kolom berubah setelah menambah: "Satuan baru tersimpan di daftar toko Anda." atau "Pemasok baru ditambahkan. Nomor WhatsApp-nya bisa dilengkapi di halaman Pemasok."
7. Keyboard: Enter memilih kecocokan persis atau yang pertama, atau menambah bila tidak ada. Esc menutup daftar. Navigasi panah atas/bawah belum ada di desain; tambahkan sebagai perilaku combobox standar (`aria-activedescendant`).
8. Di HP daftar membuka di bawah kolom (bukan bottom sheet).

Data: satuan, kategori, dan pemasok disimpan per toko (`toko_id`). Daftar awal ada di `data-contoh.md`.

## Tab segmen (`x-segmented`)

Wadah abu `#F3F5F1` radius 12px, tab aktif putih dengan teks 700 dan sedikit bayangan. Dipakai di: "Semua 5 / Perlu dipesan 3" (Sisa stok), "Retur ke pemasok / Rusak atau kedaluwarsa / Hitung ulang" (Retur dan penyesuaian), "Masuk / Daftar toko baru" (halaman masuk). Di HP, bila ada tiga tab panjang, tersusun vertikal.

## Chip kategori (`x-chip`)

Tombol bertepi tinggi 40px, radius 12px, padding 0 16px, teks 15px/600. Aktif: latar hijau `#2F6B45`, teks putih. Di HP baris chip dapat digulir mendatar (tanpa membungkus).

## Kartu barang (`x-product-tile`) di Catat jual

Kartu radius 16px, padding 14px, jarak isi 12px, ubin krem 68px berisi ikon barang 40px atau foto barang yang memenuhi ubin (prop `foto`, tahap 10b), nama 15px/700, harga `Rp14.000 / kg` (harga tebal, satuan biasa), baris stok dengan titik berwarna: teks `#8A5300` = menipis, `#5C6760` = aman, `#B3261E` = habis. Biasa: latar putih, tepi 1px `#E6E9E4`. Terpilih: latar `#F6FAF6`, tepi 2px `#2F6B45` (padding 13px supaya ukuran tetap), lingkaran kuning di pojok kanan atas berisi jumlah. Mengetuk kartu menambah 1.

## Penghitung jumlah (`x-stepper`)

Dua tombol bulat putih 34px (`−` dan `+`, bayangan kecil) di dalam pil abu, angka di tengah 15px/700. Dipakai di panel pesanan dan di kartu Pesan ke pemasok. `aria-label` berisi "Kurangi/Tambah {nama barang}".

## Panel pesanan (`x-cart`)

Kepala dengan ubin ikon, "Pesanan" + "3 barang", dan tombol teks "Kosongkan". Baris: ubin barang, nama, harga satuan, penghitung, subtotal rata kanan. Garis putus-putus, lalu "Total" dan angka 26px/800, lalu tombol hijau penuh "Simpan penjualan". Keadaan kosong: ilustrasi tas belanja, "Belum ada barang", dan "Ketuk barang di sebelah kiri untuk menambah." (HP: "di atas"). Di HP panel hanya memuat kepala dan baris; total dan tombol Simpan pindah ke **bilah bawah menempel** ("3 barang" + total 21px/800 di kiri, tombol Simpan 52px di kanan).

## Tabel (`x-tabel`)

Header abu `#F3F5F1` dengan sudut membulat (radius 10px di ujung), teks 14px/600 abu. Baris: padding vertikal 14px, garis bawah `#EEF0EC`, angka rata kanan, aksi teks hijau di kolom terakhir. Di HP tabel diganti **daftar baris**: ubin barang, nama + detail kecil di kiri, nilai tebal + badge di kanan.

## Kondisi stok (`x-stock-condition`)

Kartu di Sisa stok: "Kondisi stok hari ini" abu, "5 barang" 30px/800, di kanan kapsul krem-kuning `#FDF1DC` berisi tiga ikon barang bertumpuk dan "3 perlu dipesan / nama-nama barang". Di bawahnya tiga segmen bilah (hijau, kuning, merah) selebar kartu, lebar segmen sebanding jumlah barang per status (`flex: jumlah`), radius 7px, tinggi sekitar 14px, jarak 4px. Lalu legenda: kotak 10px radius 3px berwarna, status tebal, jumlah abu. Tiga ikon barang di kapsul berupa lingkaran 42px berlatar krem dengan tepi putih 3px dan saling menumpuk (margin kiri -12px). Di HP kapsul pindah ke bawah angka dan legenda membungkus.

## Bilah stok (`x-stock-bar`)

Di kartu "Stok menipis" Beranda: nama barang, jumlah sisa berwarna di kanan, bilah tipis 8px radius 4px (latar abu `#E4E8E2`, isi kuning atau merah), keterangan "Batas pesan 5 karton". Habis: isi merah sangat pendek dan teks "Habis" merah.

## Grafik batang (`x-bar-chart`)

Tujuh batang radius atas 8px, warna daun `#CFE0D0`, hari ini hijau `#2F6B45`. Sumbu y dengan garis putus-putus halus (0, 1 jt, 2 jt, 3 jt). Tooltip putih radius 14px menempel di batang terpilih: tanggal kecil abu dan angka tebal. Label hari di bawah (Sel, Rab, Kam, Jum, Sab, Min, Hari ini) terlihat di HP. Tombol "7 hari" dengan panah di pojok kanan kepala kartu. Buat dengan SVG atau Chart.js yang diatur ke gaya ini. Data tabel alternatif tersedia untuk pembaca layar.

## Dialog (`x-modal`)

Lebar maks 380px, radius 24px, padding 28px 24px 24px, di atas lapisan `rgba(24,36,28,.45)`. Isi pusat: animasi centang (`aset/animasi-centang-simpan.svg`), judul 21px/800 "Penjualan disimpan", keterangan "Rp46.000, 3 barang. Stok sudah dikurangi.", tombol hijau penuh "Catat penjualan baru", tombol teks "Batalkan penjualan ini". Esc menutup. Fokus terkunci di dalam dialog.

## Stepper panduan awal (`x-stepper-steps`)

Empat langkah (Toko, Barang, Pekerja, Selesai) dengan lingkaran bernomor dan garis penghubung. Langkah aktif: lingkaran kuning `#F2B63F`, label tebal. Lainnya: lingkaran putih, label abu. Pil "Langkah 1 dari 4" di kanan header.

## Kartu paket (`x-plan-card`)

Radius 24px, padding 28px. Paket utama (Toko): latar hijau tua, teks putih, tanda centang kuning, tombol kuning. Paket lain: latar `#F3F5F1`, tombol putih bertepi.

## Keadaan kosong dan galat

- Kosong: judul pendek + satu kalimat petunjuk tindakan, dengan ilustrasi kecil bertema barang bila ada ruang (contoh: tas belanja di panel pesanan kosong).
- Galat form: pesan di bawah kolom, warna `#B3261E`, menyebut apa yang salah dan cara memperbaikinya. Tidak meminta maaf dan tidak samar.
- Aksi yang sama memakai nama yang sama di seluruh alur ("Simpan penjualan" → "Penjualan disimpan").
