<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;

/**
 * Pemasok (layar/pemasok.md, database.md tabel pemasok dan Keputusan 7).
 *
 * Hapus memakai soft delete supaya nota masuk lama tetap menunjuk ke pemasoknya (NotaMasuk::pemasok
 * memakai withTrashed). Barang yang memakai pemasok itu sebagai pemasok langganan menjadi tanpa pemasok
 * tetap, dalam transaksi yang sama, jadi tidak ada barang yang menunjuk ke pemasok terhapus.
 */
class PemasokService
{
    /** @param  array{nama: string, no_whatsapp: ?string}  $data */
    public function simpan(Pengguna $oleh, ?Pemasok $pemasok, array $data): Pemasok
    {
        $pemasok ??= new Pemasok(['toko_id' => $oleh->toko_id]);
        $pemasok->fill($data)->save();

        return $pemasok;
    }

    /** @return int banyak barang (yang belum dihapus) yang menjadi tanpa pemasok tetap */
    public function hapus(Pemasok $pemasok): int
    {
        return DB::transaction(function () use ($pemasok) {
            $query = fn () => Barang::withTrashed()
                ->where('toko_id', $pemasok->toko_id)
                ->where('pemasok_id', $pemasok->id);

            $aktif = $query()->whereNull('deleted_at')->count();
            $query()->update(['pemasok_id' => null]);

            $pemasok->delete();

            return $aktif;
        });
    }
}
