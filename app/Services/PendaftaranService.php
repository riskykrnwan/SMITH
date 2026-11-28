<?php

namespace App\Services;

use App\Models\Pengguna;
use App\Models\Toko;
use App\Support\PilihanAwal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Daftar toko baru (layar/masuk-daftar.md): toko, akun pemilik, serta kategori dan satuan awal dalam satu transaksi.
 */
class PendaftaranService
{
    /**
     * Panjang maksimum slug. nama_pengguna varchar(50) = nama pendek pekerja (maks 30, Keputusan 1) + "." + slug,
     * jadi slug paling panjang 19 karakter supaya setiap nama pendek yang sah selalu muat.
     */
    public const SLUG_MAKS = 19;

    public const PESAN_NO_HP_TERPAKAI = 'Nomor ini sudah terdaftar. Masuk dengan nomor ini, atau pakai nomor lain.';

    /**
     * @param  array{nama: string, no_hp: string, nama_toko: string, kata_sandi: string}  $data  no_hp sudah dinormalkan
     *
     * @throws ValidationException bila nomor HP ternyata dipakai (pendaftaran bersamaan)
     */
    public function daftar(array $data): Pengguna
    {
        // Dua pendaftaran bersamaan bisa mendapat slug yang sama; indeks unik menolak salah satunya, lalu dicoba lagi.
        for ($coba = 1; ; $coba++) {
            try {
                return DB::transaction(function () use ($data) {
                    $toko = Toko::create([
                        'nama' => $data['nama_toko'],
                        // Jenis toko dipilih di Panduan awal (belum dibangun). Kosong sampai diisi.
                        'jenis' => '',
                        'paket' => 'uji_coba',
                        'slug' => self::slugUnik($data['nama_toko']),
                        'terima_pesanan_online' => false,
                    ]);

                    $pemilik = Pengguna::create([
                        'toko_id' => $toko->id,
                        'nama' => $data['nama'],
                        'nama_pengguna' => Pengguna::namaPenggunaUntuk('pemilik', $toko),
                        'no_hp' => $data['no_hp'],
                        'kata_sandi' => $data['kata_sandi'],
                        'peran' => Pengguna::PEMILIK,
                        'status' => 'aktif',
                    ]);

                    PilihanAwal::isi($toko);

                    return $pemilik;
                });
            } catch (UniqueConstraintViolationException $e) {
                if (Pengguna::withoutGlobalScopes()->where('no_hp', $data['no_hp'])->exists()) {
                    throw ValidationException::withMessages(['no_whatsapp' => self::PESAN_NO_HP_TERPAKAI]);
                }
                if ($coba >= 3) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Slug dari nama toko: huruf kecil dan tanda hubung, tanpa awalan "toko" ("Toko Berkah Jaya" = berkah-jaya),
     * paling panjang 19 karakter dan dipotong di batas kata. Bila sudah dipakai: berkah-jaya-2, berkah-jaya-3, dst.
     */
    public static function slugUnik(string $namaToko): string
    {
        $dasar = self::slugDasar($namaToko);

        for ($n = 1; ; $n++) {
            $akhiran = $n === 1 ? '' : '-'.$n;
            $slug = self::potong($dasar, self::SLUG_MAKS - strlen($akhiran)).$akhiran;

            if (! Toko::where('slug', $slug)->exists()) {
                return $slug;
            }
        }
    }

    public static function slugDasar(string $namaToko): string
    {
        $slug = Str::slug($namaToko);
        $tanpaToko = preg_replace('/^toko-/', '', $slug);

        $slug = $tanpaToko !== '' && $tanpaToko !== 'toko' ? $tanpaToko : $slug;

        return $slug !== '' ? self::potong($slug, self::SLUG_MAKS) : 'toko';
    }

    /** Potong di batas kata (tanda hubung); kata pertama yang terlalu panjang dipotong paksa. */
    private static function potong(string $slug, int $maks): string
    {
        if (strlen($slug) <= $maks) {
            return $slug;
        }

        $hasil = '';
        foreach (explode('-', $slug) as $kata) {
            $calon = $hasil === '' ? $kata : $hasil.'-'.$kata;
            if (strlen($calon) > $maks) {
                break;
            }
            $hasil = $calon;
        }

        return $hasil !== '' ? $hasil : rtrim(substr($slug, 0, $maks), '-');
    }
}
