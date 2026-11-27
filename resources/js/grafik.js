// Grafik batang (x-bar-chart, komponen.md): tooltip pindah ke batang yang disorot, diketuk, atau difokus,
// lalu kembali ke batang bawaan (hari ini) saat penunjuk keluar atau fokus pindah. Nilai tetap terbaca
// tanpa skrip lewat aria-label tiap batang dan tabel tersembunyi.

document.querySelectorAll('[data-s-grafik]').forEach((grafik) => {
    const tooltip = grafik.querySelector('[data-s-grafik-tooltip]');
    if (!tooltip) {
        return;
    }
    const judul = tooltip.querySelector('[data-s-grafik-tooltip-judul]');
    const teks = tooltip.querySelector('[data-s-grafik-tooltip-teks]');
    const kolom = [...grafik.querySelectorAll('[data-s-grafik-kolom]')];
    const bawaan = kolom[Number(grafik.dataset.aktif)] || kolom[kolom.length - 1];

    function tampilkan(k) {
        tooltip.style.setProperty('--s-kolom', k.dataset.sGrafikKolom);
        tooltip.style.setProperty('--s-tinggi', k.style.getPropertyValue('--s-tinggi'));
        tooltip.dataset.posisi = k.dataset.posisi;
        judul.textContent = k.dataset.judul;
        teks.textContent = k.dataset.teks;
    }

    kolom.forEach((k) => {
        k.addEventListener('pointerenter', () => tampilkan(k));
        k.addEventListener('focus', () => tampilkan(k));
        k.addEventListener('click', () => tampilkan(k));
    });

    grafik.addEventListener('pointerleave', () => {
        if (!grafik.contains(document.activeElement)) {
            tampilkan(bawaan);
        }
    });
    grafik.addEventListener('focusout', (event) => {
        if (!grafik.contains(event.relatedTarget)) {
            tampilkan(bawaan);
        }
    });
});
