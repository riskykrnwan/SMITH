<?php

namespace App\Services;

use App\Exceptions\AturanStokException;
use App\Models\Pengguna;
use App\Models\Penjualan;
use App\Models\Pesanan;
use App\Models\Scopes\TokoScope;
use Illuminate\Support\Facades\DB;

/**
 * Perubahan status pesanan online: baru -> diproses -> siap -> selesai.
 * Dibatalkan boleh dari baru, diproses, atau siap, dan tidak menyentuh stok.
 * Selesai diteruskan ke StokService (pesanan menjadi penjualan).
 */
class PesananService
{
    public function __construct(private readonly StokService $stok)
    {
    }

    public function proses(Pesanan $pesanan, Pengguna $oleh): Pesanan
    {
        return $this->ubahStatus($pesanan, $oleh, [Pesanan::BARU], Pesanan::DIPROSES);
    }

    public function tandaiSiap(Pesanan $pesanan, Pengguna $oleh): Pesanan
    {
        return $this->ubahStatus($pesanan, $oleh, [Pesanan::DIPROSES], Pesanan::SIAP);
    }

    public function batalkan(Pesanan $pesanan, Pengguna $oleh, ?string $alasan = null): Pesanan
    {
        $alasan = $alasan !== null ? trim($alasan) : null;

        return $this->ubahStatus(
            $pesanan,
            $oleh,
            [Pesanan::BARU, Pesanan::DIPROSES, Pesanan::SIAP],
            Pesanan::DIBATALKAN,
            ['alasan_batal' => $alasan === '' ? null : mb_substr($alasan, 0, 255)],
        );
    }

    public function selesaikan(Pesanan $pesanan, Pengguna $oleh, bool $tetapCatat = false): Penjualan
    {
        return $this->stok->selesaikanPesanan($pesanan, $oleh, $tetapCatat);
    }

    /**
     * @param  array<int, string>  $dari
     * @param  array<string, mixed>  $tambahan
     */
    private function ubahStatus(Pesanan $pesanan, Pengguna $oleh, array $dari, string $ke, array $tambahan = []): Pesanan
    {
        return DB::transaction(function () use ($pesanan, $oleh, $dari, $ke, $tambahan) {
            $terkunci = Pesanan::withoutGlobalScope(TokoScope::class)
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $terkunci->toko_id !== (int) $oleh->toko_id) {
                throw new AturanStokException('Pesanan tidak ditemukan.');
            }

            if (! in_array($terkunci->status, $dari, true)) {
                throw new AturanStokException('Status pesanan sudah berubah. Muat ulang halaman ini.');
            }

            $terkunci->forceFill(['status' => $ke, 'ditangani_oleh' => $oleh->id] + $tambahan)->save();

            return $terkunci;
        });
    }
}
