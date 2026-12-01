// Pencarian di header (docs/desain/layar/00-kerangka.md "Pencarian").
// - Satu kotak cari untuk semua ukuran. Tablet dan laptop: di header, hasil di bawah kotak.
//   HP: kotak dan hasil ada di panel selebar layar (offcanvas-md Bootstrap), dibuka dari tombol kaca pembesar.
// - Mulai dari 2 huruf, dengan jeda singkat setelah berhenti mengetik. Permintaan lama dibatalkan.
// - Hasil dibatasi per peran di server (CariService). Teks dipasang lewat textContent, tidak pernah innerHTML.

import { catatAktivitas } from './autentikasi';

const MINIMAL = 2; // sama dengan CariService::MINIMAL
const JEDA = 300;

const panel = document.getElementById('panel-cari');

if (panel) {
    const isian = document.getElementById('cari-global');
    const wadah = panel.querySelector('[data-s-cari-hasil]');
    const status = panel.querySelector('[data-s-cari-status]');
    let jam = null;
    let pembatal = null;
    let kataTampil = null; // kata yang hasilnya sedang tampil

    const kata = () => isian.value.trim().replace(/\s+/g, ' ');
    const diPanelHp = () => panel.classList.contains('show') || panel.classList.contains('showing');
    const tautan = () => [...wadah.querySelectorAll('a')];

    function buat(tag, kelas, teks) {
        const el = document.createElement(tag);
        el.className = kelas;
        if (teks !== undefined) {
            el.textContent = teks;
        }
        return el;
    }

    function ikon(nama) {
        const el = buat('i', `ph-duotone ph-${nama}`);
        el.setAttribute('aria-hidden', 'true');
        return el;
    }

    // ------------------------------------------------------------ Tampilan
    function sembunyikan() {
        wadah.hidden = true;
        status.textContent = '';
    }

    function tampilkanPesan(teks) {
        wadah.replaceChildren(buat('p', 's-cari-hasil__pesan', teks));
        wadah.hidden = false;
        status.textContent = teks;
    }

    function tampilkanHasil(kelompok, q) {
        if (kelompok.length === 0) {
            tampilkanPesan(`Tidak ada yang cocok dengan "${q}".`);
            return;
        }

        wadah.replaceChildren(...kelompok.map((k) => {
            const bagian = buat('section', 's-cari-hasil__kelompok');
            const judul = buat('h2', 's-cari-hasil__judul', k.label);
            judul.id = `cari-judul-${k.kunci}`;
            bagian.setAttribute('aria-labelledby', judul.id);
            bagian.append(judul, ...k.hasil.map((h) => {
                const a = buat('a', 's-cari-hasil__item');
                a.href = h.url;
                const teks = buat('span', 's-cari-hasil__teks');
                teks.append(buat('strong', '', h.judul), buat('span', '', h.ket));
                a.append(ikon(k.ikon), teks);
                return a;
            }));
            return bagian;
        }));
        wadah.scrollTop = 0;
        wadah.hidden = false;
        status.textContent = `${tautan().length} hasil.`;
    }

    // ------------------------------------------------------------ Mencari
    function hentikan() {
        window.clearTimeout(jam);
        pembatal?.abort();
        pembatal = null;
    }

    async function cari(q) {
        hentikan();
        const milikIni = new AbortController();
        pembatal = milikIni;

        try {
            const url = new URL(panel.dataset.sCariUrl, window.location.href);
            url.searchParams.set('q', q);
            const jawab = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
                signal: milikIni.signal,
            });

            if (jawab.redirected || jawab.status === 401) {
                tampilkanPesan('Sesi Anda sudah berakhir. Muat ulang halaman untuk masuk lagi.');
                return;
            }
            if (!jawab.ok) {
                throw new Error(`Status ${jawab.status}`);
            }

            const data = await jawab.json();
            // Permintaan ke server memperpanjang sesi, jadi dicatat sebagai aktivitas untuk lembar "Sesi berakhir".
            catatAktivitas();
            kataTampil = q;
            tampilkanHasil(data.kelompok, q);
        } catch {
            if (!milikIni.signal.aborted) {
                tampilkanPesan('Pencarian gagal. Periksa koneksi, lalu coba lagi.');
            }
        }
    }

    // Menyesuaikan tampilan dengan isi kotak. "segera" dipakai tombol Enter (juga dikirim pemindai barcode).
    function perbarui(segera = false) {
        const q = kata();

        if (q === kataTampil) {
            hentikan();
            wadah.hidden = false;
            return;
        }

        hentikan();
        kataTampil = null;

        if ([...q].length < MINIMAL) {
            if (q !== '' || diPanelHp()) {
                tampilkanPesan(`Ketik paling sedikit ${MINIMAL} huruf.`);
            } else {
                sembunyikan();
            }
            return;
        }

        if (segera) {
            cari(q);
        } else {
            jam = window.setTimeout(() => cari(q), JEDA);
        }
    }

    isian.addEventListener('input', () => perbarui());
    isian.addEventListener('focus', () => {
        if (kata() !== '') {
            perbarui();
        }
    });

    // ------------------------------------------------------------ Papan ketik
    panel.addEventListener('keydown', (event) => {
        if (event.isComposing) {
            return;
        }

        if (event.key === 'Enter' && event.target === isian) {
            event.preventDefault();
            // Hasil untuk kata ini sudah tampil: buka yang pertama. Kalau belum, cari sekarang tanpa menunggu jeda.
            if (kataTampil !== null && kata() === kataTampil && !wadah.hidden) {
                tautan()[0]?.click();
            } else {
                perbarui(true);
            }
            return;
        }

        if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && !wadah.hidden) {
            const daftar = tautan();
            if (daftar.length === 0) {
                return;
            }
            event.preventDefault();
            const ke = daftar.indexOf(document.activeElement) + (event.key === 'ArrowDown' ? 1 : -1);
            (ke < 0 ? isian : daftar[Math.min(ke, daftar.length - 1)]).focus();
            return;
        }

        // Di HP, Esc menutup panel (Bootstrap). Di tablet dan laptop, Esc hanya menutup daftar hasil.
        if (event.key === 'Escape' && !diPanelHp() && !wadah.hidden) {
            event.preventDefault();
            isian.focus();
            hentikan();
            sembunyikan();
        }
    });

    // Ctrl K (atau Cmd K): fokus ke kotak cari; di layar sempit membuka panelnya. Tidak menyela dialog atau laci.
    document.addEventListener('keydown', (event) => {
        if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 'k') {
            return;
        }
        event.preventDefault();
        if (document.querySelector('.modal.show, .offcanvas.show')) {
            return;
        }
        if (window.getComputedStyle(panel).position === 'fixed') {
            window.bootstrap.Offcanvas.getOrCreateInstance(panel).show();
        } else {
            isian.focus();
            isian.select();
        }
    });

    // ------------------------------------------------------------ Buka dan tutup
    panel.addEventListener('shown.bs.offcanvas', () => {
        isian.focus();
        isian.select();
        perbarui();
    });
    panel.addEventListener('hidden.bs.offcanvas', () => {
        hentikan();
        sembunyikan();
    });

    // Tablet dan laptop: klik atau fokus di luar kotak menutup daftar hasil.
    ['pointerdown', 'focusin'].forEach((jenis) => document.addEventListener(jenis, (event) => {
        if (!diPanelHp() && !panel.contains(event.target)) {
            hentikan();
            sembunyikan();
        }
    }));

    // Kembali lewat tombol Back (bfcache): halaman tampil tanpa hasil lama yang masih terbuka.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            hentikan();
            sembunyikan();
            kataTampil = null;
            window.bootstrap?.Offcanvas.getInstance(panel)?.hide();
        }
    });
}
