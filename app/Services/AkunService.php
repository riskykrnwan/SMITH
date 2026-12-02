<?php

namespace App\Services;

use App\Http\Requests\SimpanAkunPemasokRequest;
use App\Http\Requests\SimpanPekerjaRequest;
use App\Models\Pemasok;
use App\Models\Pengguna;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Akun pengguna: membuat akun pekerja (Pengaturan dan Panduan awal) dan mengeluarkan akun dari perangkat lain
 * (keamanan.md kontrol 4, kebijakan 2 dan 3).
 *
 * Lapisan yang dipakai:
 * - middleware auth.session (AuthenticateSession): sesi dan cookie "tetap masuk" yang menyimpan hash kata sandi
 *   lama ditolak pada permintaan berikutnya setelah kata sandi diganti;
 * - PastikanAkunAktif: akun nonaktif dikeluarkan pada permintaan berikutnya;
 * - di sini: remember token diganti (cookie "tetap masuk" lama tidak berlaku) dan baris sesi di tabel sessions
 *   dihapus (driver database), supaya akun benar-benar keluar dari semua perangkat.
 */
class AkunService
{
    /**
     * Buat akun pekerja dari isian yang sudah lolos SimpanPekerjaRequest (Pengaturan dan Panduan awal).
     * Nama pengguna disimpan sebagai <nama pendek>.<slug toko> (Keputusan 1). Dicatat di log tanpa kata sandi
     * dan tanpa nomor HP.
     */
    public function buatPekerja(SimpanPekerjaRequest $request): Pengguna
    {
        $v = $request->validated();
        $pekerja = Pengguna::create([
            'toko_id' => $request->user()->toko_id,
            'nama' => $v['nama'],
            'nama_pengguna' => $request->namaPengguna(),
            'no_hp' => $request->noHp(),
            'kata_sandi' => $v['kata_sandi'],
            'peran' => Pengguna::PEKERJA,
            'jabatan' => $v['jabatan'],
            'status' => 'aktif',
        ]);

        Log::info('Akun pekerja dibuat', ['toko_id' => $pekerja->toko_id, 'pengguna_id' => $pekerja->id, 'oleh' => $request->user()->id]);

        return $pekerja;
    }

    /**
     * Simpan perubahan akun yang sudah lolos validasi. Dua perubahan bersamaan bisa memilih nama pengguna atau
     * nomor HP yang sama; indeks unik menolak salah satunya dan pengguna melihat pesan, bukan halaman galat.
     *
     * @throws ValidationException
     */
    public function simpan(Pengguna $pengguna): void
    {
        try {
            $pengguna->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'nama_pendek' => 'Nama pengguna atau nomor HP ini baru saja dipakai akun lain. Coba lagi.',
            ]);
        }
    }

    /**
     * Akun masuk untuk satu pemasok (layar/pemasok-masuk.md). Toko dan pemasok diambil dari pemasoknya, bukan dari
     * isian. Nama akun mengikuti nama pemasok; tanpa nomor HP, jadi pemasok masuk dengan nama pengguna.
     *
     * @throws \Illuminate\Validation\ValidationException bila pemasok ini atau nama pengguna itu baru saja dipakai
     */
    public function buatPemasok(Pemasok $pemasok, SimpanAkunPemasokRequest $request): Pengguna
    {
        $akun = new Pengguna([
            'toko_id' => $pemasok->toko_id,
            'pemasok_id' => $pemasok->id,
            'nama' => $pemasok->nama,
            'nama_pengguna' => $request->namaPengguna(),
            'kata_sandi' => $request->validated('kata_sandi'),
            'peran' => Pengguna::PEMASOK,
            'status' => 'aktif',
        ]);
        $this->simpan($akun);

        Log::info('Akun pemasok dibuat', ['toko_id' => $akun->toko_id, 'pengguna_id' => $akun->id, 'oleh' => $request->user()->id]);

        return $akun;
    }

    /** @param  string|null  $kecualiSesi  id sesi yang dibiarkan (perangkat yang sedang dipakai pemilik akun) */
    public function keluarkanDariSemuaPerangkat(Pengguna $pengguna, ?string $kecualiSesi = null): void
    {
        $pengguna->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $pengguna->id)
                ->when($kecualiSesi, fn ($q, $id) => $q->where('id', '!=', $id))
                ->delete();
        }
    }
}
