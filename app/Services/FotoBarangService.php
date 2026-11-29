<?php

namespace App\Services;

use App\Exceptions\FotoBarangException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Foto barang unggahan pemilik (tahap 10). Disimpan di disk public, folder barang/{toko_id}/, nama acak.
 *
 * Setiap foto digambar ulang dengan GD: sisi terpanjang paling besar 800 px, disimpan sebagai WebP (JPEG bila
 * GD tidak mendukung WebP). Karena gambar dibuat ulang dari piksel, metadata EXIF (termasuk lokasi GPS dari
 * foto HP) dan isi lain yang menumpang di berkas asli tidak ikut tersimpan. Arah foto HP (EXIF Orientation)
 * diterapkan dulu ke piksel supaya foto tidak miring setelah EXIF dibuang.
 *
 * Validasi jenis dan ukuran berkas ada di SimpanBarangRequest; kelas ini menganggap berkasnya sudah lolos.
 */
class FotoBarangService
{
    public const DISK = 'public';

    public const SISI_MAKS = 800;

    private const MUTU = 82;

    /** Simpan foto untuk barang ini dan kembalikan path relatif di disk (untuk barang.foto_path). */
    public function simpan(UploadedFile $berkas, int $tokoId): string
    {
        $sumber = $this->buka($berkas);

        try {
            $sumber = $this->tegakkan($sumber, $berkas);
            $hasil = $this->perkecil($sumber);
        } finally {
            imagedestroy($sumber);
        }

        try {
            [$isi, $ekstensi] = $this->keluaran($hasil);
        } finally {
            imagedestroy($hasil);
        }

        $path = 'barang/'.$tokoId.'/'.Str::lower(Str::random(40)).'.'.$ekstensi;
        Storage::disk(self::DISK)->put($path, $isi);

        return $path;
    }

    /** Hapus berkas foto bila ada. Path kosong diabaikan. */
    public function hapus(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /** @return \GdImage */
    private function buka(UploadedFile $berkas)
    {
        $jalur = $berkas->getRealPath();
        $jenis = @getimagesize($jalur)[2] ?? null;

        $gambar = match ($jenis) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($jalur),
            IMAGETYPE_PNG => @imagecreatefrompng($jalur),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($jalur) : false,
            default => false,
        };

        if ($gambar === false) {
            throw new FotoBarangException('Foto ini tidak bisa dibaca. Coba foto lain.');
        }

        return $gambar;
    }

    /**
     * Terapkan EXIF Orientation (hanya JPEG) ke piksel.
     *
     * @param  \GdImage  $gambar
     * @return \GdImage
     */
    private function tegakkan($gambar, UploadedFile $berkas)
    {
        if (! function_exists('exif_read_data') || (@getimagesize($berkas->getRealPath())[2] ?? null) !== IMAGETYPE_JPEG) {
            return $gambar;
        }

        $arah = (int) (@exif_read_data($berkas->getRealPath())['Orientation'] ?? 1);

        if ($arah === 2 || $arah === 4) {
            imageflip($gambar, $arah === 2 ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL); // dibalik di tempat

            return $gambar;
        }

        $hasil = match ($arah) {
            3 => imagerotate($gambar, 180, 0),
            5 => $this->putarBalik($gambar, -90),
            6 => imagerotate($gambar, -90, 0),
            7 => $this->putarBalik($gambar, 90),
            8 => imagerotate($gambar, 90, 0),
            default => $gambar,
        };

        if ($hasil !== false && $hasil !== $gambar) {
            imagedestroy($gambar);

            return $hasil;
        }

        return $gambar;
    }

    /**
     * @param  \GdImage  $gambar
     * @return \GdImage|false
     */
    private function putarBalik($gambar, int $derajat)
    {
        $hasil = imagerotate($gambar, $derajat, 0);
        if ($hasil !== false) {
            imageflip($hasil, IMG_FLIP_HORIZONTAL);
        }

        return $hasil;
    }

    /**
     * Salin ke kanvas baru (sisi terpanjang paling besar SISI_MAKS). Selalu disalin, juga untuk foto kecil,
     * supaya yang tersimpan hanya piksel.
     *
     * @param  \GdImage  $sumber
     * @return \GdImage
     */
    private function perkecil($sumber)
    {
        $lebar = imagesx($sumber);
        $tinggi = imagesy($sumber);
        $skala = min(1, self::SISI_MAKS / max($lebar, $tinggi));
        $lebarBaru = max(1, (int) round($lebar * $skala));
        $tinggiBaru = max(1, (int) round($tinggi * $skala));

        $hasil = imagecreatetruecolor($lebarBaru, $tinggiBaru);

        if ($this->bisaWebp()) {
            // WebP menyimpan transparansi PNG.
            imagealphablending($hasil, false);
            imagesavealpha($hasil, true);
            imagefill($hasil, 0, 0, imagecolorallocatealpha($hasil, 0, 0, 0, 127));
        } else {
            // JPEG tanpa transparansi: latar putih.
            imagefill($hasil, 0, 0, imagecolorallocate($hasil, 255, 255, 255));
        }

        imagecopyresampled($hasil, $sumber, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebar, $tinggi);

        return $hasil;
    }

    /**
     * @param  \GdImage  $gambar
     * @return array{0: string, 1: string} isi berkas dan ekstensi
     */
    private function keluaran($gambar): array
    {
        ob_start();
        $webp = $this->bisaWebp();
        $berhasil = $webp ? imagewebp($gambar, null, self::MUTU) : imagejpeg($gambar, null, self::MUTU);
        $isi = (string) ob_get_clean();

        if (! $berhasil || $isi === '') {
            throw new FotoBarangException('Foto ini tidak bisa disimpan. Coba foto lain.');
        }

        return [$isi, $webp ? 'webp' : 'jpg'];
    }

    private function bisaWebp(): bool
    {
        return function_exists('imagewebp') && (gd_info()['WebP Support'] ?? false);
    }
}
