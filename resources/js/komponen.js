// Perilaku komponen Blade: combobox, penghitung jumlah, chip tunggal, dialog, keadaan memuat tombol kirim.
// Spesifikasi di docs/desain/komponen.md.

import { Modal } from 'bootstrap';
import { mulaiMuat } from './kerangka';

const kurangiGerak = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ---------------------------------------------------------------- Combobox (x-combobox)
// Pola ARIA 1.2 "combobox dengan daftar dan sorotan otomatis": fokus tetap di kolom ketik,
// pilihan yang disorot ditunjuk lewat aria-activedescendant.

let nomorOpsiBaru = 0;

function rapikan(teks, format) {
    const t = String(teks || '').trim().replace(/\s+/g, ' ');
    if (format === 'kecil') {
        return t.toLocaleLowerCase('id');
    }
    // Kalimat biasa: hanya huruf pertama kapital (kategori Catatan toko, mis. "Pesanan online").
    if (format === 'kalimat') {
        return t.charAt(0).toLocaleUpperCase('id') + t.slice(1);
    }
    // Huruf kapital di awal kata, sisanya dibiarkan seperti diketik.
    return t.replace(/(^|\s)(\S)/g, (_, spasi, huruf) => spasi + huruf.toLocaleUpperCase('id'));
}

const kecil = (t) => String(t || '').trim().replace(/\s+/g, ' ').toLocaleLowerCase('id');

