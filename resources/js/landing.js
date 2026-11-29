// Halaman depan (docs/desain/layar/landing.md). Satu-satunya gerak yang tidak dipicu pengguna ada di ilustrasi pasar
// (SMIL di dalam SVG, sekali putar saat dimuat: truk masuk, lencana "Stok +10 dus", layar HP berkedip).
// Bila pengguna meminta gerak dikurangi, ilustrasi langsung ditampilkan di keadaan akhir.

const pasar = document.querySelector('[data-s-landing-pasar] svg');

if (pasar && typeof pasar.setCurrentTime === 'function'
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    pasar.pauseAnimations();
    pasar.setCurrentTime(10);
}
