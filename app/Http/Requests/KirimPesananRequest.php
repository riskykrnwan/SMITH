<?php

namespace App\Http\Requests;

use App\Models\Pengguna;
use App\Providers\AppServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Validator;

/**
 * Data pemesan di halaman toko publik (layar/toko-online.md "Perilaku dan validasi").
 * Barang dan jumlah datang dari keranjang di sesi server (bukan dari form) dan diperiksa lagi oleh PesananService.
 * Kolom "situs" adalah jebakan robot (honeypot): tersembunyi dari manusia, harus kosong.
 */
class KirimPesananRequest extends FormRequest
{
    public const PESAN_JEBAKAN = 'Pesanan tidak bisa dikirim. Muat ulang halaman lalu coba lagi.';

    public const PESAN_NO_HP = 'Nomor HP harus 10 sampai 15 angka, diawali 08 atau 62.';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rapi = fn ($v) => is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v)) : $v;

        $this->merge([
            'nama_pelanggan' => $rapi($this->input('nama_pelanggan')),
            'no_hp' => $rapi($this->input('no_hp')),
            'alamat_antar' => $rapi($this->input('alamat_antar')) ?: null,
            'catatan' => $rapi($this->input('catatan')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_pelanggan' => ['required', 'string', 'min:2', 'max:120'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[\d\s+\-().]+$/'],
            'cara_terima' => ['required', 'in:ambil,antar'],
            'alamat_antar' => ['nullable', 'required_if:cara_terima,antar', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'situs' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_pelanggan.required' => 'Isi nama Anda.',
            'nama_pelanggan.min' => 'Nama paling sedikit 2 huruf.',
            'nama_pelanggan.max' => 'Nama paling panjang 120 karakter.',
            'no_hp.required' => 'Isi nomor HP atau WhatsApp.',
            'no_hp.max' => self::PESAN_NO_HP,
            'no_hp.regex' => 'Nomor HP hanya berisi angka, mis. 0812 3456 7890.',
            'cara_terima.*' => 'Pilih Ambil di toko atau Diantar.',
            'alamat_antar.required_if' => 'Isi alamat antar, karena Anda memilih Diantar.',
            'alamat_antar.max' => 'Alamat paling panjang 255 karakter.',
            'catatan.max' => 'Catatan paling panjang 255 karakter.',
            'situs.prohibited' => self::PESAN_JEBAKAN,
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $batas = $this->batas();
                if (RateLimiter::tooManyAttempts($this->kunciBatas(), $batas->maxAttempts)) {
                    $validator->errors()->add('keranjang', AppServiceProvider::PESAN_PESANAN_DIBATASI);

                    return;
                }

                if ($validator->errors()->has('no_hp')) {
                    return;
                }
                // Awalan 08 atau 62, 10 sampai 15 angka (disimpan dengan awalan 0).
                $angka = preg_replace('/\D+/', '', (string) $this->input('no_hp'));
                if (! preg_match('/^(08|628)\d+$/', $angka) || ! preg_match('/^0\d{9,14}$/', (string) $this->noHp())) {
                    $validator->errors()->add('no_hp', self::PESAN_NO_HP);
                }
            },
        ];
    }

    /** Pembatas "pesanan-online" (AppServiceProvider): 5 pesanan per 10 menit per IP. */
    public function batas(): Limit
    {
        return RateLimiter::limiter('pesanan-online')($this);
    }

    public function kunciBatas(): string
    {
        return 'pesanan-online|'.$this->batas()->key;
    }

    /** Dipanggil setelah pesanan benar-benar dibuat. */
    public function catatPesanan(): void
    {
        RateLimiter::hit($this->kunciBatas(), $this->batas()->decaySeconds);
    }

    public function noHp(): ?string
    {
        return Pengguna::normalkanNoHp((string) $this->input('no_hp'));
    }

    /** @return array{nama_pelanggan: string, no_hp: string, cara_terima: string, alamat_antar: ?string, catatan: ?string} */
    public function pemesan(): array
    {
        $v = $this->validated();

        return [
            'nama_pelanggan' => $v['nama_pelanggan'],
            'no_hp' => (string) $this->noHp(),
            'cara_terima' => $v['cara_terima'],
            'alamat_antar' => $v['cara_terima'] === 'antar' ? ($v['alamat_antar'] ?? null) : null,
            'catatan' => $v['catatan'] ?? null,
        ];
    }
}
