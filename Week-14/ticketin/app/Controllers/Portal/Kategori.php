<?php

namespace App\Controllers\Portal;

use App\Models\KategoriAcaraModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Kategori extends PortalController
{
    public function index(): string
    {
        return view('portal/kategori', ['title' => 'Kategori Acara', 'rows' => model(KategoriAcaraModel::class)->denganJumlah()]);
    }

    public function simpan()
    {
        return $this->proses(null);
    }

    public function perbarui(int $id)
    {
        return $this->proses($id);
    }

    public function hapus(int $id)
    {
        $m = model(KategoriAcaraModel::class);
        $k = $m->find($id) ?? throw PageNotFoundException::forPageNotFound();
        if (db_connect()->table('acara')->where(['kategori_id' => $id, 'deleted_at' => null])->countAllResults() > 0) {
            return redirect()->back()->with('error', "Kategori {$k['nama']} masih dipakai acara, jadi tidak bisa dihapus.");
        }
        $m->delete($id);

        return redirect()->to(url_to('portal.kategori'))->with('success', "Kategori {$k['nama']} dihapus.");
    }

    private function proses(?int $id)
    {
        $m    = model(KategoriAcaraModel::class);
        $nama = trim((string) $this->request->getPost('nama'));
        $data = ['nama' => $nama, 'slug' => url_title($nama, '-', true), 'ikon' => trim((string) $this->request->getPost('ikon')) ?: 'tag'];
        $ok   = $id ? $m->update($id, $data + ['id' => $id]) : $m->insert($data);
        if (! $ok) {
            return redirect()->back()->withInput()->with('errors', $m->errors())->with('ubah', $id);
        }

        return redirect()->to(url_to('portal.kategori'))->with('success', "Kategori {$nama} " . ($id ? 'diperbarui.' : 'ditambahkan.'));
    }
}
