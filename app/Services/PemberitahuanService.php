<?php

namespace App\Services;

use App\Enums\StatusStok;
use App\Models\Barang;
use App\Models\ItemKiriman;
use App\Models\Kiriman;
use App\Models\Pemberitahuan;
use App\Models\Pengguna;
use App\Models\Scopes\TokoScope;
use App\Models\Toko;
use App\Support\Jumlah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Membuat pemberitahuan tersimpan (database.md "pemberitahuan", layar/pemberitahuan.md). Tidak mengubah stok.
 *
 * - Stok menipis atau habis: dipanggil StokService di dalam transaksi perubahan stok, saat baris barang masih terkunci.
 *   Penerima: semua pemilik aktif toko itu, dan pemasok langganan barang itu bila "Kabari otomatis" menyala dan
 *   akunnya aktif.
 * - Kiriman baru: pemilik dan pekerja aktif toko itu. Tanpa harga, karena pekerja ikut menerimanya.
 * - Kiriman diterima, diterima sebagian, atau ditolak: akun pemasok yang mengirim.
 *
 * Tidak ada WhatsApp otomatis. Setiap baris diberi toko_id dan pengguna_id penerima secara eksplisit.
 */
class PemberitahuanService
{
    public function stokTurun(Barang $barang, StatusStok $status): void
    {
        $barang->loadMissing(['satuanBeli', 'satuanJual']);
        $toko = Toko::find($barang->toko_id);
        $habis = $status === StatusStok::Habis;

        $kalimat = $habis
            ? "{$barang->nama} habis."
            : "{$barang->nama} menipis, sisa ".self::teksSisa($barang).'.';

        $pemasok = $barang->pemasok_id ? $barang->pemasok()->with('akun')->first() : null;
        $akunPemasok = $pemasok && ! $pemasok->trashed() && $pemasok->kabari_otomatis && $pemasok->akun?->aktif()
            ? $pemasok->akun
            : null;

        if ($akunPemasok) {
            $this->buat($akunPemasok, $habis ? Pemberitahuan::STOK_HABIS : Pemberitahuan::STOK_MENIPIS, $toko->nama,
                $kalimat.' Disarankan kirim '.self::saranKirim($barang).' (batas pesan toko).', barangId: $barang->id);
        }

        $isiPemilik = $kalimat.($akunPemasok ? " {$pemasok->nama} sudah dikabari." : '');
        foreach ($this->penerimaToko($barang->toko_id, [Pengguna::PEMILIK]) as $pemilik) {
            $this->buat($pemilik, $habis ? Pemberitahuan::STOK_HABIS : Pemberitahuan::STOK_MENIPIS,
                $habis ? 'Stok habis' : 'Stok menipis', $isiPemilik, barangId: $barang->id);
        }
    }

    /** Kiriman baru dari pemasok: pemilik dan pekerja. Tanpa harga. */
    public function kirimanBaru(Kiriman $kiriman): void
    {
        $kiriman->loadMissing(['pemasok', 'item']);
        $jumlah = $kiriman->item->count();

        foreach ($this->penerimaToko($kiriman->toko_id, [Pengguna::PEMILIK, Pengguna::PEKERJA]) as $p) {
            $this->buat($p, Pemberitahuan::KIRIMAN_BARU, "Kiriman baru dari {$kiriman->pemasok->nama}",
                "{$kiriman->judul()}, {$jumlah} barang. Periksa barangnya, lalu terima atau tolak di Kiriman masuk.",
                kirimanId: $kiriman->id);
        }
    }