// Dipasang sekali per elemen. Baris yang ditambah belakangan (mis. "Tambah baris" di Barang masuk)
// memanggil fungsi ini sendiri. Skrip lain bisa:
// - mengatur nilai lewat event "s-combobox:atur" dengan detail { nilai }; nilai yang tidak ada di daftar diabaikan;
// - mengganti daftar pilihan lewat event "s-combobox:opsi" dengan detail { opsi: [{ nilai, teks }] };
//   pilihan terpilih yang tidak ada di daftar baru dikosongkan.
export function pasangCombobox(el) {
    if (el.dataset.sComboboxSiap) {
        return;
    }
    el.dataset.sComboboxSiap = '1';

    const isian = el.querySelector('[data-s-combobox-isian]');
    const panah = el.querySelector('[data-s-combobox-panah]');
    const nilaiEl = el.querySelector('[data-s-combobox-nilai]');
    const wadah = el.querySelector('[data-s-combobox-wadah]');
    const daftar = el.querySelector('[data-s-combobox-daftar]');
    const grup = el.querySelector('[data-s-combobox-grup]');
    const kosong = el.querySelector('[data-s-combobox-kosong]');
    const tambahLi = el.querySelector('[data-s-combobox-tambah]');
    const tambahTeks = el.querySelector('[data-s-combobox-tambah-teks]');
    const ket = el.querySelector('[data-s-combobox-ket]');
    const status = el.querySelector('[data-s-combobox-status]');

    const format = el.dataset.format || 'judul';
    const bisaTambah = Boolean(tambahLi);
    const labelTambah = el.dataset.labelTambah || 'Tambah';

    let terbuka = false;
    let mengetik = false;
    let aktif = null;
    let teksTerpilih = isian.value;
    let waktuStatus = null;
    const teksKosong = kosong.textContent;

    const opsiBiasa = () => [...daftar.querySelectorAll('[role="option"]:not([data-s-combobox-tambah])')];
    const opsiTerlihat = () => [...daftar.querySelectorAll('[role="option"]:not([hidden])')];
    const teksOpsi = (li) => li.querySelector('.s-combo__opsi-teks').textContent.trim();
    const kueri = () => (mengetik ? kecil(isian.value) : '');

    function umumkan(pesan) {
        clearTimeout(waktuStatus);
        waktuStatus = setTimeout(() => {
            status.textContent = pesan;
        }, 250);
    }

    function setAktif(li, dariKeyboard = false) {
        if (aktif) {
            aktif.classList.remove('is-aktif');
            aktif.setAttribute('aria-selected', 'false');
        }
        aktif = li;
        wadah.dataset.navigasi = dariKeyboard ? 'keyboard' : '';
        if (li) {
            li.classList.add('is-aktif');
            li.setAttribute('aria-selected', 'true');
            isian.setAttribute('aria-activedescendant', li.id);
            li.scrollIntoView({ block: 'nearest' });
        } else {
            isian.removeAttribute('aria-activedescendant');
        }
    }

    // Saring pilihan dan tentukan baris yang dipilih Enter: cocok persis, pilihan pertama, atau "Tambah".
    function saring() {
        const q = kueri();
        let cocok = 0;
        let persis = null;
        opsiBiasa().forEach((li) => {
            const t = kecil(teksOpsi(li));
            const tampil = !q || t.includes(q);
            li.hidden = !tampil;
            if (tampil) {
                cocok += 1;
            }
            if (q && t === q) {
                persis = li;
            }
        });

        const tampilTambah = bisaTambah && q.length > 0 && !persis;
        if (tambahLi) {
            tambahLi.hidden = !tampilTambah;
            tambahTeks.textContent = `${labelTambah} "${rapikan(isian.value, format)}"`;
        }
        kosong.textContent = opsiBiasa().length === 0 && el.dataset.kosongTanpaOpsi ? el.dataset.kosongTanpaOpsi : teksKosong;
        kosong.hidden = cocok > 0;
        if (grup) {
            grup.hidden = Boolean(q) || cocok === 0;
        }

        if (q) {
            setAktif(persis || opsiTerlihat()[0] || null);
        } else if (aktif && aktif.hidden) {
            setAktif(null);
        }

        if (q) {
            if (cocok === 0 && tampilTambah) {
                umumkan(`Belum ada di daftar. Tekan Enter untuk ${labelTambah.toLocaleLowerCase('id')} "${rapikan(isian.value, format)}".`);
            } else if (cocok === 0) {
                umumkan('Tidak ada yang cocok.');
            } else {
                umumkan(`${cocok} pilihan cocok.`);
            }
        }
    }

    function posisikan() {
        wadah.classList.remove('s-combo__daftar--kanan');
        const kotak = wadah.getBoundingClientRect();
        if (kotak.right > document.documentElement.clientWidth - 8) {
            wadah.classList.add('s-combo__daftar--kanan');
        }
    }

    function buka() {
        if (terbuka) {
            return;
        }
        terbuka = true;
        wadah.hidden = false;
        isian.setAttribute('aria-expanded', 'true');
        panah.setAttribute('aria-expanded', 'true');
        saring();
        posisikan();
        daftar.querySelector('[data-terpilih]:not([hidden])')?.scrollIntoView({ block: 'nearest' });
    }

    function tutup({ kembalikan = true } = {}) {
        if (!terbuka) {
            return;
        }
        terbuka = false;
        mengetik = false;
        wadah.hidden = true;
        isian.setAttribute('aria-expanded', 'false');
        panah.setAttribute('aria-expanded', 'false');
        setAktif(null);
        if (kembalikan) {
            isian.value = teksTerpilih;
        }
    }

    function aturKeterangan(sesudahTambah) {
        if (!ket) {
            return;
        }
        const teks = sesudahTambah ? el.dataset.ketTambah : el.dataset.ketAwal;
        ket.textContent = teks || '';
        ket.hidden = !teks;
        ket.classList.toggle('s-field__ket--sukses', sesudahTambah);
    }

    function pilih(li, { sesudahTambah = false } = {}) {
        opsiBiasa().forEach((o) => o.removeAttribute('data-terpilih'));
        li.setAttribute('data-terpilih', '');
        teksTerpilih = teksOpsi(li);
        isian.value = teksTerpilih;
        const berubah = nilaiEl.value !== li.dataset.nilai;
        nilaiEl.value = li.dataset.nilai;
        aturKeterangan(sesudahTambah);
        tutup({ kembalikan: false });
        if (berubah) {
            nilaiEl.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function buatOpsi(nilai, teksOpsiBaru) {
        nomorOpsiBaru += 1;
        const li = document.createElement('li');
        li.id = `${isian.id}-baru-${nomorOpsiBaru}`;
        li.className = 's-combo__opsi';
        li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', 'false');
        li.dataset.nilai = String(nilai);
        const teks = document.createElement('span');
        teks.className = 's-combo__opsi-teks';
        teks.textContent = teksOpsiBaru;
        const centang = document.createElement('i');
        centang.className = 'ph-bold ph-check s-combo__centang';
        centang.setAttribute('aria-hidden', 'true');
        li.append(teks, centang);
        return li;
    }

    function tambah() {
        const nama = rapikan(isian.value, format);
        if (!nama) {
            return;
        }
        // Nama yang sudah ada (beda huruf besar-kecil saja) dipilih, bukan digandakan.
        const ada = opsiBiasa().find((li) => kecil(teksOpsi(li)) === kecil(nama));
        if (ada) {
            pilih(ada);
            return;
        }

        const li = buatOpsi(nama, nama);
        daftar.insertBefore(li, tambahLi);

        pilih(li, { sesudahTambah: true });
        umumkan(`"${nama}" ditambahkan dan dipilih.`);
        el.dispatchEvent(new CustomEvent('s-combobox:tambah', {
            bubbles: true,
            detail: { nama, jenis: el.dataset.tambah },
        }));
    }

    function jalankan(li) {
        if (li === tambahLi) {
            tambah();
        } else if (li) {
            pilih(li);
        }
    }

    function pindah(arah) {
        const daftarTerlihat = opsiTerlihat();
        if (!daftarTerlihat.length) {
            return;
        }
        const i = daftarTerlihat.indexOf(aktif);
        const n = daftarTerlihat.length;
        const berikut = i < 0 ? (arah > 0 ? 0 : n - 1) : (i + arah + n) % n;
        setAktif(daftarTerlihat[berikut], true);
    }

    isian.addEventListener('focus', buka);
    isian.addEventListener('click', buka);

    isian.addEventListener('input', () => {
        mengetik = true;
        if (!terbuka) {
            buka();
        }
        saring();
    });

    isian.addEventListener('keydown', (event) => {
        switch (event.key) {
            case 'ArrowDown':
            case 'ArrowUp': {
                event.preventDefault();
                const turun = event.key === 'ArrowDown';
                if (!terbuka) {
                    buka();
                    if (event.altKey) {
                        return;
                    }
                    const terpilih = daftar.querySelector('[data-terpilih]:not([hidden])');
                    if (terpilih) {
                        setAktif(terpilih, true);
                        return;
                    }
                }
                if (event.altKey && !turun) {
                    tutup();
                    return;
                }
                pindah(turun ? 1 : -1);
                break;
            }
            case 'Enter':
                if (!terbuka) {
                    return;
                }
                event.preventDefault();
                if (aktif) {
                    jalankan(aktif);
                } else {
                    tutup();
                }
                break;
            case 'Escape':
                if (terbuka) {
                    event.preventDefault();
                    event.stopPropagation(); // jangan ikut menutup dialog atau laci di sekitarnya
                    tutup();
                } else if (isian.value !== teksTerpilih) {
                    event.preventDefault();
                    isian.value = teksTerpilih;
                }
                break;
            case 'Tab':
                // Tab menerima pilihan yang disorot, tetapi tidak pernah menambah nilai baru tanpa Enter atau klik.
                if (terbuka && aktif && aktif !== tambahLi) {
                    pilih(aktif);
                } else {
                    tutup();
                }
                break;
            default:
        }
    });

    // Keluar dari combobox (klik di luar atau fokus pindah): teks yang cocok persis tetap dipilih,
    // selain itu kolom kembali ke pilihan terakhir.
    el.addEventListener('focusout', (event) => {
        if (el.contains(event.relatedTarget)) {
            return;
        }
        if (terbuka && mengetik) {
            const persis = opsiBiasa().find((li) => kecil(teksOpsi(li)) === kecil(isian.value));
            if (persis) {
                pilih(persis);
                return;
            }
        }
        tutup();
    });

    el.addEventListener('s-combobox:atur', (event) => {
        const nilai = String(event.detail?.nilai ?? '');
        const li = opsiBiasa().find((o) => o.dataset.nilai === nilai);
        if (li) {
            pilih(li);
        }
    });

    el.addEventListener('s-combobox:opsi', (event) => {
        const baru = Array.isArray(event.detail?.opsi) ? event.detail.opsi : [];
        tutup();
        opsiBiasa().forEach((li) => li.remove());
        let masih = null;
        baru.forEach(({ nilai, teks }) => {
            const li = buatOpsi(nilai, teks);
            if (li.dataset.nilai === nilaiEl.value) {
                li.setAttribute('data-terpilih', '');
                masih = li;
            }
            daftar.insertBefore(li, tambahLi);
        });

        if (masih) {
            teksTerpilih = teksOpsi(masih);
            isian.value = teksTerpilih;
        } else if (nilaiEl.value !== '') {
            nilaiEl.value = '';
            teksTerpilih = '';
            isian.value = '';
            aturKeterangan(false);
            nilaiEl.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });

    panah.addEventListener('mousedown', (event) => event.preventDefault());
    panah.addEventListener('click', () => {
        if (terbuka) {
            tutup();
        } else {
            isian.focus();
            buka();
        }
    });

    // Fokus tetap di kolom ketik saat daftar diklik.
    wadah.addEventListener('mousedown', (event) => event.preventDefault());
    daftar.addEventListener('click', (event) => {
        jalankan(event.target.closest('[role="option"]'));
    });
}

// ---------------------------------------------------------------- Penghitung jumlah (x-stepper)
const formatAngka = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 });

document.addEventListener('click', (event) => {
    const tombol = event.target.closest('[data-s-stepper-ubah]');
    if (!tombol || tombol.getAttribute('aria-disabled') === 'true') {
        return;
    }
    const el = tombol.closest('[data-s-stepper]');
    const angkaEl = el.querySelector('[data-s-stepper-angka]');
    const nilaiEl = el.querySelector('[data-s-stepper-nilai]');
    const min = Number(el.dataset.min ?? 0);
    const max = el.dataset.max !== undefined ? Number(el.dataset.max) : Infinity;
    const langkah = Number(el.dataset.langkah || 1);
    const sekarang = Number(el.dataset.nilai);

    let baru = sekarang + Number(tombol.dataset.sStepperUbah) * langkah;
    baru = Math.round(Math.min(max, Math.max(min, baru)) * 1000) / 1000;
    if (baru === sekarang) {
        return;
    }

    el.dataset.nilai = baru;
    angkaEl.textContent = formatAngka.format(baru);
    if (nilaiEl) {
        nilaiEl.value = baru;
        nilaiEl.dispatchEvent(new Event('change', { bubbles: true }));
    }
    el.querySelector('[data-s-stepper-ubah="-1"]').setAttribute('aria-disabled', String(baru <= min));
    el.querySelector('[data-s-stepper-ubah="1"]').setAttribute('aria-disabled', String(baru >= max));
    el.dispatchEvent(new CustomEvent('s-stepper:ubah', { bubbles: true, detail: { nilai: baru } }));
});

// ---------------------------------------------------------------- Chip tunggal (x-chip)
document.addEventListener('click', (event) => {
    const chip = event.target.closest('[data-s-chip-tunggal] button.s-chip');
    if (!chip || chip.getAttribute('aria-pressed') === 'true') {
        return;
    }
    const baris = chip.closest('[data-s-chip-tunggal]');
    baris.querySelectorAll('button.s-chip').forEach((c) => c.setAttribute('aria-pressed', String(c === chip)));
    baris.dispatchEvent(new CustomEvent('s-chip:pilih', { bubbles: true, detail: { nilai: chip.value } }));
});

// ---------------------------------------------------------------- Dialog (x-modal)
// Animasi centang diputar ulang tiap dialog dibuka; bila gerak dikurangi, langsung keadaan akhir.
document.addEventListener('show.bs.modal', (event) => {
    const svg = event.target.querySelector('[data-s-centang] svg');
    if (!svg || typeof svg.setCurrentTime !== 'function') {
        return;
    }
    if (kurangiGerak()) {
        svg.pauseAnimations();
        svg.setCurrentTime(10);
    } else {
        svg.setCurrentTime(0);
        svg.unpauseAnimations();
    }
});

// Tab dan Shift+Tab berputar di dalam dialog. Kunci fokus Bootstrap baru bekerja saat fokus masuk lagi
// ke dokumen, jadi tanpa ini Tab dari tombol terakhir sempat keluar ke bilah alamat peramban.
const SELEKTOR_FOKUS = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Tab') {
        return;
    }
    const dialog = document.querySelector('.s-dialog.show');
    if (!dialog) {
        return;
    }
    const bisaFokus = [...dialog.querySelectorAll(SELEKTOR_FOKUS)].filter((el) => el.offsetParent !== null);
    if (!bisaFokus.length) {
        return;
    }
    const pertama = bisaFokus[0];
    const terakhir = bisaFokus[bisaFokus.length - 1];
    const di = document.activeElement;
    if (event.shiftKey && (di === pertama || di === dialog)) {
        event.preventDefault();
        terakhir.focus();
    } else if (!event.shiftKey && di === terakhir) {
        event.preventDefault();
        pertama.focus();
    }
});

