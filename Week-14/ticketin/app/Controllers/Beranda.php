<?php

namespace App\Controllers;

use App\Models\AcaraModel;
use App\Models\KategoriAcaraModel;

class Beranda extends BaseController
{
    public function index(): string
    {
        $acara = model(AcaraModel::class);

        return view('publik/beranda', [
            'title'    => 'Ticketin',
            'kategori' => model(KategoriAcaraModel::class)->denganJumlah(),
            'populer'  => $acara->katalog(['urut' => 'terlaris'])->findAll(4),
            'terdekat' => model(AcaraModel::class)->katalog([])->findAll(8),
            'kota'     => $acara->kota(),
        ]);
    }

    public function tidakDitemukan(): string
    {
        $this->response->setStatusCode(404);

        return view('errors/tidak_ditemukan', ['title' => 'Halaman tidak ditemukan']);
    }
}
