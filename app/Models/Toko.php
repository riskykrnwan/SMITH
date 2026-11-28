<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Toko extends Model
{
    use HasFactory;

    protected $table = 'toko';

    protected $fillable = [
        'nama', 'jenis', 'lokasi', 'jam_buka', 'jam_tutup', 'paket',
        'uji_coba_sampai', 'slug', 'terima_pesanan_online',
    ];

    protected function casts(): array
    {
        return [
            'uji_coba_sampai' => 'date',
            'terima_pesanan_online' => 'boolean',
        ];
    }

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'toko_id');
    }

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'toko_id');
    }

    /** Pemilik toko (untuk tombol "Hubungi toko" di halaman status pelanggan). */
    public function pemilik(): ?Pengguna
    {
        return Pengguna::withoutGlobalScopes()->where('toko_id', $this->id)
            ->where('peran', Pengguna::PEMILIK)->where('status', 'aktif')->orderBy('id')->first();
    }

    /** "Buka 07.00 sampai 21.00" (toko-online.md, kepala halaman toko). */
    public function teksJam(): string
    {
        return 'Buka '.self::jamTampil($this->jam_buka).' sampai '.self::jamTampil($this->jam_tutup);
    }

    /** Buka menurut jam toko (WIB). Jam tutup lewat tengah malam juga dihitung. */
    public function sedangBuka(?Carbon $kini = null): bool
    {
        $kini = ($kini ?? Carbon::now())->format('H:i:s');
        $buka = (string) $this->jam_buka;
        $tutup = (string) $this->jam_tutup;

        return $buka <= $tutup
            ? $kini >= $buka && $kini < $tutup
            : $kini >= $buka || $kini < $tutup;
    }

    private static function jamTampil(?string $jam): string
    {
        return $jam ? str_replace(':', '.', substr($jam, 0, 5)) : '-';
    }
}