// ---------------------------------------------------------------- Kirim form: keadaan memuat
// Berlaku untuk semua form. Begitu form terkirim, tombol kirim langsung nonaktif (aria-disabled, supaya fokus
// dan nilai tombol tetap ikut terkirim), ikon diganti ikon putar, dan teks berganti mis. "Menyimpan…".
// Kiriman kedua dicegah. Bila halaman dikembalikan dari bfcache (tombol Back), tombol kembali normal.
// Pengecualian: form dengan target lain atau atribut data-s-unduh (jawaban berupa berkas, halaman tidak pindah).
// Teks memuat bisa diatur per tombol dengan data-teks-memuat="...".

const KATA_MEMUAT = [
    [/^simpan\b/i, 'Menyimpan'],
    [/^kirim\b/i, 'Mengirim'],
    [/^masuk\b/i, 'Masuk'],
    [/^keluar\b/i, 'Keluar'],
    [/^hapus\b/i, 'Menghapus'],
    [/^batalkan\b/i, 'Membatalkan'],
    [/^tambah\b/i, 'Menambah'],
    [/^ubah\b/i, 'Mengubah'],
    [/^catat\b/i, 'Mencatat'],
    [/^proses\b/i, 'Memproses'],
    [/^cari\b/i, 'Mencari'],
];

