<?php

namespace App\Controllers;

use App\Models\AcaraModel;
use App\Models\KategoriAcaraModel;
use App\Models\TiketModel;
use App\Services\PemesananService;
use CodeIgniter\Exceptions\PageNotFoundException;

class Acara extends BaseController
{
    public function index(): string
    {
        $f = [
            'q'          => trim((string) $this->request->getGet('q')),
            'kategori'   => (string) $this->request->getGet('kategori'),
            'kota'       => (string) $this->request->getGet('kota'),
            'waktu'      => (string) $this->request->getGet('waktu'),
            'harga_maks' => (int) $this->request->getGet('harga_maks'),
            'gratis'     => $this->request->getGet('gratis') === '1',
            'urut'       => (string) $this->request->getGet('urut'),
        ];
        $model = model(AcaraModel::class);

        return view('publik/katalog', [
            'title'    => 'Jelajahi Acara',
            'acara'    => $model->katalog($f)->paginate(9),
            'pager'    => $model->pager,
            'total'    => $model->pager->getTotal(),
            'filter'   => $f,
            'kategori' => model(KategoriAcaraModel::class)->denganJumlah(),
            'kota'     => model(AcaraModel::class)->kota(),
        ]);
    }

    public function detail(string $slug): string
    {
        $acara = PemesananService::acaraTerbit($slug) ?? throw PageNotFoundException::forPageNotFound();

        return view('publik/detail', [
            'title' => $acara['nama'],
            'acara' => $acara,
            'tiket' => model(TiketModel::class)->untukAcara((int) $acara['id'], true),
        ]);
    }
}
