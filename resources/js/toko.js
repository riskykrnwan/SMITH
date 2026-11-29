// Halaman toko publik (docs/desain/layar/toko-online.md).
// Katalog: Tambah dan stepper per barang, cari, chip kategori, ringkasan di bilah bawah (HP) dan panel (laptop).
// Jumlah ada di input jumlah[id] milik x-stepper; harga dan stok diperiksa ulang server, angka di sini hanya pratinjau.
// Data pemesan: kolom alamat hanya tampil bila memilih Diantar.

const formatRupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
const rupiah = (n) => `Rp${formatRupiah.format(Math.round(n))}`;
const kecil = (t) => String(t || '').trim().toLocaleLowerCase('id');

const katalog = document.querySelector('[data-s-toko]');

if (katalog) {
    const kartu = [...katalog.querySelectorAll('[data-s-toko-barang]')];
    const cari = katalog.querySelector('[data-s-toko-cari]');
    const kosongCari = katalog.querySelector('[data-s-toko-kosong]');
    const panelDaftar = katalog.querySelector('[data-s-toko-panel-daftar]');
    const panelKosong = katalog.querySelector('[data-s-toko-panel-kosong]');
    let kategori = 'semua';

    const jumlahKartu = (el) => Number(el.querySelector('[data-s-stepper]').dataset.nilai) || 0;

    function aturJumlah(el, nilai) {
        const stepper = el.querySelector('[data-s-stepper]');
        const maks = Number(stepper.dataset.max ?? Infinity);
        const baru = Math.max(0, Math.min(nilai, maks));
        stepper.dataset.nilai = String(baru);
        stepper.querySelector('[data-s-stepper-angka]').textContent = String(baru);
        stepper.querySelector('[data-s-stepper-nilai]').value = String(baru);
        stepper.querySelector('[data-s-stepper-ubah="-1"]').setAttribute('aria-disabled', String(baru <= 0));
        stepper.querySelector('[data-s-stepper-ubah="1"]').setAttribute('aria-disabled', String(baru >= maks));
    }

    function tampilkan(el) {
        const n = jumlahKartu(el);
        el.classList.toggle('is-dipilih', n > 0);
        el.querySelector('[data-s-toko-tambah]').hidden = n > 0;
        el.querySelector('[data-s-stepper]').hidden = n < 1;
    }

    function ringkas() {
        let jumlah = 0;
        let total = 0;
        const baris = [];
        kartu.forEach((el) => {
            const n = jumlahKartu(el);
            if (n > 0) {
                jumlah += n;
                total += n * Number(el.dataset.harga);
                baris.push({ el, n });
            }
        });

        katalog.ownerDocument.querySelectorAll('[data-s-toko-jumlah]').forEach((x) => { x.textContent = String(jumlah); });
        katalog.ownerDocument.querySelectorAll('[data-s-toko-total]').forEach((x) => { x.textContent = rupiah(total); });
        katalog.ownerDocument.querySelectorAll('[data-s-toko-lanjut]').forEach((t) => {
            t.setAttribute('aria-disabled', String(jumlah === 0));
        });

        if (panelDaftar) {
            panelDaftar.replaceChildren(...baris.map(({ el, n }) => {
                const li = document.createElement('li');
                const ubin = document.createElement('span');
                ubin.className = 's-ubin-barang';
                if (el.dataset.gambar) {
                    const img = document.createElement('img');
                    img.src = el.dataset.gambar;
                    img.alt = el.dataset.nama;
                    img.width = 22;
                    img.height = 22;
                    ubin.append(img);
                }
                const teks = document.createElement('span');
                teks.className = 's-toko-panel__teks';
                const nama = document.createElement('b');
                nama.textContent = el.dataset.nama;
                const isi = document.createElement('span');
                isi.textContent = `${n} ${el.dataset.satuan}`;
                teks.append(nama, isi);
                const sub = document.createElement('b');
                sub.textContent = rupiah(n * Number(el.dataset.harga));
                li.append(ubin, teks, sub);
                return li;
            }));
            panelKosong.hidden = baris.length > 0;
        }
    }

    function saring() {
        const q = kecil(cari?.value);
        let tampil = 0;
        kartu.forEach((el) => {
            const cocok = (kategori === 'semua' || el.dataset.kategori === kategori) && (!q || kecil(el.dataset.nama).includes(q));
            el.hidden = !cocok;
            tampil += cocok ? 1 : 0;
        });
        if (kosongCari) {
            kosongCari.hidden = tampil > 0;
        }
    }

    katalog.addEventListener('click', (event) => {
        const tambah = event.target.closest('[data-s-toko-tambah]');
        if (!tambah) {
            return;
        }
        const el = tambah.closest('[data-s-toko-barang]');
        aturJumlah(el, 1);
        tampilkan(el);
        ringkas();
        el.querySelector('[data-s-stepper-ubah="1"]').focus();
    });

    // x-stepper (komponen.js) sudah memperbarui angka dan input; di sini kartu dan ringkasan.
    katalog.addEventListener('s-stepper:ubah', (event) => {
        const el = event.target.closest('[data-s-toko-barang]');
        if (!el) {
            return;
        }
        tampilkan(el);
        ringkas();
        if (event.detail.nilai < 1) {
            el.querySelector('[data-s-toko-tambah]').focus();
        }
    });

    katalog.addEventListener('s-chip:pilih', (event) => {
        kategori = String(event.detail.nilai);
        saring();
    });
    cari?.addEventListener('input', saring);
    cari?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });

    // "Lanjut pesan" nonaktif selama belum ada barang (server tetap menolak keranjang kosong).
    ringkas();
}

// ---------------------------------------------------------------- Data pemesan: alamat hanya untuk Diantar
const formPesan = document.querySelector('[data-s-toko-pesan]');

if (formPesan) {
    const alamat = formPesan.querySelector('[data-s-toko-alamat]');
    const aturAlamat = () => {
        const antar = formPesan.querySelector('input[name="cara_terima"]:checked')?.value === 'antar';
        alamat.hidden = !antar;
    };
    formPesan.addEventListener('change', (event) => {
        if (event.target.name === 'cara_terima') {
            aturAlamat();
            if (!alamat.hidden) {
                alamat.querySelector('textarea')?.focus();
            }
        }
    });
    aturAlamat();
}
