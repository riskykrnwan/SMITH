<?php

namespace App\Http\Requests\Concerns;

use App\Models\Pengguna;
use App\Models\Scopes\TokoScope;
use App\Rules\NomorHp;
use Illuminate\Validation\Validator;

/**
 * Aturan nama pengguna dan nomor HP yang sama untuk akun pemilik (UbahAkunRequest) dan akun pekerja
 * (SimpanPekerjaRequest, Panduan awal). Lihat database.md Keputusan 1.
 *
 * Yang diterima dari form hanya bagian depan (nama_pendek). Bagian toko selalu dari slug toko pengguna yang masuk,
 * jadi nama_pengguna, slug, atau toko_id yang dikirim langsung ke server tidak berpengaruh.
 */
trait AturanAkun
{
    /** Bagian depan nama pengguna: huruf kecil, angka, titik, dan strip. */
    public const POLA_NAMA_PENDEK = '/\A[a-z0-9.\-]{3,30}\z/';

    /** Akun yang sedang diubah, atau null saat membuat akun. */
    abstract protected function akun(): ?Pengguna;

    /** Spasi dirapikan dan nama pengguna dijadikan huruf kecil (papan ketik HP sering membuat huruf pertama besar). */
    protected function rapikanAkun(): void
    {
        $rapi = fn ($v) => is_string($v) ? trim((string) preg_replace('/\s+/u', ' ', $v)) : $v;
        $pendek = $this->input('nama_pendek');

        $this->merge([
            'nama' => $rapi($this->input('nama')),
            'nama_pendek' => is_string($pendek) ? mb_strtolower(trim($pendek)) : $pendek,
            'no_hp' => $rapi($this->input('no_hp')) ?: null,
        ]);
    }

    /** Nama yang tidak diubah tidak diperiksa polanya: akun lama boleh memakai garis bawah. */
    protected function aturanNamaPendek(): array
    {
        $tetap = $this->akun() !== null && $this->namaPendek() === $this->akun()->namaPendek();

        return ['required', 'string', ...($tetap ? [] : ['regex:'.self::POLA_NAMA_PENDEK])];
    }

    /** Nomor yang tidak diubah tidak diperiksa lagi. */
    protected function aturanNoHp(): array
    {
        $tetap = $this->noHp() !== null && ! $this->noHpBerubah();

        return ['string', 'max:20', ...($tetap ? [] : [new NomorHp])];
    }

    protected function pesanAkun(): array
    {
        return [
            'nama.max' => 'Nama paling panjang 120 karakter.',
            'nama_pendek.regex' => 'Nama pengguna 3 sampai 30 karakter: huruf kecil, angka, titik, atau strip.',
            'no_hp.max' => NomorHp::PESAN,
        ];
    }

    /** Nama pengguna lengkap dan nomor HP harus unik di semua toko. */
    protected function pastikanUnik(Validator $validator): void
    {
        $errors = $validator->errors();
        $terpakai = fn (string $kolom, string $nilai) => Pengguna::withoutGlobalScope(TokoScope::class)
            ->where($kolom, $nilai)
            ->when($this->akun(), fn ($q, $akun) => $q->whereKeyNot($akun->id))
            ->exists();

        if (! $errors->has('nama_pendek') && $terpakai('nama_pengguna', (string) $this->namaPengguna())) {
            $errors->add('nama_pendek', 'Nama pengguna ini sudah dipakai. Pilih nama lain, mis. '.$this->namaPendek().'2.');
        }

        if (! $errors->has('no_hp') && $this->noHp() !== null && $terpakai('no_hp', $this->noHp())) {
            $errors->add('no_hp', 'Nomor HP ini sudah dipakai akun lain.');
        }
    }

    public function namaPendek(): ?string
    {
        return is_string($this->input('nama_pendek')) ? $this->input('nama_pendek') : null;
    }

    /** Nama pengguna lengkap yang disimpan: <nama pendek>.<slug toko>. Bagian toko tidak pernah dari isian. */
    public function namaPengguna(): ?string
    {
        $pendek = $this->namaPendek();

        return match (true) {
            $pendek === null => null,
            $pendek === $this->akun()?->namaPendek() => $this->akun()->nama_pengguna,
            default => Pengguna::namaPenggunaUntuk($pendek, $this->user()->toko),
        };
    }

    /** Hanya angka, awalan 62 jadi 0, sama seperti saat daftar. */
    public function noHp(): ?string
    {
        return is_string($this->input('no_hp')) ? Pengguna::normalkanNoHp($this->input('no_hp')) : null;
    }

    public function namaPenggunaBerubah(): bool
    {
        return $this->namaPengguna() !== $this->akun()?->nama_pengguna;
    }

    public function noHpBerubah(): bool
    {
        return $this->noHp() !== Pengguna::normalkanNoHp($this->akun()?->no_hp);
    }

    /** Data masuk yang berubah saja, siap untuk fill(). */
    public function dataMasukBaru(): array
    {
        return array_merge(
            $this->namaPenggunaBerubah() ? ['nama_pengguna' => $this->namaPengguna()] : [],
            $this->noHpBerubah() ? ['no_hp' => $this->noHp()] : [],
        );
    }
}
