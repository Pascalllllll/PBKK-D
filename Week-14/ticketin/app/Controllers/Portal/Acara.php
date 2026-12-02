<?php

namespace App\Controllers\Portal;

use App\Models\AcaraModel;
use App\Models\KategoriAcaraModel;
use App\Models\UserModel;

class Acara extends PortalController
{
    private AcaraModel $model;

    public function __construct()
    {
        $this->model = model(AcaraModel::class);
    }

    public function index(): string
    {
        $f = ['status' => (string) $this->request->getGet('status'), 'q' => trim((string) $this->request->getGet('q'))];
        $q = $this->model->lengkap()->orderBy("FIELD(acara.status, 'review', 'draf', 'terbit', 'arsip')", '', false)->orderBy('acara.tanggal', 'DESC');
        if (($ids = $this->lingkup()) !== null) {
            $q->whereIn('acara.id', $ids ?: [0]);
        }
        if (isset(AcaraModel::STATUS[$f['status']])) {
            $q->where('acara.status', $f['status']);
        }
        if ($f['q'] !== '') {
            $q->like('acara.nama', $f['q']);
        }

        return view('portal/acara/index', ['title' => 'Acara', 'rows' => $q->paginate(10), 'pager' => $this->model->pager, 'f' => $f]);
    }

    public function baru(): string
    {
        return $this->form(null);
    }

    public function ubah(int $id): string
    {
        return $this->form($this->acara($id));
    }

    public function simpan()
    {
        return $this->proses(null);
    }

    public function perbarui(int $id)
    {
        return $this->proses($this->acara($id));
    }

    /** Acara yang sudah punya pesanan tidak dihapus, hanya diarsipkan. */
    public function hapus(int $id)
    {
        $a = $this->acara($id);
        if (db_connect()->table('pemesanan')->where('acara_id', $id)->countAllResults() > 0) {
            $this->model->update($id, ['status' => 'arsip']);
            catat_aktivitas('acara_arsip', "Mengarsipkan acara {$a['nama']}");

            return redirect()->to(url_to('portal.acara'))->with('warning', "{$a['nama']} sudah punya pesanan, jadi diarsipkan, bukan dihapus.");
        }
        $this->model->delete($id);
        catat_aktivitas('acara_hapus', "Menghapus acara {$a['nama']}");

        return redirect()->to(url_to('portal.acara'))->with('success', "Acara {$a['nama']} dihapus.");
    }

    /** Admin menerbitkan atau mengembalikan acara yang menunggu review. */
    public function review(int $id)
    {
        $a      = $this->acara($id);
        $terima = $this->request->getPost('keputusan') === 'terbit';
        $catatan = trim((string) $this->request->getPost('catatan'));
        if (! $terima && $catatan === '') {
            return redirect()->back()->with('error', 'Tulis alasan agar penyelenggara tahu apa yang perlu diperbaiki.');
        }
        if ($terima && db_connect()->table('tiket')->where(['acara_id' => $id, 'deleted_at' => null])->countAllResults() === 0) {
            return redirect()->back()->with('error', 'Acara belum punya kategori tiket, jadi belum bisa diterbitkan.');
        }
        $this->model->update($id, ['status' => $terima ? 'terbit' : 'draf', 'catatan_review' => $terima ? null : $catatan]);
        catat_aktivitas('acara_review', ($terima ? 'Menerbitkan' : 'Mengembalikan') . " acara {$a['nama']}");

        return redirect()->to(url_to('portal.acara') . '?status=review')->with('success', $terima ? "{$a['nama']} diterbitkan dan tampil di halaman publik." : "{$a['nama']} dikembalikan ke penyelenggara sebagai draf.");
    }

    private function form(?array $a): string
    {
        return view('portal/acara/form', [
            'title'    => $a ? 'Ubah Acara' : 'Acara Baru',
            'a'        => $a,
            'kategori' => model(KategoriAcaraModel::class)->pilihan(),
            'penyelenggara' => user('role') === 'admin' ? array_column(model(UserModel::class)->where('role', 'penyelenggara')->orderBy('nama')->findAll(), 'nama', 'id') : [],
            'statusBoleh'   => $this->statusBoleh(),
        ]);
    }

