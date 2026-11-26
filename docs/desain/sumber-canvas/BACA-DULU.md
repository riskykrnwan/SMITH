# Sumber desain (format canvas)

Berkas `*.src.html` adalah sumber desain yang dipakai untuk membuat semua board. Pakai **hanya untuk membaca nilai persis** (padding, ukuran, warna, teks). Jangan menyalin mentah ke Blade: formatnya bukan Blade dan bukan HTML biasa.

Cara membaca notasi:
- `style="..."` — semua gaya ditulis inline. Nilai di sini adalah nilai yang benar.
- `{{ nama }}` — data atau gaya yang diisi dari skrip di bagian bawah berkas (`renderVals`). Di skrip itu ada data contoh, teks judul/subjudul tiap layar (`titles`, `subs`), tabel menu (`NAV`), dan nilai tata letak per perangkat (`hp`, `tablet`, `laptop`).
- `<sc-if value="{{ x }}">` dan `<sc-for list="{{ x }}" as="i">` — percabangan dan perulangan. Padanannya di Blade: `@if` dan `@foreach`.
- `__ICD_nama__` / `__ICT_nama__` — ikon Phosphor `nama` gaya duotone. `<!--IC:nama:gaya-->` — ikon gaya lain (bold, regular).
- `<!--SVG:logo-->`, `<!--SVG:pasar-->`, `<!--SVG:toko-->`, `<!--SVG:tas-->`, `<!--SVG:pekerja-->` (dua HP), `<!--SVG:centang-->` — ilustrasi yang sama dengan `../aset/*.svg`.
- `<!--CB:...-->` — combobox (lihat `../komponen.md`).
- `__G_beras__` dan sejenisnya — gambar ikon barang (`../aset/barang-*.svg`).

Berkas: `App.src.html` (seluruh aplikasi setelah masuk, semua layar dan semua ukuran), `Landing.src.html`, `Auth.src.html`, `Onboarding.src.html`.
