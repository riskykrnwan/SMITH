<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Akun masuk (pemilik dan pekerja). Model autentikasi di config/auth.php.
 */
class Pengguna extends Authenticatable
{
    use HasFactory, MilikToko;

    public const PEMILIK = 'pemilik';

    public const PEKERJA = 'pekerja';

    protected $table = 'pengguna';

    /** Kolom kata sandi bukan "password". */
    protected $authPasswordName = 'kata_sandi';

    protected $fillable = [
        'toko_id', 'nama', 'nama_pengguna', 'no_hp', 'kata_sandi', 'peran', 'jabatan', 'status',
    ];

    protected $hidden = ['kata_sandi', 'remember_token'];

    protected function casts(): array
    {
        return [
            'kata_sandi' => 'hashed',
        ];
    }

    public function adalahPemilik(): bool
    {
        return $this->peran === self::PEMILIK;
    }

    public function adalahPekerja(): bool
    {
        return $this->peran === self::PEKERJA;
    }

    public function aktif(): bool
    {
        return $this->status === 'aktif';
    }

    /** Nama pendek tanpa akhiran toko: "kasir1" dari "kasir1.berkah-jaya" (Keputusan 1). */
    public function namaPendek(): string
    {
        $akhiran = '.'.$this->toko?->slug;

        return str_ends_with($this->nama_pengguna, $akhiran) ? substr($this->nama_pengguna, 0, -strlen($akhiran)) : $this->nama_pengguna;
    }

    /** Halaman pertama setelah masuk: pemilik ke Beranda, pekerja ke Catat jual. */
    /** Pemilik ke Beranda, atau ke Panduan awal bila panduan belum selesai (layar/panduan-awal.md); pekerja ke Catat jual. */
    public function halamanAwal(): string
    {
        if (! $this->adalahPemilik()) {
            return route('jual');
        }

        return $this->toko && ! $this->toko->panduan_selesai_pada ? route('panduan') : route('beranda');
    }

    /**
     * Nama pengguna yang disimpan: "<nama pendek>.<slug toko>" (Keputusan 1, kode toko = slug).
     */
    public static function namaPenggunaUntuk(string $namaPendek, Toko $toko): string
    {
        return mb_strtolower(trim($namaPendek)).'.'.$toko->slug;
    }

    /** Nomor HP disimpan hanya angka, awalan 62 diubah ke 0. */
    public static function normalkanNoHp(?string $noHp): ?string
    {
        if ($noHp === null) {
            return null;
        }

        $angka = preg_replace('/\D+/', '', $noHp);
        if (str_starts_with($angka, '62')) {
            $angka = '0'.substr($angka, 2);
        }

        return $angka === '' ? null : $angka;
    }
}
