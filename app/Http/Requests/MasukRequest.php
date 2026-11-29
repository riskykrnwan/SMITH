<?php

namespace App\Http\Requests;

use App\Models\Pengguna;
use App\Models\Scopes\TokoScope;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Masuk dengan nama pengguna atau nomor HP + kata sandi (keamanan.md kontrol 1, 2, dan pembatasan percobaan).
 */
class MasukRequest extends FormRequest
{
    public const BATAS_PERCOBAAN = 5;

    public const DETIK_TUNGGU = 60;

    public const PESAN_GAGAL = 'Nama pengguna atau kata sandi tidak cocok.';

    /** Kunci sesi (flash) berisi sisa detik penguncian, untuk keadaan terkunci di layar Masuk. */
    public const SESI_TUNGGU = 'masuk_tunggu_detik';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Nama pengguna selalu huruf kecil tanpa spasi (<nama pendek>.<slug toko>, SimpanPekerjaRequest dan
     * PendaftaranService), dan nomor HP disimpan hanya angka. Keyboard HP sering menambah spasi setelah titik
     * ("kasir1. berkah-jaya") dan membuat huruf pertama besar, jadi semua spasi (termasuk spasi tak terputus dan
     * spasi lebar nol) dibuang dan hurufnya dikecilkan sebelum dicek. Batas percobaan dan log ikut memakai nilai
     * ini. Kata sandi tidak diubah sama sekali.
     */
    protected function prepareForValidation(): void
    {
        $nama = $this->input('nama_pengguna');

        if (is_string($nama)) {
            $this->merge([
                'nama_pengguna' => mb_strtolower(preg_replace('/[\s\p{Z}\x{200B}-\x{200D}\x{2060}\x{FEFF}]+/u', '', $nama) ?? $nama),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'nama_pengguna' => ['required', 'string', 'max:60'],
            'kata_sandi' => ['required', 'string', 'max:255'],
            'tetap_masuk' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_pengguna.required' => 'Isi nama pengguna atau nomor HP.',
            'kata_sandi.required' => 'Isi kata sandi.',
        ];
    }

    /**
     * Pesan galat tidak menyebut kolom mana yang salah. Akun nonaktif ditolak dengan pesan yang sama.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->pastikanTidakDibatasi();

        $pengguna = $this->cariPengguna((string) $this->string('nama_pengguna')->trim());

        $cocok = $pengguna !== null
            && Hash::check((string) $this->input('kata_sandi'), $pengguna->kata_sandi)
            && $pengguna->aktif();

        if (! $cocok) {
            RateLimiter::hit($this->kunciBatas(), self::DETIK_TUNGGU);

            // Jejak tanpa kata sandi (keamanan.md).
            Log::warning('Masuk gagal', [
                'nama_pengguna' => (string) $this->string('nama_pengguna')->trim()->limit(60),
                'ip' => $this->ip(),
            ]);

            throw ValidationException::withMessages(['nama_pengguna' => self::PESAN_GAGAL]);
        }

        RateLimiter::clear($this->kunciBatas());

        Auth::login($pengguna, $this->boolean('tetap_masuk'));
    }

    private function cariPengguna(string $isian): ?Pengguna
    {
        if ($isian === '') {
            return null;
        }

        $noHp = Pengguna::normalkanNoHp($isian);

        return Pengguna::withoutGlobalScope(TokoScope::class)
            ->where(function ($query) use ($isian, $noHp) {
                $query->where('nama_pengguna', mb_strtolower($isian));

                if ($noHp !== null && strlen($noHp) >= 8 && preg_match('/^[\d\s+\-().]+$/', $isian)) {
                    $query->orWhere('no_hp', $noHp);
                }
            })
            ->first();
    }

    /** @throws ValidationException */
    private function pastikanTidakDibatasi(): void
    {
        if (! RateLimiter::tooManyAttempts($this->kunciBatas(), self::BATAS_PERCOBAAN)) {
            return;
        }

        event(new Lockout($this));

        $detik = max(1, RateLimiter::availableIn($this->kunciBatas()));

        // Jejak penguncian (tanpa kata sandi). Lama tunggu dikirim ke layar untuk hitung mundur tombol Masuk.
        Log::warning('Masuk terkunci', [
            'nama_pengguna' => (string) $this->string('nama_pengguna')->trim()->limit(60),
            'detik' => $detik,
            'ip' => $this->ip(),
        ]);
        $this->session()->flash(self::SESI_TUNGGU, $detik);

        throw ValidationException::withMessages([
            'nama_pengguna' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$detik} detik.",
        ])->status(429);
    }

    /** Per nama pengguna + IP (keamanan.md). */
    public function kunciBatas(): string
    {
        return 'masuk|'.Str::transliterate(Str::lower((string) $this->string('nama_pengguna')->trim())).'|'.$this->ip();
    }
}
