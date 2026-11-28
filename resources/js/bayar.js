// Dialog Bayar (x-dialog-bayar, tahap 6, docs/desain/layar/jual.md "Bayar").
// Tunai: uang diterima dengan tombol cepat (Uang pas dan pecahan 10.000/20.000/50.000/100.000 terdekat di atas
// total), kembalian langsung, tombol simpan nonaktif selama uang kurang. QRIS dan transfer: pengingat cek uang masuk.
// Total dibaca dari data-total (diisi server, atau diperbarui jual.js lewat event "s-bayar:perbarui").
// Server menghitung ulang total dan menolak uang kurang; angka di sini hanya pratinjau.

const formatRupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
const rupiah = (n) => `Rp${formatRupiah.format(Math.max(0, Math.round(n)))}`;
const angka = (teks) => {
    const digit = String(teks || '').replace(/\D+/g, '');
    return digit === '' ? null : Number(digit);
};

/** Uang pas, lalu pecahan terdekat di atas total (tanpa nilai kembar), paling banyak empat tombol. */
export function pilihanCepat(total) {
    const nilai = [total];
    [10000, 20000, 50000, 100000].forEach((pecahan) => {
        const atas = Math.ceil(total / pecahan) * pecahan;
        const n = atas > total ? atas : atas + pecahan;
        if (!nilai.includes(n)) {
            nilai.push(n);
        }
    });
    return nilai.sort((a, b) => a - b).slice(0, 4);
}

function pasang(dialog) {
    const uang = dialog.querySelector('[data-s-bayar-uang]');
    const cepat = dialog.querySelector('[data-s-bayar-cepat]');
    const kembalian = dialog.querySelector('[data-s-bayar-kembalian]');
    const tunai = dialog.querySelector('[data-s-bayar-tunai]');
    const nonTunai = dialog.querySelector('[data-s-bayar-nontunai]');
    const totalEl = dialog.querySelector('[data-s-bayar-total]');
    const kirim = dialog.querySelector('[data-s-bayar-kirim]');
    const radio = [...dialog.querySelectorAll('input[name="metode_bayar"]')];

    const total = () => Number(dialog.dataset.total) || 0;
    const metode = () => radio.find((r) => r.checked)?.value || 'tunai';

    function tulisUang(n) {
        uang.value = n === null ? '' : formatRupiah.format(n);
    }

    function hitung() {
        const t = total();
        totalEl.textContent = rupiah(t);
        const pakaiTunai = metode() === 'tunai';
        tunai.hidden = !pakaiTunai;
        nonTunai.hidden = pakaiTunai;
        uang.disabled = !pakaiTunai;

        if (!pakaiTunai) {
            kirim.disabled = t <= 0;
            kembalian.textContent = '';
            return;
        }

        const n = angka(uang.value);
        kembalian.classList.remove('s-bayar__kembalian--kurang');
        if (n === null) {
            kembalian.textContent = 'Isi uang yang diterima, atau pilih Uang pas.';
            kirim.disabled = true;
        } else if (n < t) {
            kembalian.textContent = `Uang kurang ${rupiah(t - n)}`;
            kembalian.classList.add('s-bayar__kembalian--kurang');
            kirim.disabled = true;
        } else {
            kembalian.replaceChildren('Kembalian ');
            const kuat = document.createElement('strong');
            kuat.textContent = rupiah(n - t);
            kembalian.append(kuat);
            kirim.disabled = t <= 0;
        }

        cepat.querySelectorAll('[data-nilai]').forEach((b) => {
            b.setAttribute('aria-pressed', String(Number(b.dataset.nilai) === n));
        });
    }

    function susunCepat() {
        const t = total();
        cepat.replaceChildren(...pilihanCepat(t).map((n, i) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 's-chip';
            b.dataset.nilai = String(n);
            b.setAttribute('aria-pressed', 'false');
            b.textContent = i === 0 ? 'Uang pas' : rupiah(n);
            return b;
        }));
    }

    cepat.addEventListener('click', (event) => {
        const b = event.target.closest('[data-nilai]');
        if (b) {
            tulisUang(Number(b.dataset.nilai));
            hitung();
        }
    });

    uang.addEventListener('input', () => {
        const n = angka(uang.value);
        tulisUang(n);
        hitung();
    });

    radio.forEach((r) => r.addEventListener('change', () => {
        hitung();
        if (metode() === 'tunai') {
            uang.focus();
        }
    }));

    const perbarui = () => {
        susunCepat();
        tulisUang(angka(uang.value));
        hitung();
    };

    dialog.addEventListener('s-bayar:perbarui', perbarui);
    dialog.addEventListener('show.bs.modal', perbarui);
    dialog.addEventListener('shown.bs.modal', () => {
        (metode() === 'tunai' ? uang : radio.find((r) => r.checked))?.focus();
    });

    perbarui();
}

document.querySelectorAll('[data-s-bayar]').forEach(pasang);