function teksMemuat(tombol) {
    if (tombol.dataset.teksMemuat) {
        return tombol.dataset.teksMemuat;
    }
    const teks = tombol.textContent.trim().replace(/\s+/g, ' ');
    if (!teks) {
        return '';
    }
    const cocok = KATA_MEMUAT.find(([pola]) => pola.test(teks));
    return `${cocok ? cocok[1] : teks}…`;
}

// Keadaan tombol sebelum dikirim, untuk dipulihkan.
const tombolAwal = new Map();

function tandaiMemuat(tombol, utama) {
    if (tombolAwal.has(tombol)) {
        return;
    }
    tombolAwal.set(tombol, {
        html: utama ? tombol.innerHTML : null,
        ariaDisabled: tombol.getAttribute('aria-disabled'),
    });
    tombol.setAttribute('aria-disabled', 'true');
    if (!utama) {
        return;
    }

    const teks = teksMemuat(tombol);
    const putar = document.createElement('span');
    putar.className = 's-putar';
    putar.setAttribute('aria-hidden', 'true');
    tombol.replaceChildren(putar);
    if (teks) {
        const label = document.createElement('span');
        label.textContent = teks;
        tombol.append(label);
    }
    tombol.classList.add('is-memuat');
}

function pulihkanTombol() {
    tombolAwal.forEach((awal, tombol) => {
        if (awal.html !== null) {
            tombol.innerHTML = awal.html;
        }
        if (awal.ariaDisabled === null) {
            tombol.removeAttribute('aria-disabled');
        } else {
            tombol.setAttribute('aria-disabled', awal.ariaDisabled);
        }
        tombol.classList.remove('is-memuat');
    });
    tombolAwal.clear();
    document.querySelectorAll('form[data-s-mengirim]').forEach((form) => form.removeAttribute('data-s-mengirim'));
}

