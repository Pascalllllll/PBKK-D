<?php

namespace App\Controllers;

use App\Libraries\Pdf;
use App\Models\ETiketModel;
use App\Models\PembayaranModel;
use App\Models\PemesananModel;
use App\Services\BisnisException;
use App\Services\PembayaranService;
use App\Services\PemesananService;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Riwayat dan detail pesanan milik pelanggan. */
class Pesanan extends BaseController
{
    public function index(): string
    {
        $model  = model(PemesananModel::class);
        $status = (string) $this->request->getGet('status');

        return view('pelanggan/pesanan', [
            'title'  => 'Pesanan Saya',
            'rows'   => $model->daftar(['user' => user('id'), 'status' => $status])->paginate(10),
            'pager'  => $model->pager,
            'status' => $status,
        ]);
    }

    public function detail(string $kode): string
    {
        $p = $this->milik($kode);

        return view('pelanggan/pesanan_detail', [
            'title'  => 'Pesanan ' . $p['kode'],
            'p'      => $p,
            'item'   => model(PemesananModel::class)->item((int) $p['id']),
            'bayar'  => model(PembayaranModel::class)->where('pemesanan_id', $p['id'])->first(),
            'tiket'  => model(ETiketModel::class)->lengkap()->where('pemesanan.id', $p['id'])->findAll(),
        ]);
    }

    /**
     * Tombol "Bayar" di mode sandbox. Payload dibuat dan ditandatangani seperti callback gateway,
     * lalu diproses oleh fungsi yang sama dengan webhook, jadi alurnya identik.
     */
    public function bayar(string $kode)
    {
        $p     = $this->milik($kode);
        $bayar = model(PembayaranModel::class)->where('pemesanan_id', $p['id'])->first();
        [, $hasil] = (new PembayaranService())->terimaNotifikasi(PembayaranService::payloadSandbox($bayar), $this->request->getIPAddress());

        return redirect()->to(url_to('pesanan.detail', $kode))->with(
            $hasil === 'paid' ? 'success' : 'error',
            $hasil === 'paid' ? 'Pembayaran diterima. E-ticket sudah terbit.' : 'Pembayaran tidak bisa diproses: pesanan sudah tidak menunggu pembayaran.',
        );
    }

    public function batal(string $kode)
    {
        $p = $this->milik($kode);
        try {
            (new PemesananService())->batal((int) $p['id']);
        } catch (BisnisException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(url_to('pesanan.detail', $kode))->with('success', 'Pesanan dibatalkan. Kuota tiket dikembalikan.');
    }

    /** Bukti transaksi (PDF), hanya untuk pesanan lunas. */
    public function bukti(string $kode)
    {
        $p = $this->milik($kode);
        if ($p['status'] !== 'lunas') {
            throw PageNotFoundException::forPageNotFound();
        }
        $pdf = Pdf::dariView('pdf/bukti', [
            'p'     => $p,
            'item'  => model(PemesananModel::class)->item((int) $p['id']),
            'bayar' => model(PembayaranModel::class)->where('pemesanan_id', $p['id'])->first(),
        ]);

        return $this->response->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="bukti-' . $kode . '.pdf"')->setBody($pdf);
    }

    /** Pesanan orang lain dianggap tidak ada. */
    private function milik(string $kode): array
    {
        return model(PemesananModel::class)->daftar(['user' => user('id')])->where('pemesanan.kode', $kode)->first()
            ?? throw PageNotFoundException::forPageNotFound();
    }
}
