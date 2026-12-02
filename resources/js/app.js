// Font Plus Jakarta Sans, dipasang lokal (bukan CDN).
import '@fontsource/plus-jakarta-sans/400.css';
import '@fontsource/plus-jakarta-sans/500.css';
import '@fontsource/plus-jakarta-sans/600.css';
import '@fontsource/plus-jakarta-sans/700.css';
import '@fontsource/plus-jakarta-sans/800.css';

// Phosphor Icons: duotone (menu, ubin, tombol aksi), bold (panah, plus, silang), regular (alat top bar).
import '@phosphor-icons/web/duotone';
import '@phosphor-icons/web/bold';
import '@phosphor-icons/web/regular';

// Perilaku Bootstrap (collapse, offcanvas, modal, dropdown).
import * as bootstrap from 'bootstrap';

// Kerangka aplikasi (sidebar, laci) dan pencarian di header (Ctrl K). Memakai window.bootstrap hanya di dalam event.
import './kerangka';
import './cari';

// Perilaku komponen Blade (combobox, penghitung jumlah, chip, dialog).
import './komponen';

// Grafik batang (x-bar-chart): tooltip batang yang disorot, diketuk, atau difokus.
import './grafik';

// Dialog Bayar (Catat jual, Tandai selesai di Pesanan online).
import './bayar';

// Layar Catat jual (dengan kamera pemindai barcode; ZXing dimuat hanya saat dialog kamera dibuka).
import './jual';

// Layar Sisa stok.
import './stok';

// Layar Data barang, Tambah barang, Ubah barang.
import './barang';

// Layar Barang masuk.
import './masuk';

// Layar Pesan ke pemasok (isi pesan dan tautan WhatsApp) dan Retur dan penyesuaian (pratinjau stok).
import './pesan-pemasok';
import './penyesuaian';

// Panduan awal (label satuan, animasi centang) dan halaman depan (ilustrasi pasar).
import './panduan';
import './landing';

// Layar Rekap (harian sampai tahunan) dan halaman cetaknya.
import './rekap';

// Masuk (hitung mundur keadaan terkunci) dan lembar "Sesi berakhir".
import './autentikasi';

// Pesanan online (salin tautan toko, pemeriksaan pesanan baru) dan halaman toko publik.
import './pesanan';
import './toko';

window.bootstrap = bootstrap;