// Didengar di dokumen (fase gelembung), jadi skrip layar yang membatalkan kiriman (mis. pesanan kosong)
// sudah berjalan lebih dulu.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.hasAttribute('data-s-mengirim')) {
        event.preventDefault();
        return;
    }
    if (event.defaultPrevented
        || form.method === 'dialog'
        || form.hasAttribute('data-s-unduh')
        || (form.target && form.target !== '_self')) {
        return;
    }

    form.setAttribute('data-s-mengirim', '');
    const tombolKirim = [...form.elements].filter((el) => el.type === 'submit');
    const utama = event.submitter && tombolKirim.includes(event.submitter) ? event.submitter : tombolKirim[0];
    // data-s-memuat-diam (mis. x-sakelar): tombol hanya dinonaktifkan, isinya tidak diganti ikon putar.
    tombolKirim.forEach((tombol) => tandaiMemuat(tombol, tombol === utama && !tombol.hasAttribute('data-s-memuat-diam')));
    mulaiMuat();
});

window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        pulihkanTombol();
    }
});

// ---------------------------------------------------------------- Kolom kata sandi (x-field sandi)
// "Tampilkan" mengubah kolom menjadi teks biasa dan tombol menjadi "Sembunyikan". Fokus tetap di tombol.
document.addEventListener('click', (event) => {
    const tombol = event.target.closest('[data-s-sandi]');
    if (!tombol) {
        return;
    }
    const kolom = document.getElementById(tombol.getAttribute('aria-controls'));
    if (!kolom) {
        return;
    }
    const tampil = kolom.type === 'password';
    kolom.type = tampil ? 'text' : 'password';
    tombol.querySelector('[data-s-sandi-teks]').textContent = tampil ? 'Sembunyikan' : 'Tampilkan';
});

