// Catat jual (docs/desain/layar/jual.md): susun pesanan dari kartu barang, saring katalog, simpan lewat dialog Bayar.
// Server menghitung ulang harga dan total saat menyimpan; angka di sini hanya tampilan.

import { Modal } from 'bootstrap';
import { pasangKamera } from './kamera-barcode';

const akar = document.querySelector('[data-s-jual]');

if (akar) {
    const form = akar.querySelector('[data-s-keranjang]');
    const daftar = form.querySelector('[data-s-keranjang-daftar]');
    const kosong = form.querySelector('[data-s-keranjang-kosong]');
    const templat = form.querySelector('[data-s-keranjang-templat]');
    const isian = form.querySelector('[data-s-keranjang-isian]');
    const status = form.querySelector('[data-s-keranjang-status]');
    const tombolKosongkan = form.querySelector('[data-s-keranjang-kosongkan]');
    const cari = akar.querySelector('[data-s-jual-cari]');
    const takCocok = akar.querySelector('[data-s-jual-tak-cocok]');
    const semua = (sel) => document.querySelectorAll(sel);
    const dialogBayar = document.getElementById('dialog-bayar');

    const rupiah = (n) => `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(n))}`;
    const angka = (n) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(n);
    const bulat3 = (n) => Math.round(n * 1000) / 1000;

    // Data barang dari kartu.
    const barang = new Map();
    akar.querySelectorAll('[data-s-produk]').forEach((kartu) => {
        barang.set(kartu.dataset.sProduk, {
            kartu,
            nama: kartu.dataset.nama,
            harga: Number(kartu.dataset.harga),
            satuan: kartu.dataset.satuan,
            gambar: kartu.dataset.gambar,
            kategori: kartu.dataset.kategori,
            barcode: (kartu.dataset.barcode || '').toLowerCase(),
        });
    });

    /** id barang => jumlah, urut sesuai waktu ditambahkan. */
    const pesanan = new Map();
    const baris = new Map();

    function umumkan(teks) {
        status.textContent = '';
        window.setTimeout(() => { status.textContent = teks; }, 50);
    }

    function buatBaris(id) {
        const b = barang.get(id);
        const li = templat.content.firstElementChild.cloneNode(true);
        li.dataset.barangId = id;
        const ubin = li.querySelector('[data-gambar]');
        if (b.gambar) {
            const img = document.createElement('img');
            img.src = b.gambar;
            img.alt = b.nama;
            img.width = 28;
            img.height = 28;
            ubin.append(img);
        } else {
            ubin.innerHTML = '<i class="ph-duotone ph-package" aria-hidden="true"></i>';
        }
        li.querySelector('[data-nama]').textContent = b.nama;
        li.querySelector('[data-harga]').textContent = `${rupiah(b.harga)} / ${b.satuan}`;
        const nama = b.nama.toLocaleLowerCase('id');
        const stepper = li.querySelector('[data-s-stepper]');
        stepper.setAttribute('aria-label', `Jumlah ${nama}`);
        stepper.querySelector('[data-s-stepper-ubah="-1"]').setAttribute('aria-label', `Kurangi ${nama}`);
        stepper.querySelector('[data-s-stepper-ubah="1"]').setAttribute('aria-label', `Tambah ${nama}`);
        daftar.append(li);
        baris.set(id, li);
        return li;
    }

    function gambar() {
        let jumlahSemua = 0;
        let total = 0;

        // Baris pesanan: buat, perbarui, atau hapus.
        baris.forEach((li, id) => {
            if (!pesanan.has(id)) {
                li.remove();
                baris.delete(id);
            }
        });
        pesanan.forEach((jumlah, id) => {
            const b = barang.get(id);
            const li = baris.get(id) || buatBaris(id);
            const subtotal = jumlah * b.harga;
            jumlahSemua += jumlah;
            total += subtotal;
            li.querySelector('[data-subtotal]').textContent = rupiah(subtotal);
            const stepper = li.querySelector('[data-s-stepper]');
            stepper.dataset.nilai = jumlah;
            stepper.querySelector('[data-s-stepper-angka]').textContent = angka(jumlah);
            stepper.querySelector('[data-s-stepper-ubah="-1"]').setAttribute('aria-disabled', 'false');
        });

        // Kartu barang: terpilih dan lingkaran jumlah.
        barang.forEach((b, id) => {
            const jumlah = pesanan.get(id) || 0;
            b.kartu.classList.toggle('is-terpilih', jumlah > 0);
            const bulatan = b.kartu.querySelector('[data-s-produk-jumlah]');
            bulatan.hidden = jumlah === 0;
            bulatan.textContent = angka(jumlah);
            b.kartu.querySelector('[data-s-produk-dipesan]').textContent = jumlah > 0 ? `, ${angka(jumlah)} di pesanan` : '';
        });

        const ada = pesanan.size > 0;
        daftar.hidden = !ada;
        kosong.hidden = ada;
        tombolKosongkan.hidden = !ada;
        semua('[data-s-keranjang-hitung]').forEach((el) => {
            el.textContent = ada ? `${angka(bulat3(jumlahSemua))} barang` : 'Belum ada barang';
        });
        semua('[data-s-keranjang-total]').forEach((el) => { el.textContent = rupiah(total); });
        // Dialog Bayar memakai total yang sama (pratinjau; server menghitung ulang).
        if (dialogBayar) {
            dialogBayar.dataset.total = String(Math.round(total));
            dialogBayar.dispatchEvent(new CustomEvent('s-bayar:perbarui'));
        }
        semua('[data-s-keranjang-simpan]').forEach((el) => { el.disabled = !ada; });

        // Isian yang dikirim ke server.
        isian.replaceChildren();
        let i = 0;
        pesanan.forEach((jumlah, id) => {
            for (const [kunci, nilai] of [['barang_id', id], ['jumlah', bulat3(jumlah)]]) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `item[${i}][${kunci}]`;
                input.value = nilai;
                isian.append(input);
            }
            i += 1;
        });
    }

    function atur(id, jumlah) {
        if (!barang.has(id)) {
            return;
        }
        if (jumlah > 0) {
            pesanan.set(id, bulat3(jumlah));
        } else {
            pesanan.delete(id);
        }
        gambar();
    }

    function kosongkan() {
        pesanan.clear();
        gambar();
    }

    // Ketuk kartu: jumlah +1.
    akar.addEventListener('click', (event) => {
        const kartu = event.target.closest('[data-s-produk]');
        if (!kartu) {
            return;
        }
        const id = kartu.dataset.sProduk;
        atur(id, (pesanan.get(id) || 0) + 1);
        umumkan(`${barang.get(id).nama} ditambahkan, ${angka(pesanan.get(id))} di pesanan.`);
    });

    // Penghitung di baris pesanan. Mencapai 0 menghapus baris; fokus pindah ke baris berikutnya atau judul.
    daftar.addEventListener('s-stepper:ubah', (event) => {
        const li = event.target.closest('[data-barang-id]');
        const id = li.dataset.barangId;
        const nilai = event.detail.nilai;
        if (nilai > 0) {
            atur(id, nilai);
            return;
        }
        const tetangga = li.nextElementSibling || li.previousElementSibling;
        atur(id, 0);
        umumkan(`${barang.get(id).nama} dihapus dari pesanan.`);
        (tetangga?.querySelector('[data-s-stepper-ubah="-1"]') || cari)?.focus();
    });

    tombolKosongkan.addEventListener('click', () => {
        kosongkan();
        umumkan('Pesanan dikosongkan.');
        cari?.focus();
    });

    // Saring katalog: chip kategori dan kolom cari (nama atau kode barcode).
    let kategori = '';
    function saring() {
        const q = (cari?.value || '').trim().toLocaleLowerCase('id');
        let tampil = 0;
        barang.forEach((b) => {
            const cocok = (!kategori || b.kategori === kategori)
                && (!q || b.nama.toLocaleLowerCase('id').includes(q) || (b.barcode && b.barcode.includes(q)));
            b.kartu.hidden = !cocok;
            tampil += cocok ? 1 : 0;
        });
        if (takCocok) {
            takCocok.hidden = tampil > 0;
        }
    }

    akar.querySelector('[data-s-jual-kategori]')?.addEventListener('s-chip:pilih', (event) => {
        kategori = event.detail.nilai;
        saring();
    });

    /**
     * Kode barcode yang cocok persis dengan barang di kasir: tambah 1 ke pesanan. Dipakai pemindai USB (kolom cari)
     * dan kamera (kamera-barcode.js). Mengembalikan barang yang ditambahkan, atau null bila kode belum terdaftar.
     */
    function tambahDariBarcode(kodeMentah) {
        const kode = String(kodeMentah || '').trim().toLowerCase();
        const hit = kode ? [...barang.entries()].find(([, b]) => b.barcode && b.barcode === kode) : null;
        if (!hit) {
            return null;
        }
        atur(hit[0], (pesanan.get(hit[0]) || 0) + 1);
        const pesan = `${hit[1].nama} ditambahkan, ${angka(pesanan.get(hit[0]))} di pesanan.`;
        umumkan(pesan);
        return { nama: hit[1].nama, jumlah: pesanan.get(hit[0]), pesan };
    }

    // Pemindai barcode mengetik kode lalu Enter: kode yang cocok persis langsung masuk pesanan.
    cari?.addEventListener('input', saring);
    cari?.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') {
            return;
        }
        event.preventDefault();
        if (tambahDariBarcode(cari.value)) {
            cari.value = '';
            saring();
        }
    });

    // Kamera sebagai pemindai (tahap 6): kode yang terbaca masuk lewat fungsi yang sama.
    const dialogKamera = document.getElementById('dialog-kamera');
    if (dialogKamera) {
        pasangKamera(dialogKamera, tambahDariBarcode);
    }

    // "Simpan penjualan" membuka dialog Bayar dulu. Yang benar-benar mengirim: tombol simpan di dialog Bayar dan
    // "Tetap catat" (peringatan stok kurang, isian Bayar ikut terkirim lewat atribut form).
    // Pesanan kosong tidak dikirim. Simpan ganda dan keadaan memuat tombol diurus komponen.js untuk semua form.
    form.addEventListener('submit', (event) => {
        if (pesanan.size === 0) {
            event.preventDefault();
            return;
        }
        const tombol = event.submitter;
        const dariBayar = tombol?.hasAttribute('data-s-bayar-kirim') || tombol?.name === 'tetap_catat';
        if (dialogBayar && !dariBayar) {
            event.preventDefault();
            Modal.getOrCreateInstance(dialogBayar).show();
        }
    });

    // Setelah "Penjualan disimpan" ditutup (Catat penjualan baru, Esc, atau klik di luar), pesanan dikosongkan
    // supaya penjualan yang sama tidak tersimpan dua kali.
    document.querySelector('[data-s-jual-disimpan]')?.addEventListener('hidden.bs.modal', () => {
        kosongkan();
        cari?.focus();
    });

    // Isi awal: setelah galat validasi, peringatan stok, atau penjualan disimpan.
    try {
        JSON.parse(form.dataset.awal || '[]').forEach((b) => {
            if (barang.has(String(b.id)) && b.jumlah > 0) {
                pesanan.set(String(b.id), bulat3(Number(b.jumlah)));
            }
        });
    } catch {
        // Data awal rusak: mulai dari pesanan kosong.
    }
    gambar();
}