    /** Penyelenggara tidak bisa langsung menerbitkan bila pengaturan "wajib review" aktif. */
    private function statusBoleh(): array
    {
        if (user('role') === 'admin' || pengaturan('wajib_review') !== '1') {
            return AcaraModel::STATUS;
        }

        return ['draf' => 'Simpan sebagai draf', 'review' => 'Kirim untuk review'];
    }

    private function proses(?array $lama)
    {
        $data = [
            'kategori_id' => (int) $this->request->getPost('kategori_id'),
            'nama'        => trim((string) $this->request->getPost('nama')),
            'deskripsi'   => trim((string) $this->request->getPost('deskripsi')),
            'syarat'      => trim((string) $this->request->getPost('syarat')) ?: null,
            'tanggal'     => (string) $this->request->getPost('tanggal'),
            'jam_mulai'   => (string) $this->request->getPost('jam_mulai'),
            'jam_selesai' => (string) $this->request->getPost('jam_selesai') ?: null,
            'tempat'      => trim((string) $this->request->getPost('tempat')),
            'kota'        => trim((string) $this->request->getPost('kota')),
            'status'      => (string) $this->request->getPost('status'),
        ];
        // Status di luar pilihan role ini (mis. organizer mengirim "terbit") diturunkan ke review
        if (! isset($this->statusBoleh()[$data['status']])) {
            $data['status'] = 'review';
        }
        $data['penyelenggara_id'] = user('role') === 'admin'
            ? ((int) $this->request->getPost('penyelenggara_id') ?: ($lama['penyelenggara_id'] ?? user('id')))
            : ($lama['penyelenggara_id'] ?? user('id'));

        $ok   = $this->model->validate($data);
        $file = $this->request->getFile('poster');
        // Poster opsional: aturan file hanya dijalankan bila memang ada berkas yang diunggah
        $adaFile  = $file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE;
        $okPoster = ! $adaFile || $this->validate(['poster' => [
            'label' => 'Poster',
            'rules' => 'max_size[poster,2048]|is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|ext_in[poster,jpg,jpeg,png,webp]',
        ]], ['poster' => ['max_size' => 'Poster maksimal 2 MB.', 'is_image' => 'Poster harus berupa gambar.', 'mime_in' => 'Poster harus JPG, PNG, atau WEBP.', 'ext_in' => 'Poster harus JPG, PNG, atau WEBP.']]);
        if (! $ok || ! $okPoster) {
            return redirect()->back()->withInput()->with('errors', $this->model->errors() + ($adaFile ? $this->validator->getErrors() : []));
        }

        if ($adaFile && $file->isValid() && ! $file->hasMoved()) {
            // Nama acak dan ekstensi dari MIME asli, bukan dari nama file kiriman pengguna
            if (@getimagesize($file->getTempName()) === false) {
                return redirect()->back()->withInput()->with('errors', ['poster' => 'Berkas poster rusak atau bukan gambar.']);
            }
            $nama = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();
            $file->move(FCPATH . 'uploads/poster', $nama);
            $data['poster'] = $nama;
            if (! empty($lama['poster']) && is_file(FCPATH . 'uploads/poster/' . $lama['poster'])) {
                unlink(FCPATH . 'uploads/poster/' . $lama['poster']);
            }
        }

        $data['slug'] = $this->model->slugUnik($data['nama'], $lama['id'] ?? null);
        if ($data['status'] !== 'draf') {
            $data['catatan_review'] = null;
        }

        if ($lama) {
            $this->model->skipValidation(true)->update($lama['id'], $data);
            catat_aktivitas('acara_ubah', "Mengubah acara {$data['nama']}");

            return redirect()->to(url_to('portal.acara'))->with('success', "Acara {$data['nama']} diperbarui." . ($data['status'] === 'review' ? ' Menunggu review admin.' : ''));
        }

        $id = $this->model->skipValidation(true)->insert($data);
        catat_aktivitas('acara_buat', "Membuat acara {$data['nama']}");

        // Acara baru langsung diarahkan ke pengisian kategori tiket
        return redirect()->to(url_to('portal.tiket', $id))->with('success', 'Acara dibuat. Sekarang tambahkan kategori tiketnya.');
    }
}