// Sebelum form terkirim kata sandi selalu disembunyikan lagi, supaya peramban tidak menyimpannya sebagai teks biasa.
document.addEventListener('submit', (event) => {
    event.target.querySelectorAll('[data-s-sandi]').forEach((tombol) => {
        const kolom = document.getElementById(tombol.getAttribute('aria-controls'));
        if (kolom && kolom.type === 'text') {
            kolom.type = 'password';
            tombol.querySelector('[data-s-sandi-teks]').textContent = 'Tampilkan';
        }
    });
}, true);

// ---------------------------------------------------------------- Toast (x-toast)
// Hilang sendiri setelah 5 detik (memudar, atau langsung bila gerak dikurangi), atau lewat tombol tutup.
function tutupToast(toast) {
    if (!toast.isConnected) {
        return;
    }
    if (kurangiGerak()) {
        toast.remove();
        return;
    }
    toast.classList.add('is-tutup');
    toast.addEventListener('transitionend', () => toast.remove(), { once: true });
    window.setTimeout(() => toast.remove(), 400);
}

document.querySelectorAll('[data-s-toast]').forEach((toast) => {
    toast.querySelector('[data-s-toast-tutup]')?.addEventListener('click', () => tutupToast(toast));
    window.setTimeout(() => tutupToast(toast), 5000);
});

// ---------------------------------------------------------------- Fokus setelah dialog ditutup
// Tombol penutup dialog dengan data-s-sesi-fokus="#id" memindahkan fokus ke kolom itu (mis. "Masuk lagi" di halaman Masuk).
document.addEventListener('hidden.bs.modal', (event) => {
    const sasaran = event.target.dataset.sFokusSetelah;
    if (sasaran) {
        document.querySelector(sasaran)?.focus();
        delete event.target.dataset.sFokusSetelah;
    }
});

document.addEventListener('click', (event) => {
    const tombol = event.target.closest('[data-s-sesi-fokus]');
    const dialog = tombol?.closest('.modal');
    if (dialog) {
        dialog.dataset.sFokusSetelah = tombol.dataset.sSesiFokus;
    }
});

// ---------------------------------------------------------------- Pasang
document.querySelectorAll('[data-s-combobox]').forEach(pasangCombobox);

document.querySelectorAll('[data-s-modal-buka]').forEach((dialog) => {
    Modal.getOrCreateInstance(dialog).show();
});
