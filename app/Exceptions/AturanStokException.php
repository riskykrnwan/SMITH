<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan stok atau transaksi. Pesannya ditulis untuk pengguna (bahasa Indonesia)
 * dan aman ditampilkan di bawah form.
 */
class AturanStokException extends RuntimeException
{
}
