<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Foto barang lolos validasi jenis berkas tetapi tidak bisa dibaca atau disimpan ulang oleh GD (mis. berkas rusak).
 * Pesannya ditulis untuk pengguna dan ditampilkan di bawah kolom foto.
 */
class FotoBarangException extends RuntimeException
{
}
