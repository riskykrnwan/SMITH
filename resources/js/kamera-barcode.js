// Kamera sebagai pemindai barcode di Catat jual (tahap 6, docs/desain/layar/jual.md "Barcode kamera").
// - BarcodeDetector bawaan peramban bila ada; bila tidak (mis. Chrome di Windows), ZXing (@zxing/browser) yang dimuat
//   dengan import dinamis hanya saat dialog dibuka, jadi tidak menambah berat halaman lain.
// - Kode terbaca diteruskan ke fungsi yang sama dengan pemindai USB (jual.js). Kamera tetap terbuka untuk barang
//   berikutnya. Kode yang sama baru dihitung lagi setelah 1,5 detik tidak terlihat kamera, jadi barang yang ditahan
//   di depan kamera tidak terhitung berulang; barang kedua yang sama dihitung setelah barang pertama disingkirkan.
// - Kamera selalu dimatikan saat dialog ditutup, halaman berpindah, atau tab tersembunyi.

const JEDA_KODE_SAMA = 1500;
const KUNCI_BIP = 'warungkita.bip';
const FORMAT = ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'itf', 'qr_code'];

function bacaBip() {
    try {
        return localStorage.getItem(KUNCI_BIP) !== 'mati';
    } catch {
        return true;
    }
}

function simpanBip(nyala) {
    try {
        localStorage.setItem(KUNCI_BIP, nyala ? 'nyala' : 'mati');
    } catch {
        // Penyimpanan tidak tersedia: pilihan berlaku sampai halaman ditutup.
    }
}

function pesanGalat(galat) {
    switch (galat?.name) {
        case 'NotAllowedError':
        case 'SecurityError':
            return 'Izin kamera ditolak. Izinkan kamera untuk halaman ini di pengaturan peramban, lalu buka lagi.';
        case 'NotFoundError':
        case 'OverconstrainedError':
        case 'DevicesNotFoundError':
            return 'Kamera tidak ditemukan di perangkat ini. Pakai pemindai USB atau ketik kode di kolom cari.';
        case 'NotReadableError':
        case 'TrackStartError':
            return 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi itu, lalu buka lagi.';
        default:
            return 'Kamera tidak bisa dibuka. Coba lagi, atau ketik kode di kolom cari.';
    }
}

/**
 * @param {HTMLElement} dialog  modal #dialog-kamera
 * @param {(kode: string) => ({ pesan: string } | null)} tambah  menambah barang ke pesanan; null bila kode belum terdaftar
 */
