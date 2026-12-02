<?php

namespace App\Controllers\Portal;

use App\Models\ETiketModel;
use App\Models\PembayaranModel;
use App\Models\PemesananModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Pesanan extends PortalController
{
    public function index(): string
    {
        $f     = ['status' => (string) $this->request->getGet('status'), 'acara' => (int) $this->request->getGet('acara'), 'q' => (string) $this->request->getGet('q')];
        $model = model(PemesananModel::class);

        return view('portal/pesanan/index', [
            'title' => 'Pesanan', 'rows' => $model->daftar($f, $this->lingkup())->paginate(12), 'pager' => $model->pager,
            'f' => $f, 'acara' => $this->pilihanAcara(),
        ]);
    }

    public function detail(int $id): string
    {
        $p = model(PemesananModel::class)->daftar([], $this->lingkup())->where('pemesanan.id', $id)->first() ?? throw PageNotFoundException::forPageNotFound();

        return view('portal/pesanan/detail', [
            'title' => 'Pesanan ' . $p['kode'], 'p' => $p,
            'item'  => model(PemesananModel::class)->item($id),
            'bayar' => model(PembayaranModel::class)->where('pemesanan_id', $id)->first(),
            'tiket' => model(ETiketModel::class)->lengkap()->where('pemesanan.id', $id)->findAll(),
        ]);
    }
}
