<?php

namespace App\Filters;

use App\Services\PemesananService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Filter global: cek ulang session, lalu kedaluwarsakan pesanan yang lewat batas bayar. */
class IdentitasFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        service('autentikasi')->user();
        // Pengganti cron: stok dari pesanan yang tidak dibayar langsung kembali tersedia
        (new PemesananService())->kedaluwarsakan();
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (session('user') !== null && str_starts_with($response->getHeaderLine('Content-Type'), 'text/html')) {
            $response->setHeader('Cache-Control', 'no-store, private');
        }
    }
}
