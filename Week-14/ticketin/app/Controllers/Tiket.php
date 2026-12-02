<?php

namespace App\Controllers;

use App\Libraries\Pdf;
use App\Models\ETiketModel;
use App\Services\ETiketService;
use CodeIgniter\Exceptions\PageNotFoundException;

/** E-ticket milik pelanggan. */
class Tiket extends BaseController
{
    public function index(): string
    {
        $semua = model(ETiketModel::class)->lengkap()->where('pemesanan.user_id', user('id'))->where('pemesanan.status', 'lunas')
            ->orderBy('acara.tanggal')->orderBy('e_tiket.id')->findAll();
        $kini  = date('Y-m-d');

        return view('pelanggan/tiket', [
            'title'    => 'Tiket Saya',
            'mendatang' => array_filter($semua, static fn ($t) => $t['tanggal'] >= $kini),
            'lewat'    => array_filter($semua, static fn ($t) => $t['tanggal'] < $kini),
        ]);
    }

    public function detail(string $kode): string
    {
        $t = $this->milik($kode);

        return view('pelanggan/tiket_detail', ['title' => 'E-Ticket ' . $t['kode'], 't' => $t, 'qr' => ETiketService::qr($t['token_qr'])]);
    }

    public function pdf(string $kode)
    {
        $t   = $this->milik($kode);
        $pdf = Pdf::dariView('pdf/eticket', [
            't'      => $t,
            'qr'     => ETiketService::qr($t['token_qr']),
            'poster' => Pdf::gambar($t['poster'] ? FCPATH . 'uploads/poster/' . $t['poster'] : null),
        ]);

        return $this->response->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="e-ticket-' . $t['kode'] . '.pdf"')->setBody($pdf);
    }

    private function milik(string $kode): array
    {
        return model(ETiketModel::class)->lengkap()
            ->where(['e_tiket.kode' => strtoupper($kode), 'pemesanan.user_id' => user('id'), 'pemesanan.status' => 'lunas'])->first()
            ?? throw PageNotFoundException::forPageNotFound();
    }
}
