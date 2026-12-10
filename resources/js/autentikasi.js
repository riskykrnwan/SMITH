// Masuk dan sesi (docs/desain/layar/masuk-daftar.md, layar/keamanan.md).
// - Keadaan terkunci: tombol Masuk menghitung mundur "Masuk (tunggu N detik)". Tombol sudah nonaktif sejak HTML
//   dan server tetap menolak sampai waktunya habis; skrip ini hanya memperbarui angka dan membuka tombol lagi.
// - Sesi berakhir: lembar "Sesi berakhir" dibuka setelah umur sesi lewat tanpa aktivitas.

import { Modal } from 'bootstrap';

// ---------------------------------------------------------------- Hitung mundur keadaan terkunci
const tombolTunggu = document.querySelector('[data-s-tunggu]');

if (tombolTunggu) {
    const form = tombolTunggu.closest('form');
    const kotak = form.querySelector('[data-s-tunggu-kotak]');
    const angka = form.querySelector('[data-s-tunggu-angka]');
    const status = form.querySelector('[data-s-tunggu-status]');
    const selesai = Date.now() + Number(tombolTunggu.dataset.sTunggu) * 1000;

    const perbarui = () => {
        const sisa = Math.max(0, Math.ceil((selesai - Date.now()) / 1000));
        if (sisa > 0) {
            tombolTunggu.textContent = `Masuk (tunggu ${sisa} detik)`;
            if (angka) {
                angka.textContent = String(sisa);
            }
            return;
        }
        window.clearInterval(jam);
        tombolTunggu.disabled = false;
        tombolTunggu.removeAttribute('data-s-tunggu');
        tombolTunggu.textContent = 'Masuk';
        kotak?.remove();
        form.querySelectorAll('[data-s-tunggu-sembunyi]').forEach((el) => {
            el.hidden = false;
        });
        if (status) {
            status.textContent = 'Anda bisa mencoba masuk lagi.';
        }
    };
    const jam = window.setInterval(perbarui, 1000);
    perbarui();
}

// ---------------------------------------------------------------- Sesi berakhir di dalam aplikasi
// Semua tab di peramban ini berbagi satu sesi (cookie yang sama), jadi waktu aktivitas terakhir disimpan di
// localStorage: tab yang diam tidak menampilkan lembar selama tab lain masih dipakai.
const lembarSesi = document.querySelector('[data-s-sesi]');
const KUNCI_AKTIVITAS = 'warungkita.aktivitas';

export function catatAktivitas() {
    try {
        localStorage.setItem(KUNCI_AKTIVITAS, String(Date.now()));
    } catch {
        // Penyimpanan tidak tersedia: cukup waktu muat halaman ini.
    }
}

function aktivitasTerakhir(muat) {
    try {
        return Math.max(muat, Number(localStorage.getItem(KUNCI_AKTIVITAS)) || 0);
    } catch {
        return muat;
    }
}

if (lembarSesi) {
    const umur = Number(lembarSesi.dataset.sSesi) * 1000 + 5000; // sedikit lebih lama dari server
    const muat = Date.now();
    let jamSesi = null;
    let tampil = false;

    catatAktivitas();

    const periksa = () => {
        window.clearTimeout(jamSesi);
        if (tampil) {
            return;
        }
        const sisa = aktivitasTerakhir(muat) + umur - Date.now();
        if (sisa <= 0) {
            tampil = true;
            Modal.getOrCreateInstance(lembarSesi).show();
            return;
        }
        // Diperiksa paling lama tiap menit: pewaktu di tab latar dan saat HP tidur bisa terlambat.
        jamSesi = window.setTimeout(periksa, Math.min(sisa, 60000));
    };

    periksa();
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            periksa();
        }
    });

    // Unduhan juga permintaan ke server (memperpanjang sesi) tanpa memuat halaman baru.
    document.addEventListener('click', (event) => {
        if (event.target.closest('a[download], [data-s-unduh] [type="submit"]')) {
            catatAktivitas();
        }
    });
}
