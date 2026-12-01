<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\NotaMasuk;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Support\PesanPemasok;
use App\Support\Rupiah;
use App\Support\TampilanPesanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Pencarian di header (docs/desain/layar/00-kerangka.md "Pencarian").
 *
 * - Pemilik: barang, nota barang masuk, pemasok, pesanan online. Pekerja: barang dan pesanan online saja;
 *   query nota dan pemasok tidak pernah dijalankan untuk pekerja.
 * - Semua query memakai global scope toko. Syarat "atau" selalu di dalam satu where, supaya tidak lepas dari scope.
 * - Yang dikirim hanya judul, keterangan, dan alamat, bukan isi model. Harga beli hanya ada di nota (pemilik).
 */
class CariService
{
    /** Mulai mencari dari 2 huruf (sama dengan MINIMAL di resources/js/cari.js). */
    public const MINIMAL = 2;

    /** Hasil paling banyak per kelompok. */
    public const MAKS = 5;

    /** @return array<int, array{kunci: string, label: string, ikon: string, hasil: array<int, array{judul: string, ket: string, url: string}>}> */
    public function cari(Pengguna $pengguna, string $kata): array
    {
        if (mb_strlen($kata) < self::MINIMAL) {
            return [];
        }

        $kelompok = [$this->kelompok('barang', 'Barang', 'package', $this->barang($kata))];

        if ($pengguna->adalahPemilik()) {
            $kelompok[] = $this->kelompok('nota', 'Nota barang masuk', 'tray-arrow-down', $this->nota($kata));
            $kelompok[] = $this->kelompok('pemasok', 'Pemasok', 'truck', $this->pemasok($kata));
        }

        $kelompok[] = $this->kelompok('pesanan', 'Pesanan online', 'shopping-bag', $this->pesanan($kata));

        return array_values(array_filter($kelompok, fn (array $k) => $k['hasil'] !== []));
    }

    /** Nama atau barcode. Dibuka ke Riwayat barang, yang boleh dibuka pemilik dan pekerja. Tanpa harga dan pemasok. */
    private function barang(string $kata): Collection
    {
        return Barang::with(['satuanBeli', 'satuanJual'])
            ->where(fn (Builder $w) => $w->where('nama', 'like', $this->memuat($kata))
                ->orWhere('kode_barcode', 'like', $this->memuat($kata)))
            ->orderByRaw('nama like ? desc', [$this->diawali($kata)])
            ->orderBy('nama')
            ->limit(self::MAKS)
            ->get()
            ->map(fn (Barang $b) => [
                'judul' => $b->nama,
                'ket' => "Sisa {$b->teksSisa()}, ".Str::lower($b->statusStok()->label()),
                'url' => route('stok.riwayat', $b),
            ]);
    }

    /** Nomor nota atau nama pemasok (termasuk pemasok yang sudah dihapus), terbaru dulu. Khusus pemilik. */
    private function nota(string $kata): Collection
    {
        return NotaMasuk::with('pemasok')
            ->where(fn (Builder $w) => $w->where('nomor_nota', 'like', $this->memuat($kata))
                ->orWhereHas('pemasok', fn (Builder $p) => $p->where('nama', 'like', $this->memuat($kata))))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(self::MAKS)
            ->get()
            ->map(fn (NotaMasuk $n) => [
                'judul' => $n->judul(),
                'ket' => implode(', ', [$n->pemasok->nama, $n->teksTanggal(), Rupiah::tampil($n->total)]),
                'url' => route('barang-masuk.show', $n),
            ]);
    }

    /** Nama atau nomor HP. Nomor disimpan hanya angka, jadi "0812 3456" dan "+62 812" tetap cocok. Khusus pemilik. */
    private function pemasok(string $kata): Collection
    {
        $nomor = $this->nomor($kata);

        return Pemasok::query()
            ->where(fn (Builder $w) => $w->where('nama', 'like', $this->memuat($kata))
                ->orWhere('no_whatsapp', 'like', $this->memuat($kata))
                ->when($nomor !== null, fn (Builder $q) => $q->orWhere('no_whatsapp', 'like', $this->memuat((string) $nomor))))
            ->orderByRaw('nama like ? desc', [$this->diawali($kata)])
            ->orderBy('nama')
            ->limit(self::MAKS)
            ->get()
            ->map(fn (Pemasok $p) => [
                'judul' => $p->nama,
                'ket' => PesanPemasok::tampilNomor($p->no_whatsapp) ?? 'Belum ada nomor',
                'url' => route('pemasok.edit', $p),
            ]);
    }

    /** Nama pelanggan atau kode pesanan, terbaru dulu. Pemilik dan pekerja (Keputusan 11). */
    private function pesanan(string $kata): Collection
    {
        return Pesanan::query()
            ->where(fn (Builder $w) => $w->where('nama_pelanggan', 'like', $this->memuat($kata))
                ->orWhere('kode', 'like', $this->memuat($kata)))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MAKS)
            ->get()
            ->map(fn (Pesanan $p) => [
                'judul' => $p->nama_pelanggan,
                'ket' => $p->kode.', '.Str::lower(TampilanPesanan::label($p->status)),
                'url' => route('pesanan.show', $p),
            ]);
    }

    // ---------------------------------------------------------------- Bantuan

    private function kelompok(string $kunci, string $label, string $ikon, Collection $hasil): array
    {
        return ['kunci' => $kunci, 'label' => $label, 'ikon' => $ikon, 'hasil' => $hasil->all()];
    }

    /** Angka dari kata cari yang berbentuk nomor HP (awalan 62 jadi 0), atau null bila bukan nomor. */
    private function nomor(string $kata): ?string
    {
        if (! preg_match('/^[\d\s+\-().]+$/', $kata)) {
            return null;
        }

        // Paling sedikit 3 angka, supaya "62" tidak berubah jadi "0" lalu cocok dengan semua nomor.
        $nomor = Pengguna::normalkanNoHp($kata);

        return $nomor !== null && strlen($nomor) >= 3 ? $nomor : null;
    }

    private function memuat(string $kata): string
    {
        return '%'.$this->diawali($kata);
    }

    /** %, _, dan \ dari pengguna dibaca sebagai huruf biasa. */
    private function diawali(string $kata): string
    {
        return addcslashes($kata, '%_\\').'%';
    }
}
