// Perilaku kerangka aplikasi: ciutkan sidebar laptop, laci menu, pintasan Ctrl K.

const akar = document.documentElement;
const KUNCI_MENU = 'smith.menu';

function perbaruiTombolCiut() {
    const ciut = akar.classList.contains('menu-ciut');
    document.querySelectorAll('[data-menu-ciut]').forEach((tombol) => {
        tombol.setAttribute('aria-expanded', String(!ciut));
    });
}

// Sidebar laptop: lebar 264px <-> rel 88px. Pilihan disimpan per perangkat.
document.addEventListener('click', (event) => {
    const tombol = event.target.closest('[data-menu-ciut]');
    if (!tombol) {
        return;
    }

    const ciut = tombol.dataset.menuCiut === 'ciutkan';
    akar.classList.toggle('menu-ciut', ciut);
    try {
        localStorage.setItem(KUNCI_MENU, ciut ? 'ciut' : 'lebar');
    } catch {
        // Penyimpanan tidak tersedia: pilihan hanya berlaku sampai halaman dimuat ulang.
    }
    perbaruiTombolCiut();

    // Fokus pindah ke tombol pasangannya yang sekarang terlihat.
    document.querySelector(`[data-menu-ciut="${ciut ? 'lebarkan' : 'ciutkan'}"]`)?.focus();
});

// Ctrl K (atau Cmd K) memusatkan kolom cari bila terlihat.
document.addEventListener('keydown', (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        const cari = document.getElementById('cari-global');
        if (cari && cari.offsetParent !== null) {
            event.preventDefault();
            cari.focus();
        }
    }
});

// Laci: fokus kembali ke tombol menu saat ditutup; tutup otomatis bila layar melebar ke laptop.
const laci = document.getElementById('laci-menu');
if (laci) {
    let pemicu = null;

    laci.addEventListener('show.bs.offcanvas', (event) => {
        pemicu = event.relatedTarget ?? document.activeElement;
    });
    laci.addEventListener('hidden.bs.offcanvas', () => {
        if (pemicu && pemicu.offsetParent !== null) {
            pemicu.focus();
        }
    });

    window.matchMedia('(min-width: 1180px)').addEventListener('change', (event) => {
        if (event.matches) {
            window.bootstrap?.Offcanvas.getInstance(laci)?.hide();
        }
    });
}

perbaruiTombolCiut();