export function pasangKamera(dialog, tambah) {
    const video = dialog.querySelector('[data-s-kamera-video]');
    const status = dialog.querySelector('[data-s-kamera-status]');
    const galatEl = dialog.querySelector('[data-s-kamera-galat]');
    const bip = dialog.querySelector('[data-s-kamera-bip]');

    let aliran = null;
    let hentikanPindai = null;
    let terbuka = false;
    let terakhir = { kode: '', waktu: 0 };
    let audio = null;

    bip.checked = bacaBip();
    bip.addEventListener('change', () => simpanBip(bip.checked));

    function tampilStatus(teks, jenis = '') {
        status.textContent = teks;
        status.dataset.jenis = jenis;
    }

    function tampilGalat(teks) {
        galatEl.querySelector('[data-s-kamera-galat-teks]').textContent = teks;
        galatEl.hidden = !teks;
        video.hidden = Boolean(teks);
        if (teks) {
            tampilStatus('');
        }
    }

    function bunyi() {
        if (!bip.checked || !audio) {
            return;
        }
        try {
            const osc = audio.createOscillator();
            const gain = audio.createGain();
            osc.frequency.value = 1800;
            gain.gain.value = 0.08;
            osc.connect(gain).connect(audio.destination);
            osc.start();
            osc.stop(audio.currentTime + 0.08);
        } catch {
            // Tanpa bunyi bila Web Audio tidak tersedia.
        }
    }

    function terbaca(kodeMentah) {
        const kode = String(kodeMentah || '').trim();
        const kini = Date.now();
        if (!kode) {
            return;
        }
        // Jeda dihitung dari saat kode itu terakhir terlihat, bukan terakhir dihitung.
        const masihTerlihat = kode === terakhir.kode && kini - terakhir.waktu < JEDA_KODE_SAMA;
        terakhir = { kode, waktu: kini };
        if (masihTerlihat) {
            return;
        }
        const hasil = tambah(kode);
        if (hasil) {
            tampilStatus(hasil.pesan, 'ok');
            bunyi();
        } else {
            tampilStatus(`Kode ${kode} belum terdaftar. Tambahkan kodenya di Data barang.`, 'warn');
        }
    }

    function matikan() {
        hentikanPindai?.();
        hentikanPindai = null;
        aliran?.getTracks().forEach((t) => t.stop());
        aliran = null;
        video.srcObject = null;
    }

    async function pindaiDenganDetektor() {
        if (!('BarcodeDetector' in window)) {
            return false;
        }
        try {
            const didukung = await window.BarcodeDetector.getSupportedFormats();
            const formats = FORMAT.filter((f) => didukung.includes(f));
            if (formats.length === 0) {
                return false;
            }
            const detektor = new window.BarcodeDetector({ formats });
            let jalan = true;
            const putar = async () => {
                if (!jalan) {
                    return;
                }
                try {
                    const hasil = await detektor.detect(video);
                    if (hasil[0]) {
                        terbaca(hasil[0].rawValue);
                    }
                } catch {
                    // Bingkai belum siap: coba lagi.
                }
                window.setTimeout(putar, 150);
            };
            putar();
            hentikanPindai = () => { jalan = false; };
            return true;
        } catch {
            return false;
        }
    }

    async function pindaiDenganZxing() {
        tampilStatus('Menyiapkan pemindai...');
        const { BrowserMultiFormatReader } = await import('@zxing/browser');
        if (!terbuka) {
            return;
        }
        const pembaca = new BrowserMultiFormatReader(undefined, { delayBetweenScanAttempts: 150 });
        const kontrol = await pembaca.decodeFromVideoElement(video, (hasil) => {
            if (hasil) {
                terbaca(hasil.getText());
            }
        });
        hentikanPindai = () => kontrol.stop();
    }

    async function mulai() {
        tampilGalat('');
        if (!window.isSecureContext) {
            tampilGalat('Kamera hanya bisa dipakai di alamat HTTPS atau localhost.');
            return;
        }
        if (!navigator.mediaDevices?.getUserMedia) {
            tampilGalat('Peramban ini tidak mendukung kamera. Pakai pemindai USB atau ketik kode di kolom cari.');
            return;
        }

        tampilStatus('Membuka kamera...');
        try {
            const baru = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: { ideal: 'environment' } } });
            if (!terbuka) {
                baru.getTracks().forEach((t) => t.stop());
                return;
            }
            aliran = baru;
            video.srcObject = aliran;
            await video.play().catch(() => {});
            if (!(await pindaiDenganDetektor())) {
                await pindaiDenganZxing();
            }
            // Dialog ditutup selagi pemindai disiapkan: hentikan pemindai yang baru terpasang.
            if (!terbuka) {
                matikan();
                return;
            }
            // Jangan menimpa kabar barang yang sudah terbaca selama pemindai disiapkan.
            if (terbuka && !status.dataset.jenis) {
                tampilStatus('Arahkan kamera ke barcode barang.');
            }
        } catch (galat) {
            matikan();
            tampilGalat(pesanGalat(galat));
        }
    }

    dialog.addEventListener('show.bs.modal', () => {
        terbuka = true;
        terakhir = { kode: '', waktu: 0 };
        tampilStatus('Membuka kamera...');
        // AudioContext dibuat saat pengguna mengetuk tombol kamera (gerak pengguna), supaya bip boleh berbunyi.
        try {
            audio ??= new (window.AudioContext || window.webkitAudioContext)();
            audio.resume?.();
        } catch {
            audio = null;
        }
    });
    dialog.addEventListener('shown.bs.modal', mulai);
    dialog.addEventListener('hidden.bs.modal', () => {
        terbuka = false;
        matikan();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            matikan();
        } else if (terbuka && !aliran) {
            mulai();
        }
    });
    window.addEventListener('pagehide', () => {
        terbuka = false;
        matikan();
    });
}
