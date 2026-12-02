// Rekap: tombol periode (pemilih tanggal) dan halaman cetak (docs/desain/layar/rekap.md keputusan 2 dan 3).

// Tombol periode membuka pemilih tanggal peramban. Begitu tanggal dipilih, rekap periode yang memuat tanggal itu dimuat
// (form GET; keadaan memuat dari komponen.js dan bilah muat dari kerangka.js).
document.querySelectorAll('[data-s-pilih-tanggal]').forEach((form) => {
    const tombol = form.querySelector('[data-s-pilih-tanggal-buka]');
    const isian = form.querySelector('input[type="date"]');
    if (!tombol || !isian) {
        return;
    }
    const awal = isian.value;

    tombol.addEventListener('click', () => {
        if (typeof isian.showPicker === 'function') {
            try {
                isian.showPicker();
                return;
            } catch (e) {
                // Lanjut ke fokus biasa.
            }
        }
        isian.tabIndex = 0;
        isian.focus();
    });

    isian.addEventListener('change', () => {
        if (isian.value && isian.value !== awal && isian.checkValidity()) {
            form.requestSubmit();
        }
    });
});

// Halaman cetak: tombol "Cetak atau simpan PDF".
document.querySelectorAll('[data-s-cetak]').forEach((tombol) => {
    tombol.addEventListener('click', () => window.print());
});
