<?php

namespace App\Controllers\Portal;

use App\Models\AcaraModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Kelola pengguna dan penugasan petugas (khusus admin). */
class Pengguna extends PortalController
{
    private UserModel $model;

    public function __construct()
    {
        $this->model = model(UserModel::class);
    }

    public function index(): string
    {
        $f = ['role' => (string) $this->request->getGet('role'), 'q' => trim((string) $this->request->getGet('q'))];
        $q = $this->model->select("users.*, (SELECT GROUP_CONCAT(a.nama SEPARATOR ', ') FROM petugas_acara pa JOIN acara a ON a.id = pa.acara_id WHERE pa.petugas_id = users.id) AS tugas")
            ->orderBy("FIELD(role, 'admin', 'penyelenggara', 'petugas', 'pelanggan')", '', false)->orderBy('nama');
        if (isset(UserModel::ROLE[$f['role']])) {
            $q->where('role', $f['role']);
        }
        if ($f['q'] !== '') {
            $q->groupStart()->like('nama', $f['q'])->orLike('email', $f['q'])->groupEnd();
        }

        return view('portal/pengguna/index', ['title' => 'Pengguna', 'rows' => $q->paginate(15), 'pager' => $this->model->pager, 'f' => $f]);
    }

    public function baru(): string
    {
        return $this->form(null);
    }

    public function ubah(int $id): string
    {
        return $this->form($this->cari($id));
    }

    public function simpan()
    {
        $data = $this->input();
        if (! $this->model->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $this->model->errors());
        }
        $id = $this->model->getInsertID();
        $this->simpanTugas($id, $data['role']);
        catat_aktivitas('pengguna_buat', "Menambah pengguna {$data['email']} ({$data['role']})");

        return redirect()->to(url_to('portal.pengguna'))->with('success', "{$data['nama']} ditambahkan.");
    }

    public function perbarui(int $id)
    {
        $u    = $this->cari($id);
        $data = $this->input() + ['id' => $id];
        if ($id === user('id')) {
            $data['role'] = 'admin'; // admin tidak bisa menurunkan role-nya sendiri
        }
        if ($data['password'] === '') {
            unset($data['password']);
        }
        if (! $this->model->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $this->model->errors());
        }
        $this->simpanTugas($id, $data['role']);
        catat_aktivitas('pengguna_ubah', "Mengubah pengguna {$u['email']}");

        return redirect()->to(url_to('portal.pengguna'))->with('success', "{$data['nama']} diperbarui.");
    }

    public function status(int $id)
    {
        $u = $this->cari($id);
        if ($id === user('id')) {
            return redirect()->back()->with('error', 'Akun Anda sendiri tidak bisa dinonaktifkan.');
        }
        $this->model->skipValidation(true)->update($id, ['aktif' => $u['aktif'] ? 0 : 1]);
        catat_aktivitas('pengguna_status', ($u['aktif'] ? 'Menonaktifkan' : 'Mengaktifkan') . " {$u['email']}");

        return redirect()->back()->with('success', "{$u['nama']} " . ($u['aktif'] ? 'dinonaktifkan.' : 'diaktifkan kembali.'));
    }

    private function form(?array $u): string
    {
        $tugas = $u ? array_column(db_connect()->table('petugas_acara')->where('petugas_id', $u['id'])->get()->getResultArray(), 'acara_id') : [];

        return view('portal/pengguna/form', [
            'title' => $u ? 'Ubah Pengguna' : 'Pengguna Baru', 'u' => $u, 'tugas' => array_map('intval', $tugas),
            'acara' => array_column(model(AcaraModel::class)->select('id, nama')->whereIn('status', ['terbit', 'review'])->orderBy('tanggal')->findAll(), 'nama', 'id'),
        ]);
    }

    /** Penugasan petugas ke acara: diganti seluruhnya sesuai centang di form. */
    private function simpanTugas(int $id, string $role): void
    {
        $db = db_connect();
        $db->table('petugas_acara')->where('petugas_id', $id)->delete();
        if ($role !== 'petugas') {
            return;
        }
        foreach (array_unique(array_map('intval', (array) $this->request->getPost('tugas'))) as $acaraId) {
            if ($acaraId > 0) {
                $db->table('petugas_acara')->insert(['acara_id' => $acaraId, 'petugas_id' => $id]);
            }
        }
    }

    private function cari(int $id): array
    {
        return $this->model->find($id) ?? throw PageNotFoundException::forPageNotFound();
    }

    private function input(): array
    {
        return [
            'nama'     => trim((string) $this->request->getPost('nama')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'telepon'  => trim((string) $this->request->getPost('telepon')) ?: null,
            'role'     => (string) $this->request->getPost('role'),
            'password' => (string) $this->request->getPost('password'),
        ];
    }
}
