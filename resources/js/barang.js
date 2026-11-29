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

    // ------------------------------------------------------------ Foto barang (tahap 10)
    // Foto aktif: foto tersimpan (selama tidak dihapus) atau berkas yang baru dipilih. Tanpa foto aktif,
    // pratinjau memakai ikon dari aturan GambarBarang di atas. Server tetap memvalidasi (SimpanBarangRequest).
    const foto = akar.querySelector('[data-s-barang-foto]');
    const kartuFoto = foto && {
        gambar: foto.querySelector('[data-s-foto-gambar]'),
        ikon: foto.querySelector('[data-s-foto-ikon]'),
        status: foto.querySelector('[data-s-foto-status]'),
        berkas: foto.querySelector('[data-s-foto-berkas]'),
        pilih: foto.querySelector('[data-s-foto-pilih]'),
        hapus: foto.querySelector('[data-s-foto-hapus]'),
        hapusIsian: foto.querySelector('[data-s-foto-hapus-isian]'),
        galat: foto.querySelector('[data-s-foto-galat]'),
        galatTeks: foto.querySelector('[data-s-foto-galat-teks]'),
    };
    const adaFotoTersimpan = foto?.dataset.adaFoto === '1';
    const fotoTersimpan = adaFotoTersimpan ? kartuFoto.gambar.getAttribute('src') : null;
    let fotoDipilih = null; // object URL berkas yang baru dipilih
    const JENIS_FOTO = ['image/jpeg', 'image/png', 'image/webp'];
    const FOTO_MAKS = 2 * 1024 * 1024;

    function fotoAktif() {
        if (fotoDipilih) {
            return fotoDipilih;
        }
        return kartuFoto && kartuFoto.hapusIsian.value !== '1' ? fotoTersimpan : null;
    }

    function tampilGalatFoto(pesan) {
        if (!kartuFoto) {
            return;
        }
        kartuFoto.galat.hidden = !pesan;
        kartuFoto.galatTeks.textContent = pesan || '';
        if (pesan) {
            kartuFoto.berkas.setAttribute('aria-invalid', 'true');
        } else {
            kartuFoto.berkas.removeAttribute('aria-invalid');
        }
    }

    function pasangGambar(img, ikon, src, alt) {
        img.hidden = !src;
        ikon.hidden = Boolean(src);
        img.alt = alt;
        if (src && img.getAttribute('src') !== src) {
            img.setAttribute('src', src);
        }
    }

    function perbaruiFoto() {
        if (!kartuFoto) {
            return;
        }
        const dihapus = kartuFoto.hapusIsian.value === '1';
        const ada = Boolean(fotoAktif());
        let status = ada ? 'Memakai foto barang.' : 'Memakai gambar dari kategori.';
        if (fotoDipilih) {
            status = 'Foto baru dipakai setelah Anda menyimpan.';
        } else if (dihapus) {
            status = 'Foto dihapus setelah Anda menyimpan. Gambar kembali dari kategori.';
        }
        kartuFoto.hapus.hidden = !ada;
        // Teks hanya diganti bila berubah, supaya status (aria-live) tidak dibacakan ulang setiap mengetik.
        gantiTeks(kartuFoto.pilih, ada ? 'Ganti foto' : 'Pilih foto');
        gantiTeks(kartuFoto.status, status);
    }

    function gantiTeks(el, teks) {
        if (el.textContent.trim() !== teks) {
            el.textContent = teks;
        }
    }

    function lepasFotoDipilih() {
        if (fotoDipilih) {
            URL.revokeObjectURL(fotoDipilih);
            fotoDipilih = null;
        }
    }

    if (kartuFoto) {
        kartuFoto.berkas.addEventListener('change', (event) => {
            event.stopPropagation();
            const berkas = kartuFoto.berkas.files[0];
            lepasFotoDipilih();
            tampilGalatFoto('');
            if (berkas) {
                if (!JENIS_FOTO.includes(berkas.type)) {
                    kartuFoto.berkas.value = '';
                    tampilGalatFoto('Foto harus berupa gambar JPG, PNG, atau WebP.');
                } else if (berkas.size > FOTO_MAKS) {
                    kartuFoto.berkas.value = '';
                    tampilGalatFoto('Ukuran foto paling besar 2 MB.');
                } else {
                    fotoDipilih = URL.createObjectURL(berkas);
                    kartuFoto.hapusIsian.value = '0';
                }
            }
            perbarui();
        });

        // Dengan skrip, "Hapus foto" tidak mengirim form: foto dilepas dari pratinjau dan dihapus saat disimpan.
        kartuFoto.hapus.addEventListener('click', (event) => {
            event.preventDefault();
            lepasFotoDipilih();
            kartuFoto.berkas.value = '';
            tampilGalatFoto('');
            if (adaFotoTersimpan) {
                kartuFoto.hapusIsian.value = '1';
            }
            perbarui();
            kartuFoto.berkas.focus();
        });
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
        const src = fotoAktif() || gambar(isian.nama.value, terpilih(isian.kategori));
        const alt = isian.nama.value.trim() || 'Gambar barang';
        pasangGambar(pratinjau.gambar, pratinjau.ikon, src, alt);
        if (kartuFoto) {
            pasangGambar(kartuFoto.gambar, kartuFoto.ikon, src, alt);
            perbaruiFoto();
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
