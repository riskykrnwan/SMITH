// Data barang dan Tambah/Ubah barang (docs/desain/layar/data-barang.md).
// Daftar: penyaring langsung saat mengetik (tanpa skrip, form cari tetap dikirim ke server).
// Form: label "Isi satu ...", "Harga jual per ...", satuan di "Pesan ulang kalau sisa", kotak info, dan pratinjau
// mengikuti isian. Server tetap memvalidasi semuanya (SimpanBarangRequest); skrip ini hanya tampilan.

const kecil = (t) => String(t || '').trim().replace(/\s+/g, ' ').toLocaleLowerCase('id');

// ---------------------------------------------------------------- Daftar
const daftar = document.querySelector('[data-s-barang]');
if (daftar) {
    const cari = daftar.querySelector('[data-s-barang-cari]');
    const baris = [...daftar.querySelectorAll('[data-s-barang-baris]')];
    const tidakCocok = daftar.querySelector('[data-s-barang-tidak-cocok]');
    const kata = daftar.querySelector('[data-s-barang-kata]');

    cari?.addEventListener('input', () => {
        const q = kecil(cari.value);
        let ada = 0;
        baris.forEach((b) => {
            const tampil = !q || b.dataset.cari.includes(q);
            b.hidden = !tampil;
            if (tampil && b.tagName === 'TR') {
                ada += 1;
            }
        });
        if (tidakCocok) {
            tidakCocok.hidden = ada > 0 || baris.length === 0;
            kata.textContent = cari.value.trim();
        }
    });
}

// ---------------------------------------------------------------- Form
const akar = document.querySelector('[data-s-barang-form]');
if (akar) {
    let peta = { nama: {}, kategori: {} };
    try {
        peta = JSON.parse(akar.querySelector('[data-s-barang-peta]')?.textContent || '{}');
    } catch {
        // pratinjau memakai ikon bawaan
    }

    const formatRupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const rupiah = (n) => `Rp${formatRupiah.format(Math.round(n))}`;
    const bacaHarga = (teks) => {
        const t = String(teks || '').replace(/^\s*rp/i, '').replace(/[.\s]/g, '');
        return /^\d+$/.test(t) ? Number(t) : null;
    };

    const isian = {
        nama: akar.querySelector('[data-s-barang-nama]'),
        kategori: akar.querySelector('[data-s-barang-kategori]'),
        beli: akar.querySelector('[data-s-barang-beli]'),
        jual: akar.querySelector('[data-s-barang-jual]'),
        isi: akar.querySelector('[data-s-barang-isi]'),
        harga: akar.querySelector('[data-s-barang-harga]'),
    };
    const label = (el) => akar.querySelector(`label[for="${el.id}"]`);
    const akhiranBatas = akar.querySelector('[name="batas_pesan"]')?.parentElement.querySelector('[data-s-field-akhiran]');
    const info = akar.querySelector('[data-s-barang-info] .s-info__isi');
    const pratinjau = {
        nama: akar.querySelector('[data-s-pratinjau-nama]'),
        harga: akar.querySelector('[data-s-pratinjau-harga]'),
        satuan: akar.querySelector('[data-s-pratinjau-satuan]'),
        gambar: akar.querySelector('[data-s-pratinjau-gambar]'),
        ikon: akar.querySelector('[data-s-pratinjau-ikon]'),
    };

    // Kalimat yang sama dengan resources/views/barang/_info.blade.php.
    function kalimatInfo(beli, jual, isi) {
        if (!beli || !jual) {
            return 'Pilih satuan beli dan satuan jual. Barang masuk dicatat per satuan beli, penjualan per satuan jual.';
        }
        if (kecil(beli) === kecil(jual)) {
            return `Dibeli dan dijual per ${jual}, jadi isinya 1. Barang masuk dan penjualan sama-sama dicatat per ${jual}.`;
        }
        return `1 ${beli} berisi ${isi || '...'} ${jual}. Barang masuk dicatat per ${beli}, penjualan per ${jual}, dan stok tampil dalam keduanya.`;
    }

    // Aturan GambarBarang (tahap 9): kata di nama barang dulu, lalu nama kategori, lalu kata kunci sinonim di nama
    // barang atau nama kategori; tanpa kecocokan = ikon paket.
    const kataDari = (teks) => kecil(teks).split(/[^a-z0-9]+/).filter(Boolean);
    function gambar(nama, kategori) {
        const kata = kataDari(nama);
        const dariNama = kata.map((k) => peta.nama?.[k]).find(Boolean);
        const dariKategori = peta.kategori?.[kecil(kategori).replace(/\s+/g, ' ')];
        const dariSinonim = [...kata, ...kataDari(kategori)].map((k) => peta.sinonim?.[k]).find(Boolean);
        return dariNama || dariKategori || dariSinonim || null;
    }

    // Teks pilihan yang terpilih di combobox (bukan yang sedang diketik), atau nilai kolom biasa.
    function terpilih(el) {
        const combo = el?.closest('[data-s-combobox]');
        if (!combo) {
            return el?.value.trim() || '';
        }
        return combo.querySelector('[role="option"][data-terpilih] .s-combo__opsi-teks')?.textContent.trim() || '';
    }

    function perbarui() {
        const beli = terpilih(isian.beli);
        const jual = terpilih(isian.jual);
        const isi = isian.isi?.value.trim() || '';

        label(isian.isi).textContent = `Isi satu ${beli || 'satuan beli'}`;
        label(isian.harga).textContent = `Harga jual per ${jual || 'satuan jual'}`;
        if (akhiranBatas) {
            akhiranBatas.textContent = beli;
        }
        info.textContent = kalimatInfo(beli, jual, isi);

        pratinjau.nama.textContent = isian.nama.value.trim() || 'Nama barang';
        pratinjau.harga.textContent = rupiah(bacaHarga(isian.harga.value) ?? 0);
        pratinjau.satuan.textContent = jual || 'satuan';
        const src = gambar(isian.nama.value, terpilih(isian.kategori));
        pratinjau.gambar.hidden = !src;
        pratinjau.ikon.hidden = Boolean(src);
        if (src && pratinjau.gambar.getAttribute('src') !== src) {
            pratinjau.gambar.setAttribute('src', src);
        }
    }

    // Combobox mengubah teks kolom saat memilih atau menambah; input tersembunyinya memancarkan "change".
    akar.addEventListener('input', perbarui);
    akar.addEventListener('change', perbarui);
    akar.addEventListener('s-combobox:tambah', perbarui);

    // Harga tampil sebagai "Rp4.000" setelah kolom ditinggalkan.
    isian.harga.addEventListener('focusout', () => {
        const harga = bacaHarga(isian.harga.value);
        if (harga !== null) {
            isian.harga.value = rupiah(harga);
        }
    });

    // Kiriman ganda dan keadaan memuat tombol Simpan diurus komponen.js untuk semua form.

    perbarui();
}
