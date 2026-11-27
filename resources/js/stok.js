// Sisa stok (docs/desain/layar/stok.md): saring "Semua" / "Perlu dipesan" tanpa memuat ulang halaman.
// Tautan segmen dan kapsul tetap berfungsi tanpa skrip (server menyaring lewat ?saring=pesan).

const akar = document.querySelector('[data-s-stok]');

if (akar) {
    const segmen = akar.querySelector('[data-s-stok-segmen]');
    const kosong = akar.querySelector('[data-s-stok-kosong]');

    function saring(nilai) {
        let tampil = 0;
        akar.querySelectorAll('[data-perlu-pesan]').forEach((el) => {
            const cocok = nilai === 'semua' || el.dataset.perluPesan === '1';
            el.hidden = !cocok;
            if (cocok && el.tagName === 'TR') {
                tampil += 1;
            }
        });
        if (kosong) {
            kosong.hidden = tampil > 0;
        }

        segmen?.querySelectorAll('a').forEach((a) => {
            const aktif = new URL(a.href).searchParams.get('saring') === (nilai === 'pesan' ? 'pesan' : null);
            if (aktif) {
                a.setAttribute('aria-current', 'page');
            } else {
                a.removeAttribute('aria-current');
            }
        });

        const url = new URL(window.location.href);
        if (nilai === 'pesan') {
            url.searchParams.set('saring', 'pesan');
        } else {
            url.searchParams.delete('saring');
        }
        window.history.replaceState(null, '', url);
        akar.dataset.saring = nilai;
    }

    akar.addEventListener('click', (event) => {
        const tautan = event.target.closest('[data-s-stok-segmen] a, [data-s-stok-saring]');
        if (!tautan || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }
        event.preventDefault();
        const nilai = new URL(tautan.href).searchParams.get('saring') === 'pesan' ? 'pesan' : 'semua';
        saring(nilai);

        // Kapsul di kartu kondisi: bawa daftar ke layar dan fokus ke tab yang aktif.
        if (tautan.matches('[data-s-stok-saring]')) {
            const aktif = segmen?.querySelector('[aria-current="page"]');
            aktif?.scrollIntoView({ block: 'nearest', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            aktif?.focus({ preventScroll: true });
        }
    });
}
