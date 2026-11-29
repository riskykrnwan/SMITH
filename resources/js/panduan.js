// Panduan awal (docs/desain/layar/panduan-awal.md).
// Langkah 2: label "Isi satu ...", "Harga jual per ..." dan satuan di "Sisa sekarang" mengikuti satuan yang dipilih.
// Langkah 4: animasi centang diputar sekali saat halaman dibuka; bila gerak dikurangi, langsung keadaan akhir.
// Server tetap memvalidasi semuanya (Panduan*Request); skrip ini hanya tampilan.

const formBarang = document.querySelector('[data-s-panduan-barang]');

if (formBarang) {
    const kolom = (nama) => formBarang.querySelector(`[data-s-panduan-${nama}]`);
    const label = (el) => el && formBarang.querySelector(`label[for="${el.id}"]`);
    // Teks pilihan yang terpilih di combobox (bukan yang sedang diketik), huruf kecil.
    const satuan = (el) => (el?.closest('[data-s-combobox]')
        ?.querySelector('[role="option"][data-terpilih] .s-combo__opsi-teks')?.textContent || '').trim().toLocaleLowerCase('id');

    function perbarui() {
        const beli = satuan(kolom('beli'));
        const jual = satuan(kolom('jual'));
        const labelIsi = label(kolom('isi'));
        const labelHarga = label(kolom('harga'));
        const akhiranSisa = kolom('sisa')?.parentElement.querySelector('[data-s-field-akhiran]');

        if (labelIsi) {
            labelIsi.textContent = `Isi satu ${beli || 'satuan beli'}`;
        }
        if (labelHarga) {
            labelHarga.textContent = `Harga jual per ${jual || 'satuan jual'}`;
        }
        if (akhiranSisa) {
            akhiranSisa.textContent = beli;
        }
    }

    // Input tersembunyi combobox memancarkan "change" saat pilihan berubah (komponen.js).
    formBarang.addEventListener('change', perbarui);
    perbarui();
}

const centang = document.querySelector('[data-s-centang-langsung] svg');
if (centang && typeof centang.setCurrentTime === 'function'
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    centang.pauseAnimations();
    centang.setCurrentTime(10);
}
