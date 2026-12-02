<?php

namespace App\Services;

use RuntimeException;

/** Pelanggaran aturan bisnis (stok habis, status tidak sesuai, ...). Pesannya aman ditampilkan ke pengguna. */
class BisnisException extends RuntimeException
{
}
