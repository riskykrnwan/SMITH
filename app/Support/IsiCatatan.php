<?php

namespace App\Support;

/**
 * Isi Catatan toko disimpan sebagai teks biasa (layar/catatan-toko.md "Perilaku"). Untuk ditampilkan, isi dipecah
 * menjadi paragraf dan langkah bernomor (baris yang diawali "1." atau "1)"). Hasilnya hanya data teks: view
 * menampilkannya dengan {{ }}, jadi tag HTML dari pengguna tampil sebagai teks dan tidak pernah dijalankan.
 *
 * Nama layar WarungKita di dalam teks (mis. "Barang masuk") ditandai tebal, seperti di desain.
 */
final class IsiCatatan
{
    /**
     * @return array<int, array{jenis: 'paragraf', bagian: array<int, array{teks: string, tebal: bool}>}
     *     |array{jenis: 'langkah', butir: array<int, array{nomor: int, bagian: array<int, array{teks: string, tebal: bool}>}>}>
     */
    public static function urai(string $isi): array
    {
        $blok = [];

        foreach (preg_split('/\R/u', $isi) as $baris) {
            $baris = trim($baris);
            if ($baris === '') {
                continue;
            }

            if (preg_match('/^(\d{1,3})[.)]\s*(.+)$/u', $baris, $m)) {
                $butir = ['nomor' => (int) $m[1], 'bagian' => self::bagian($m[2])];
                $akhir = array_key_last($blok);
                if ($akhir !== null && $blok[$akhir]['jenis'] === 'langkah') {
                    $blok[$akhir]['butir'][] = $butir;
                } else {
                    $blok[] = ['jenis' => 'langkah', 'butir' => [$butir]];
                }

                continue;
            }

            $blok[] = ['jenis' => 'paragraf', 'bagian' => self::bagian($baris)];
        }

        return $blok;
    }

    /**
     * Pecah satu baris menjadi potongan biasa dan potongan tebal (nama layar).
     *
     * @return array<int, array{teks: string, tebal: bool}>
     */
    public static function bagian(string $teks): array
    {
        $nama = collect(Menu::layarTerkait())->values()->push('Catatan toko')
            ->sortByDesc(fn (string $n) => mb_strlen($n))
            ->map(fn (string $n) => preg_quote($n, '/'))
            ->implode('|');

        $potong = preg_split('/\b('.$nama.')\b/u', $teks, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        return array_map(fn (string $p, int $i) => ['teks' => $p, 'tebal' => preg_match('/^('.$nama.')$/u', $p) === 1],
            $potong, array_keys($potong));
    }
}
