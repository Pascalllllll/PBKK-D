<?php

namespace App\Controllers\Portal;

use App\Models\TiketModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Kategori tiket per acara. */
class Tiket extends PortalController
{
    private TiketModel $model;

    public function __construct()
    {
        $this->model = model(TiketModel::class);
    }

    public function index(int $acaraId): string
    {
        $a = $this->acara($acaraId);

        return view('portal/tiket/index', ['title' => 'Kategori Tiket', 'a' => $a, 'rows' => $this->model->untukAcara($acaraId), 't' => null]);
    }

    public function ubah(int $id): string
    {
        $t = $this->tiket($id);
        $a = $this->acara((int) $t['acara_id']);

        return view('portal/tiket/index', ['title' => 'Kategori Tiket', 'a' => $a, 'rows' => $this->model->untukAcara((int) $a['id']), 't' => $t]);
    }

    public function simpan(int $acaraId)
    {
        $a    = $this->acara($acaraId);
        $data = $this->input() + ['acara_id' => $acaraId];
        if (! $this->model->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $this->model->errors());
        }

        return redirect()->to(url_to('portal.tiket', $acaraId))->with('success', "Tiket {$data['nama']} ditambahkan ke {$a['nama']}.");
    }

    public function perbarui(int $id)
    {
        $t    = $this->tiket($id);
        $data = $this->input();
        // Kuota tidak boleh lebih kecil dari tiket yang sudah dipesan dan terjual
        if ((int) $data['kuota'] < $t['dipesan'] + $t['terjual']) {
            return redirect()->back()->withInput()->with('errors', ['kuota' => 'Kuota minimal ' . ($t['dipesan'] + $t['terjual']) . ' (sudah dipesan dan terjual).']);
        }
        if (! $this->model->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $this->model->errors());
        }

        return redirect()->to(url_to('portal.tiket', $t['acara_id']))->with('success', "Tiket {$data['nama']} diperbarui.");
    }

    /** Menghentikan atau membuka lagi penjualan satu kategori tiket. */
    public function status(int $id)
    {
        $t = $this->tiket($id);
        $this->model->update($id, ['aktif' => $t['aktif'] ? 0 : 1]);

        return redirect()->to(url_to('portal.tiket', $t['acara_id']))->with('success', "Penjualan {$t['nama']} " . ($t['aktif'] ? 'dihentikan.' : 'dibuka kembali.'));
    }

    private function tiket(int $id): array
    {
        $t = $this->model->find($id) ?? throw PageNotFoundException::forPageNotFound();
        $this->acara((int) $t['acara_id']); // cek kepemilikan acara

        return $t;
    }

    private function input(): array
    {
        $waktu = static fn ($v) => $v ? date('Y-m-d H:i:s', strtotime($v)) : null;

        return [
            'nama'             => trim((string) $this->request->getPost('nama')),
            'deskripsi'        => trim((string) $this->request->getPost('deskripsi')) ?: null,
            'harga'            => (string) $this->request->getPost('harga'),
            'kuota'            => (string) $this->request->getPost('kuota'),
            'maks_per_pesanan' => (string) $this->request->getPost('maks_per_pesanan'),
            'mulai_jual'       => $waktu($this->request->getPost('mulai_jual')),
            'akhir_jual'       => $waktu($this->request->getPost('akhir_jual')),
        ];
    }
}
