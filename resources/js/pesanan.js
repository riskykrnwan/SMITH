// Pesanan online (docs/desain/layar/pesanan-online.md).
// - "Salin tautan toko": menyalin alamat halaman toko dan menampilkan toast "Tautan disalin".
// - Pemeriksaan pesanan baru tiap 30 detik (fetch ringan ke /pesanan/cek), hanya saat tab terlihat dan pengguna
//   masih aktif dalam 30 menit terakhir. Bila ada pesanan Baru yang lebih baru, kabar "Ada pesanan baru" tampil;
//   mengetuknya memuat daftar pesanan Baru.

import { catatAktivitas } from './autentikasi';

const JEDA = 30 * 1000;
const BATAS_DIAM = 30 * 60 * 1000;

// ---------------------------------------------------------------- Salin tautan toko
function toast(teks) {
    document.querySelectorAll('[data-s-toast-salin]').forEach((t) => t.remove());
    const el = document.createElement('div');
    el.className = 's-toast';
    el.setAttribute('role', 'status');
    el.dataset.sToastSalin = '';
    const ikon = document.createElement('i');
    ikon.className = 'ph-duotone ph-check-circle s-toast__ikon';
    ikon.setAttribute('aria-hidden', 'true');
    const span = document.createElement('span');
    span.className = 's-toast__teks';
    span.textContent = teks;
    el.append(ikon, span);
    document.body.append(el);
    window.setTimeout(() => el.remove(), 3000);
}

async function salin(teks) {
    try {
        await navigator.clipboard.writeText(teks);
        return true;
    } catch {
        // Cadangan untuk peramban tanpa Clipboard API (mis. bukan HTTPS).
        const area = document.createElement('textarea');
        area.value = teks;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.append(area);
        area.select();
        const berhasil = document.execCommand('copy');
        area.remove();
        return berhasil;
    }
}

document.addEventListener('click', async (event) => {
    const tombol = event.target.closest('[data-s-salin]');
    if (!tombol) {
        return;
    }
    const berhasil = await salin(tombol.dataset.sSalin);
    toast(berhasil ? 'Tautan disalin' : `Salin manual: ${tombol.dataset.sSalin}`);
});

// ---------------------------------------------------------------- Pemeriksaan pesanan baru
const akar = document.querySelector('[data-s-pesanan]');

if (akar) {
    const url = akar.dataset.sPesananCek;
    const kabar = akar.querySelector('[data-s-pesanan-kabar]');
    let terbaru = Number(akar.dataset.sPesananTerbaru) || 0;
    let aktifTerakhir = Date.now();
    let jam = null;
    let sibuk = false;

    ['pointerdown', 'keydown'].forEach((jenis) => document.addEventListener(jenis, () => {
        aktifTerakhir = Date.now();
    }, { passive: true }));

    const boleh = () => document.visibilityState === 'visible' && Date.now() - aktifTerakhir < BATAS_DIAM;

    async function periksa() {
        if (sibuk || !boleh()) {
            return;
        }
        sibuk = true;
        try {
            const jawab = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
            if (jawab.redirected || !jawab.ok) {
                return; // sesi habis atau galat: lembar "Sesi berakhir" yang menangani
            }
            const data = await jawab.json();
            // Permintaan ke server memperpanjang sesi, jadi dicatat sebagai aktivitas untuk lembar "Sesi berakhir".
            catatAktivitas();
            if (data.terbaru > terbaru) {
                terbaru = data.terbaru;
                kabar.hidden = false;
            }
        } catch {
            // Jaringan putus: coba lagi pada putaran berikutnya.
        } finally {
            sibuk = false;
        }
    }

    const mulai = () => {
        window.clearInterval(jam);
        jam = window.setInterval(periksa, JEDA);
    };

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            periksa();
            mulai();
        } else {
            window.clearInterval(jam);
        }
    });

    kabar.addEventListener('click', () => {
        window.location.href = `${window.location.pathname.replace(/\/pesanan.*$/, '/pesanan')}?status=baru`;
    });

    mulai();
}
