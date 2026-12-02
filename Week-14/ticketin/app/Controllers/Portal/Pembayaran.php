<?php

namespace App\Controllers\Portal;

use App\Models\LogPembayaranModel;
use App\Models\PembayaranModel;
use App\Services\BisnisException;
use App\Services\PembayaranService;
use CodeIgniter\Exceptions\PageNotFoundException;

class Pembayaran extends PortalController
{
    public function index(): string
    {
        $f = ['status' => (string) $this->request->getGet('status'), 'q' => (string) $this->request->getGet('q')];
        $m = model(PembayaranModel::class);

        return view('portal/pembayaran/index', ['title' => 'Pembayaran', 'rows' => $m->daftar($f)->paginate(12), 'pager' => $m->pager, 'f' => $f]);
    }

    public function detail(int $id): string
    {
        $b = model(PembayaranModel::class)->daftar()->where('pembayaran.id', $id)->first() ?? throw PageNotFoundException::forPageNotFound();

        return view('portal/pembayaran/detail', [
            'title' => 'Pembayaran ' . $b['referensi'], 'b' => $b,
            'log'   => model(LogPembayaranModel::class)->where('pembayaran_id', $id)->orderBy('id', 'DESC')->findAll(),
        ]);
    }

    /** Verifikasi manual, mis. setelah admin memeriksa mutasi rekening. Memakai pelunasan yang sama dengan webhook. */
    public function verifikasi(int $id)
    {
        $b = model(PembayaranModel::class)->daftar()->where('pembayaran.id', $id)->first() ?? throw PageNotFoundException::forPageNotFound();
        try {
            (new PembayaranService())->lunasi((int) $b['pemesanan_id'], user('id'));
        } catch (BisnisException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
        catat_aktivitas('verifikasi_bayar', "Verifikasi manual {$b['referensi']} ({$b['kode']})");

        return redirect()->to(url_to('portal.pembayaran.detail', $id))->with('success', "Pembayaran {$b['kode']} diverifikasi. E-ticket sudah terbit.");
    }
}
