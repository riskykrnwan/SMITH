// Retur dan penyesuaian (docs/desain/layar/retur-penyesuaian.md): label jumlah dan contoh keterangan mengikuti
// tab, dan kotak info "Stok ... berubah dari X menjadi Y" dihitung langsung. Hanya pratinjau: server memeriksa
// ulang semuanya di dalam transaksi (SimpanPenyesuaianRequest, StokService::simpanPenyesuaian).

const akar = document.querySelector('[data-s-sesuai]');

if (akar) {
    const form = akar.querySelector('[data-s-sesuai-form]');
    const jumlahEl = akar.querySelector('[data-s-sesuai-jumlah]');
    const labelJumlah = akar.querySelector(`label[for="${jumlahEl.id}"]`);
    const keteranganEl = akar.querySelector('[data-s-sesuai-keterangan]');
    const pratinjau = akar.querySelector('[data-s-sesuai-pratinjau]');
    const pratinjauTeks = akar.querySelector('[data-s-sesuai-pratinjau-teks]');
    const barangNilai = form.querySelector('input[type="hidden"][name="barang_id"]');

    let data = { barang: {}, label: {}, contoh: {} };
    try {
        data = JSON.parse(akar.querySelector('[data-s-sesuai-data]')?.textContent || '{}');
    } catch {
        // Tanpa data, pratinjau tetap kalimat awal.
    }

    const format = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 });
    // Dihitung dalam perseribu supaya 36 − 0,1 tidak menjadi 35,900000000000006.
    const seribu = (n) => Math.round(n * 1000);
    const angka = (perseribu) => format.format(perseribu / 1000);
    const awalKecil = (t) => t.charAt(0).toLocaleLowerCase('id') + t.slice(1);

    // "1,5" atau "1.5" jadi 1500 (perseribu). Kosong atau tidak sah jadi null.
    function bacaJumlah(teks) {
        const t = String(teks || '').replace(/\s/g, '').replace(',', '.');
        return /^\d{1,9}(\.\d{1,3})?$/.test(t) ? seribu(Number(t)) : null;
    }

    function jenis() {
        return form.querySelector('input[name="jenis"]:checked')?.value || 'retur';
    }

    function perbarui() {
        const j = jenis();
        const barang = data.barang?.[barangNilai?.value];

        labelJumlah.textContent = (data.label?.[j] || 'Jumlah') + (barang ? ` (${barang.satuan})` : '');
        if (data.contoh?.[j]) {
            keteranganEl.placeholder = data.contoh[j];
        }

        let teks = 'Pilih barang dan isi jumlahnya untuk melihat perubahan stok.';
        let bahaya = false;

        if (barang) {
            const nama = awalKecil(barang.nama);
            const satuan = barang.satuan;
            const stok = seribu(barang.stok);
            const jumlah = bacaJumlah(jumlahEl.value);

            if (jumlah === null || (j !== 'hitung_ulang' && jumlah === 0)) {
                teks = `Stok ${nama} tercatat ${angka(stok)} ${satuan}.`;
            } else if (j === 'hitung_ulang') {
                const selisih = jumlah - stok;
                teks = selisih === 0
                    ? `Stok ${nama} tetap ${angka(stok)} ${satuan}, tidak ada selisih.`
                    : `Stok ${nama} berubah dari ${angka(stok)} ${satuan} menjadi ${angka(jumlah)} ${satuan} (selisih ${selisih > 0 ? '+' : '−'}${angka(Math.abs(selisih))}).`;
            } else if (jumlah > stok) {
                teks = `Jumlah melebihi stok tercatat (${angka(Math.max(stok, 0))} ${satuan}). Periksa lagi jumlahnya.`;
                bahaya = true;
            } else {
                teks = `Stok ${nama} berubah dari ${angka(stok)} ${satuan} menjadi ${angka(stok - jumlah)} ${satuan}.`;
            }
        }

        pratinjauTeks.textContent = teks;
        pratinjau.classList.toggle('s-info--bahaya', bahaya);
    }

    // Input tersembunyi combobox memancarkan "change" saat barang dipilih (komponen.js).
    form.addEventListener('change', perbarui);
    jumlahEl.addEventListener('input', perbarui);
    perbarui();
}
