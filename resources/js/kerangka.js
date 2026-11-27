// Perilaku kerangka aplikasi: ciutkan sidebar laptop, laci menu, pintasan Ctrl K,
// dan respon navigasi (item menu langsung aktif, bilah muat, perpindahan halaman).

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

// ---------------------------------------------------------------- Respon navigasi
// Halaman tetap dimuat penuh oleh peramban (bukan SPA). Skrip ini hanya memberi tanda segera:
// item menu yang diklik langsung tampil aktif, dan bilah muat hijau muncul bila pemuatan lebih dari 150 ms.
// Perpindahan halaman memudar lewat CSS (@view-transition di _gerak.scss).

const bilahMuat = document.querySelector('[data-s-muat]');
const JEDA_MUAT = 150;
const BATAS_MUAT = 20000; // mis. unduhan berkas yang tidak berpindah halaman: bilah disembunyikan lagi
let waktuMuat = null;
let waktuBatas = null;

export function hentikanMuat() {
    clearTimeout(waktuMuat);
    clearTimeout(waktuBatas);
    bilahMuat?.classList.remove('is-tampil', 'is-jalan');
}

export function mulaiMuat() {
    if (!bilahMuat) {
        return;
    }
    hentikanMuat();
    waktuMuat = setTimeout(() => {
        bilahMuat.classList.add('is-tampil');
        void bilahMuat.offsetWidth; // mulai dari nol supaya transisi lebar berjalan
        bilahMuat.classList.add('is-jalan');
    }, JEDA_MUAT);
    waktuBatas = setTimeout(hentikanMuat, BATAS_MUAT);
}

// Keadaan item menu sebelum diklik, untuk dipulihkan bila halaman dikembalikan dari bfcache.
const menuAwal = new Map();

function tandaiMenu(tautan) {
    const tujuan = new URL(tautan.href);
    document.querySelectorAll('.s-nav__item').forEach((item) => {
        if (!menuAwal.has(item)) {
            menuAwal.set(item, item.classList.contains('is-aktif'));
        }
        const url = new URL(item.href);
        item.classList.toggle('is-aktif', url.origin === tujuan.origin && url.pathname === tujuan.pathname);
    });
}

// Tautan yang membuat peramban berpindah halaman di tab ini.
function tautanPindah(event) {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return null;
    }
    const tautan = event.target.closest('a[href]');
    if (!tautan
        || tautan.hasAttribute('download')
        || tautan.hasAttribute('data-bs-toggle')
        || tautan.hasAttribute('data-s-unduh')
        || (tautan.target && tautan.target !== '_self')) {
        return null;
    }
    const url = new URL(tautan.href, window.location.href);
    if (url.origin !== window.location.origin || !/^https?:$/.test(url.protocol)) {
        return null;
    }
    // Lompat ke jangkar di halaman yang sama tidak memuat ulang.
    const sini = new URL(window.location.href);
    if (url.hash && url.pathname === sini.pathname && url.search === sini.search) {
        return null;
    }
    return tautan;
}

// Didengar di fase gelembung: skrip layar yang menangani klik sendiri (mis. saring Sisa stok) memanggil
// preventDefault lebih dulu, sehingga tidak dianggap berpindah halaman.
document.addEventListener('click', (event) => {
    const tautan = tautanPindah(event);
    if (!tautan) {
        return;
    }
    if (tautan.classList.contains('s-nav__item')) {
        tandaiMenu(tautan);
    }
    mulaiMuat();
});

// Kembali lewat tombol Back (bfcache): halaman lama muncul apa adanya, jadi tanda memuat dibersihkan.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }
    hentikanMuat();
    menuAwal.forEach((aktif, item) => item.classList.toggle('is-aktif', aktif));
    menuAwal.clear();
});