    /** Kiriman diterima, diterima sebagian, atau ditolak: akun pemasok yang mengirim. */
    public function kirimanDiproses(Kiriman $kiriman): void
    {
        $kiriman->loadMissing(['item.barang.satuanBeli', 'pengirim']);
        $toko = Toko::find($kiriman->toko_id);
        $penerima = $kiriman->pengirim;
        if (! $penerima) {
            return;
        }

        if ($kiriman->status === Kiriman::DITOLAK) {
            $this->buat($penerima, Pemberitahuan::KIRIMAN_DITOLAK, $toko->nama,
                "{$kiriman->judul()} ditolak. Alasan: {$kiriman->alasan_tolak}", kirimanId: $kiriman->id);

            return;
        }

        $isi = $kiriman->status === Kiriman::SEBAGIAN
            ? "{$kiriman->judul()} diterima sebagian: ".$kiriman->item->filter(fn (ItemKiriman $i) => $i->kurang())
                ->map(fn (ItemKiriman $i) => self::teksDariJumlah($i))->implode(', ').'.'
            : "{$kiriman->judul()} diterima. Stok toko sudah bertambah.";

        $dikoreksi = $kiriman->item->filter(fn (ItemKiriman $i) => $i->hargaDikoreksi())->count();
        if ($dikoreksi > 0) {
            $isi .= " Harga {$dikoreksi} barang dikoreksi toko.";
        }

        $this->buat($penerima, $kiriman->status === Kiriman::SEBAGIAN ? Pemberitahuan::KIRIMAN_SEBAGIAN : Pemberitahuan::KIRIMAN_DITERIMA,
            $toko->nama, $isi, kirimanId: $kiriman->id);
    }

    /**
     * Sisa dalam satuan jual dan satuan beli: "6 botol (0,5 karton)", "36 botol (3 karton)",
     * "40 botol (3 karton 4 botol)", "5 botol (kurang dari 1 karton)".
     */
    public static function teksSisa(Barang $barang): string
    {
        $stok = Jumlah::banding($barang->stok_jual ?? '0', '0') > 0 ? $barang->stok_jual : '0';
        $jual = Jumlah::tampil($stok).' '.$barang->satuanJual->nama;
        $beli = $barang->satuanBeli->nama;
        $sisaBeli = Jumlah::bagi($stok, $barang->isi_per_satuan_beli);

        $dalamBeli = match (true) {
            // Pas atau satu angka desimal: "3 karton", "0,5 karton", "1,5 karton".
            Jumlah::banding($sisaBeli, bcadd(Jumlah::normal($sisaBeli), '0', 1)) === 0 => Jumlah::tampil($sisaBeli).' '.$beli,
            Jumlah::banding($sisaBeli, '1') >= 0 => $barang->teksSisa(),
            default => "kurang dari 1 {$beli}",
        };

        return "{$jual} ({$dalamBeli})";
    }

    /** Saran jumlah kirim = batas pesan barang dalam satuan beli (1 bila batas pesan 0), mis. "5 karton". */
    public static function saranKirim(Barang $barang): string
    {
        return Jumlah::tampil(self::jumlahSaran($barang)).' '.$barang->satuanBeli->nama;
    }

    public static function jumlahSaran(Barang $barang): string
    {
        return Jumlah::banding($barang->batas_pesan, '0') > 0 ? Jumlah::normal($barang->batas_pesan) : '1.000';
    }

    /** "Minyak goreng 1 dari 2 karton". */
    public static function teksDariJumlah(ItemKiriman $i): string
    {
        $satuan = $i->barang->satuanBeli->nama;

        return "{$i->barang->nama} ".Jumlah::tampil($i->jumlah_diterima ?? '0').' dari '.Jumlah::tampil($i->jumlah)." {$satuan}";
    }

    /** Tandai semua pemberitahuan pengguna ini sudah dibaca. */
    public function bacaSemua(Pengguna $pengguna): int
    {
        return Pemberitahuan::untuk($pengguna)->belumDibaca()->update(['dibaca_pada' => Carbon::now()]);
    }

    /** @return Collection<int, Pengguna> */
    private function penerimaToko(int $tokoId, array $peran): Collection
    {
        return Pengguna::withoutGlobalScope(TokoScope::class)
            ->where('toko_id', $tokoId)
            ->whereIn('peran', $peran)
            ->where('status', 'aktif')
            ->orderBy('id')
            ->get();
    }

    private function buat(Pengguna $penerima, string $jenis, string $judul, string $isi, ?int $barangId = null, ?int $kirimanId = null): void
    {
        $p = new Pemberitahuan([
            'pengguna_id' => $penerima->id,
            'jenis' => $jenis,
            'judul' => mb_substr($judul, 0, 150),
            'isi' => mb_substr($isi, 0, 500),
            'barang_id' => $barangId,
            'kiriman_id' => $kirimanId,
        ]);
        $p->toko_id = $penerima->toko_id;
        $p->save();
    }
}
