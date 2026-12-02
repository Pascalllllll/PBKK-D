<?php

namespace App\Controllers;

use App\Services\PembayaranService;

/** Endpoint callback payment gateway. Menerima JSON atau form, menjawab JSON. */
class Webhook extends BaseController
{
    public function pembayaran()
    {
        $json    = str_contains($this->request->getHeaderLine('Content-Type'), 'json');
        $payload = $json ? json_decode((string) $this->request->getBody(), true) : $this->request->getPost();
        [$kode, $hasil] = (new PembayaranService())->terimaNotifikasi((array) $payload, $this->request->getIPAddress());

        return $this->response->setStatusCode($kode)->setJSON(['ok' => $kode === 200, 'result' => $hasil]);
    }
}
