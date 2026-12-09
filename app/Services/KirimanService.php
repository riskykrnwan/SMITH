<?php

namespace App\Services;

use App\Exceptions\AturanStokException;
use App\Models\Barang;
use App\Models\ItemKiriman;
use App\Models\Kiriman;
use App\Models\Pengguna;
use App\Models\Scopes\TokoScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Kiriman dari sisi pemasok (layar/kirim-barang.md): buat, ubah, batalkan. Tidak mengubah stok; stok hanya bertambah
 * saat toko menerima kiriman (StokService::terimaKiriman).
 *
 * Toko dan pemasok selalu diambil dari akun yang masuk, tidak pernah dari isian. Barang harus barang yang pemasok
 * langganannya adalah pemasok akun ini, di toko akun ini, dan belum dihapus. Ubah dan batalkan memakai kunci baris
 * dan hanya berlaku selama status masih dikirim, jadi tidak bisa bertabrakan dengan Terima atau Tolak.
 */
class KirimanService
{
    public function __construct(private readonly PemberitahuanService $pemberitahuan) {}

    /**
     * $data dari KirimBarangRequest::dataKiriman(); item: barang_id => jumlah (satuan beli) dan harga per satuan beli.
     *
     * @param  array{nomor_surat_jalan: string, tanggal_kirim: Carbon, catatan: ?string, item: array<int, array{jumlah: string, harga: int}>}  $data
     */
    public function kirim(Pengguna $akun, array $data): Kiriman
    {
        $this->pastikanPemasokAktif($akun);

        return DB::transaction(function () use ($akun, $data) {
            $this->pastikanBarangMilikPemasok($akun, array_keys($data['item']));

            $kiriman = new Kiriman([
                'nomor_surat_jalan' => $data['nomor_surat_jalan'],
                'tanggal_kirim' => $data['tanggal_kirim'],
                'catatan' => $data['catatan'],
            ]);
            $kiriman->forceFill([
                'toko_id' => $akun->toko_id,
                'pemasok_id' => $akun->pemasok_id,
                'dikirim_oleh' => $akun->id,
                'status' => Kiriman::DIKIRIM,
            ])->save();

            $this->simpanItem($kiriman, $data['item']);
            $this->pemberitahuan->kirimanBaru($kiriman);

            return $kiriman;
        });
    }

    /** Ubah kiriman yang masih berstatus dikirim. Baris lama diganti seluruhnya. */
    public function ubah(Kiriman $kiriman, Pengguna $akun, array $data): Kiriman
    {
        $this->pastikanPemasokAktif($akun);

        return DB::transaction(function () use ($kiriman, $akun, $data) {
            $terkunci = $this->kunci($kiriman, $akun);
            $this->pastikanBarangMilikPemasok($akun, array_keys($data['item']));

            $terkunci->fill([
                'nomor_surat_jalan' => $data['nomor_surat_jalan'],
                'tanggal_kirim' => $data['tanggal_kirim'],
                'catatan' => $data['catatan'],
            ])->save();

            $terkunci->item()->delete();
            $this->simpanItem($terkunci, $data['item']);

            return $terkunci;
        });
    }

    public function batalkan(Kiriman $kiriman, Pengguna $akun): Kiriman
    {
        $this->pastikanPemasokAktif($akun);

        return DB::transaction(function () use ($kiriman, $akun) {
            $terkunci = $this->kunci($kiriman, $akun);
            $terkunci->forceFill([
                'status' => Kiriman::DIBATALKAN,
                'diproses_oleh' => $akun->id,
                'diproses_pada' => Carbon::now(),
            ])->save();

            return $terkunci;
        });
    }

    /** Kunci baris kiriman milik pemasok akun ini dan pastikan belum diterima, ditolak, atau dibatalkan. */
    private function kunci(Kiriman $kiriman, Pengguna $akun): Kiriman
    {
        $terkunci = Kiriman::withoutGlobalScope(TokoScope::class)->whereKey($kiriman->getKey())->lockForUpdate()->first();

        if (! $terkunci || (int) $terkunci->toko_id !== (int) $akun->toko_id || (int) $terkunci->pemasok_id !== (int) $akun->pemasok_id) {
            throw new AturanStokException('Kiriman tidak ditemukan.');
        }

        if (! $terkunci->terbuka()) {
            throw new AturanStokException('Kiriman ini sudah '.mb_strtolower($terkunci->label()).', jadi tidak bisa diubah lagi.');
        }

        return $terkunci;
    }

    private function pastikanPemasokAktif(Pengguna $akun): void
    {
        if (! $akun->adalahPemasok() || $akun->pemasok_id === null || ! $akun->aktif()) {
            throw new AturanStokException('Akun ini tidak bisa mengirim barang.');
        }
    }

    /** @param  array<int, int|string>  $ids */
    private function pastikanBarangMilikPemasok(Pengguna $akun, array $ids): void
    {
        if ($ids === []) {
            throw new AturanStokException('Isi jumlah paling sedikit satu barang.');
        }

        $milik = Barang::withoutGlobalScope(TokoScope::class)
            ->where('toko_id', $akun->toko_id)
            ->where('pemasok_id', $akun->pemasok_id)
            ->whereIn('id', $ids)
            ->count();

        if ($milik !== count(array_unique($ids))) {
            throw new AturanStokException('Ada barang yang bukan barang yang Anda pasok ke toko ini.');
        }
    }

    /** @param  array<int, array{jumlah: string, harga: int}>  $item */
    private function simpanItem(Kiriman $kiriman, array $item): void
    {
        ksort($item);
        foreach ($item as $barangId => $b) {
            ItemKiriman::create([
                'kiriman_id' => $kiriman->id,
                'barang_id' => (int) $barangId,
                'jumlah' => $b['jumlah'],
                'harga_pemasok' => (int) $b['harga'],
            ]);
        }
    }
}
