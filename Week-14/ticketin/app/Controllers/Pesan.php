<?php

namespace App\Controllers;

use App\Models\PembayaranModel;
use App\Models\TiketModel;
use App\Services\BisnisException;
use App\Services\PemesananService;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Checkout: data pemesan, nama peserta, metode bayar. */
class Pesan extends BaseController
{
    public function form(string $slug)
    {
        $acara  = PemesananService::acaraTerbit($slug) ?? throw PageNotFoundException::forPageNotFound();
        $tiket  = array_column(model(TiketModel::class)->untukAcara((int) $acara['id'], true), null, 'id');
        $jumlah = array_filter(array_map('intval', (array) ($this->request->getGet('jumlah') ?? old('jumlah') ?? [])), static fn ($q) => $q > 0);
        $jumlah = array_intersect_key($jumlah, $tiket);

        if ($jumlah === []) {
            return redirect()->to(url_to('acara.detail', $slug))->with('error', 'Pilih jumlah tiket terlebih dahulu.');
        }

        $baris    = [];
        $subtotal = 0;
        foreach ($jumlah as $id => $qty) {
            $baris[]   = $tiket[$id] + ['qty' => $qty];
            $subtotal += $tiket[$id]['harga'] * $qty;
        }

        return view('publik/checkout', [
            'title'    => 'Checkout',
            'acara'    => $acara,
            'baris'    => $baris,
            'jumlah'   => $jumlah,
            'subtotal' => $subtotal,
            'biaya'    => $subtotal > 0 ? (int) pengaturan('biaya_layanan') : 0,
            'metode'   => array_diff_key(PembayaranModel::METODE, ['gratis' => 1]),
        ]);
    }

    public function buat(string $slug)
    {
        $acara = PemesananService::acaraTerbit($slug) ?? throw PageNotFoundException::forPageNotFound();
        $rules = [
            'nama'      => ['label' => 'Nama pemesan', 'rules' => 'required|min_length[3]|max_length[100]'],
            'email'     => ['label' => 'Email', 'rules' => 'required|valid_email'],
            'telepon'   => ['label' => 'Nomor HP', 'rules' => 'required|regex_match[/^(\+62|0)8[0-9]{8,12}$/]'],
            'peserta.*' => ['label' => 'Nama peserta', 'rules' => 'required|min_length[3]|max_length[100]'],
            'metode'    => ['label' => 'Metode pembayaran', 'rules' => 'permit_empty|in_list[va_bca,va_bni,va_mandiri,qris]'],
        ];
        $pesan = [
            'telepon'   => ['regex_match' => 'Nomor HP harus diawali 08 atau +628.'],
            'peserta.*' => ['required' => 'Isi nama setiap peserta.', 'min_length' => 'Nama peserta minimal 3 huruf.'],
        ];
        if (! $this->validate($rules, $pesan)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $p = (new PemesananService())->buat(
                user('id'),
                $acara,
                (array) $this->request->getPost('jumlah'),
                ['nama' => trim($this->request->getPost('nama')), 'email' => strtolower(trim($this->request->getPost('email'))), 'telepon' => trim($this->request->getPost('telepon'))],
                array_map('trim', (array) $this->request->getPost('peserta')),
                (string) ($this->request->getPost('metode') ?: 'va_bca'),
            );
        } catch (BisnisException $e) {
            // Transaksi sudah di-rollback: tidak ada stok yang terkunci
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        catat_aktivitas('pesan', "Membuat pesanan {$p['kode']} untuk {$acara['nama']}");

        return redirect()->to(url_to('pesanan.detail', $p['kode']));
    }
}
