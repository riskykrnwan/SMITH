// Pesan ke pemasok (docs/desain/layar/pesan-pemasok.md): mengubah jumlah langsung memperbarui isi pesan dan
// tautan wa.me. Formatnya sama dengan App\Support\PesanPemasok::isi di server:
//   Halo {pemasok}, pesanan {toko}:
//   - {barang} {jumlah} {satuan}
//   Terima kasih.
// Baris dengan jumlah 0 tidak ditulis. Aplikasi tidak mengirim apa pun; WhatsApp terbuka dengan pesan terisi.

const format = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 });

function perbarui(kartu) {
    const baris = [...kartu.querySelectorAll('[data-s-pesan-baris]')]
        .map((el) => ({
            nama: el.dataset.nama,
            satuan: el.dataset.satuan,
            jumlah: Number(el.querySelector('[data-s-stepper]')?.dataset.nilai || 0),
        }))
        .filter((b) => b.jumlah > 0);

    const pesan = [
        `Halo ${kartu.dataset.pemasok}, pesanan ${kartu.dataset.toko}:`,
        ...baris.map((b) => `- ${b.nama} ${format.format(b.jumlah)} ${b.satuan}`),
        'Terima kasih.',
    ].join('\n');

    kartu.querySelector('[data-s-pesan-teks]').textContent = pesan;

    const kirim = kartu.querySelector('[data-s-pesan-kirim]');
    if (kirim && kartu.dataset.nomor) {
        if (baris.length === 0) {
            // Semua jumlah 0: tidak ada yang dipesan.
            kirim.removeAttribute('href');
            kirim.setAttribute('aria-disabled', 'true');
        } else {
            kirim.href = `https://wa.me/${kartu.dataset.nomor}?text=${encodeURIComponent(pesan)}`;
            kirim.removeAttribute('aria-disabled');
        }
    }
}

document.addEventListener('s-stepper:ubah', (event) => {
    const kartu = event.target.closest('[data-s-pesan]');
    if (kartu) {
        perbarui(kartu);
    }
});
