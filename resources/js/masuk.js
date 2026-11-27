// Barang masuk (docs/desain/layar/barang-masuk.md): tambah dan hapus baris, satuan bawaan dari barang,
// kalimat "Stok bertambah ...", subtotal, dan Ringkasan. Server tetap menghitung ulang dan memvalidasi
// semuanya (SimpanBarangMasukRequest, StokService); skrip ini hanya pratinjau.

import { pasangCombobox } from './komponen';

const akar = document.querySelector('[data-s-masuk]');

if (akar) {
    const form = akar.querySelector('[data-s-masuk-form]');
    const daftar = akar.querySelector('[data-s-masuk-daftar]');
    const templat = akar.querySelector('[data-s-masuk-templat]');
    const kosong = akar.querySelector('[data-s-masuk-kosong]');
    const status = akar.querySelector('[data-s-masuk-status]');
    const ringkas = akar.querySelector('[data-s-masuk-ringkas]');
    const ringkasKosong = akar.querySelector('[data-s-masuk-ringkas-kosong]');
    const totalEl = akar.querySelector('[data-s-masuk-total]');
    const tombolTambah = akar.querySelector('[data-s-masuk-tambah]');

    let dataBarang = {};
    try {
        dataBarang = JSON.parse(akar.querySelector('[data-s-masuk-barang-data]')?.textContent || '{}');
    } catch {
        dataBarang = {};
    }

    const formatRupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const formatAngka = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 });
    const rupiah = (n) => `Rp${formatRupiah.format(Math.round(n))}`;
    const angka = (n) => formatAngka.format(n);
    const kecil = (t) => String(t || '').trim().replace(/\s+/g, ' ').toLocaleLowerCase('id');

    // "1,5" atau "1.5" jadi 1.5. Kosong atau tidak sah jadi null.
    function bacaJumlah(teks) {
        const t = String(teks || '').replace(/\s/g, '').replace(',', '.');
        if (!/^\d+(\.\d{1,3})?$/.test(t)) {
            return null;
        }
        return Number(t);
    }

    // "Rp195.000", "195.000", atau "195000" jadi 195000. Kosong jadi null.
    function bacaHarga(teks) {
        const t = String(teks || '').replace(/^\s*rp/i, '').replace(/[.\s]/g, '');
        if (!/^\d+$/.test(t)) {
            return null;
        }
        return Number(t);
    }

    // Atribut data-s-masuk-* menempel di kolom isian (x-field dan x-combobox meneruskannya ke input).
    function bagian(baris) {
        const barangEl = baris.querySelector('[data-s-masuk-barang]').closest('[data-s-combobox]');
        const satuanEl = baris.querySelector('[data-s-masuk-satuan]').closest('[data-s-combobox]');
        const hargaEl = baris.querySelector('[data-s-masuk-harga]');
        return {
            barangEl,
            satuanEl,
            barangId: barangEl.querySelector('[data-s-combobox-nilai]').value,
            satuanNilai: satuanEl.querySelector('[data-s-combobox-nilai]').value,
            satuanTeks: satuanEl.querySelector('[data-s-combobox-isian]').value,
            jumlahEl: baris.querySelector('[data-s-masuk-jumlah]'),
            hargaEl,
            hargaLabel: baris.querySelector(`label[for="${hargaEl.id}"]`),
            stokEl: baris.querySelector('[data-s-masuk-stok]'),
            stokTeks: baris.querySelector('[data-s-masuk-stok-teks]'),
            stokIkon: baris.querySelector('[data-s-masuk-stok] i'),
            subtotalEl: baris.querySelector('[data-s-masuk-subtotal]'),
            hapus: baris.querySelector('[data-s-masuk-hapus]'),
        };
    }

    // Nama satuan terpilih: teks kolom combobox (pilihan lama ditampilkan dengan namanya).
    function namaSatuan(b) {
        return b.satuanNilai ? kecil(b.satuanTeks) : '';
    }

    // Faktor ke satuan jual: isi per satuan beli, 1 untuk satuan jual, null bila tidak bisa diubah.
    function faktor(barang, b) {
        const nama = namaSatuan(b);
        if (String(b.satuanNilai) === String(barang.beli.id) || nama === kecil(barang.beli.nama)) {
            return barang.isi;
        }
        if (String(b.satuanNilai) === String(barang.jual.id) || nama === kecil(barang.jual.nama)) {
            return 1;
        }
        return null;
    }

    function aturTeksStok(b, teks, galat) {
        b.stokTeks.textContent = teks;
        b.stokEl.classList.toggle('s-masuk__tambah--galat', galat);
        b.stokIkon.className = galat ? 'ph-duotone ph-warning' : 'ph-bold ph-plus';
    }

    // Hitung satu baris. Mengembalikan isi Ringkasan untuk baris itu (atau null).
    function hitungBaris(baris) {
        const b = bagian(baris);
        const barang = dataBarang[b.barangId];
        const satuan = namaSatuan(b);
        const jumlah = bacaJumlah(b.jumlahEl.value);
        const harga = bacaHarga(b.hargaEl.value);
        const subtotal = jumlah !== null && harga !== null ? Math.round(jumlah * harga) : 0;

        b.hargaLabel.textContent = satuan ? `Harga per ${satuan}` : 'Harga per satuan';

        // Galat satuan dari server: setelah barang dan satuan terpilih, kalimat di dasar baris yang
        // menjelaskan keadaan terkini, jadi salinan sempit di bawah kolom Satuan disembunyikan.
        const galatSatuan = b.satuanEl.querySelector('.s-field__galat');
        if (galatSatuan) {
            galatSatuan.hidden = Boolean(barang && satuan);
        }
        b.subtotalEl.textContent = rupiah(subtotal);

        if (!barang) {
            aturTeksStok(b, 'Pilih barang untuk melihat tambahan stok.', false);
        } else if (!satuan) {
            aturTeksStok(b, `Pilih satuan, misalnya ${barang.beli.nama}.`, false);
        } else {
            const kali = faktor(barang, b);
            if (kali === null) {
                aturTeksStok(b, `Satuan ${satuan} tidak bisa diubah ke ${barang.jual.nama}. Pilih ${barang.beli.nama} atau ${barang.jual.nama}.`, true);
            } else {
                const q = jumlah ?? 0;
                const setara = kali === 1 ? '' : `, setara ${angka(Math.round(q * kali * 1000) / 1000)} ${barang.jual.nama}`;
                aturTeksStok(b, `Stok bertambah ${angka(q)} ${satuan}${setara}`, false);
            }
        }

        if (!barang) {
            return null;
        }
        const jumlahTeks = jumlah !== null && satuan ? `, ${angka(jumlah)} ${satuan}` : '';
        return { teks: `${barang.nama}${jumlahTeks}`, subtotal };
    }

    function hitungSemua() {
        const semua = [...daftar.querySelectorAll('[data-s-masuk-baris]')];
        let total = 0;
        ringkas.replaceChildren();

        semua.forEach((baris, i) => {
            const hasil = hitungBaris(baris);
            const b = bagian(baris);
            const nama = hasil ? `, ${kecil(dataBarang[b.barangId].nama)}` : '';
            b.hapus.setAttribute('aria-label', `Hapus baris ${i + 1}${nama}`);

            if (hasil) {
                total += hasil.subtotal;
                const li = document.createElement('li');
                const teks = document.createElement('span');
                teks.textContent = hasil.teks;
                const nilai = document.createElement('strong');
                nilai.textContent = rupiah(hasil.subtotal);
                li.append(teks, nilai);
                ringkas.append(li);
            }
        });

        ringkasKosong.hidden = ringkas.children.length > 0;
        ringkas.hidden = ringkas.children.length === 0;
        totalEl.textContent = rupiah(total);
        kosong.hidden = semua.length > 0;
    }

    function umumkan(pesan) {
        status.textContent = '';
        window.setTimeout(() => {
            status.textContent = pesan;
        }, 50);
    }

    let nomorBaris = daftar.querySelectorAll('[data-s-masuk-baris]').length;

    function tambahBaris() {
        const html = templat.innerHTML.replaceAll('__i__', String(nomorBaris));
        nomorBaris += 1;
        const wadah = document.createElement('div');
        wadah.innerHTML = html;
        const baris = wadah.firstElementChild;
        daftar.append(baris);
        baris.querySelectorAll('[data-s-combobox]').forEach(pasangCombobox);
        hitungSemua();
        const urutan = daftar.querySelectorAll('[data-s-masuk-baris]').length;
        baris.querySelector('[data-s-masuk-barang]').focus();
        umumkan(`Baris ${urutan} ditambahkan.`);
    }

    function hapusBaris(baris) {
        const semua = [...daftar.querySelectorAll('[data-s-masuk-baris]')];
        const i = semua.indexOf(baris);
        baris.remove();
        hitungSemua();
        const sisa = [...daftar.querySelectorAll('[data-s-masuk-baris]')];
        const berikut = sisa[i] || sisa[i - 1];
        (berikut?.querySelector('[data-s-masuk-hapus]') || tombolTambah).focus();
        umumkan(sisa.length ? `Baris ${i + 1} dihapus.` : 'Baris dihapus. Belum ada barang di nota.');
    }

    tombolTambah.addEventListener('click', tambahBaris);

    daftar.addEventListener('click', (event) => {
        const tombol = event.target.closest('[data-s-masuk-hapus]');
        if (tombol) {
            hapusBaris(tombol.closest('[data-s-masuk-baris]'));
        }
    });

    // Pilihan Satuan sebuah baris: hanya satuan beli dan satuan jual barang itu (tanpa "Tambah satuan").
    function opsiSatuan(barang) {
        if (!barang) {
            return [];
        }
        const opsi = [{ nilai: barang.beli.id, teks: barang.beli.nama }];
        if (String(barang.jual.id) !== String(barang.beli.id)) {
            opsi.push({ nilai: barang.jual.id, teks: barang.jual.nama });
        }
        return opsi;
    }

    // Barang berganti: pilihan Satuan diganti, satuan bawaan = satuan beli barang itu
    // (pengguna boleh menggantinya ke satuan jual).
    daftar.addEventListener('change', (event) => {
        const baris = event.target.closest('[data-s-masuk-baris]');
        if (!baris) {
            return;
        }
        const combo = event.target.closest('[data-s-combobox]');
        if (event.target.matches('[data-s-combobox-nilai]') && combo?.querySelector('[data-s-masuk-barang]')) {
            const barang = dataBarang[event.target.value];
            const satuanEl = baris.querySelector('[data-s-masuk-satuan]').closest('[data-s-combobox]');
            satuanEl.dispatchEvent(new CustomEvent('s-combobox:opsi', { detail: { opsi: opsiSatuan(barang) } }));
            if (barang) {
                satuanEl.dispatchEvent(new CustomEvent('s-combobox:atur', { detail: { nilai: barang.beli.id } }));
            }
        }
        hitungSemua();
    });

    daftar.addEventListener('input', (event) => {
        if (event.target.matches('[data-s-masuk-jumlah], [data-s-masuk-harga]')) {
            hitungSemua();
        }
    });

    // Harga tampil sebagai "Rp195.000" setelah kolom ditinggalkan.
    daftar.addEventListener('focusout', (event) => {
        if (!event.target.matches('[data-s-masuk-harga]')) {
            return;
        }
        const harga = bacaHarga(event.target.value);
        if (harga !== null) {
            event.target.value = rupiah(harga);
        }
    });

    // Rapikan tampilan harga lama (setelah gagal validasi) lalu hitung.
    daftar.querySelectorAll('[data-s-masuk-harga]').forEach((el) => {
        const harga = bacaHarga(el.value);
        if (harga !== null) {
            el.value = rupiah(harga);
        }
    });
    hitungSemua();

    // Tidak ada kiriman ganda bila tombol Simpan ditekan dua kali.
    form.addEventListener('submit', (event) => {
        if (form.dataset.terkirim) {
            event.preventDefault();
            return;
        }
        form.dataset.terkirim = '1';
    });
}
