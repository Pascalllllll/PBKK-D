<?php

namespace App\Controllers\Portal;

use App\Models\LogAktivitasModel;
use App\Models\PengaturanModel;

class Pengaturan extends PortalController
{
    public function index(): string
    {
        return view('portal/pengaturan', ['title' => 'Pengaturan']);
    }

    public function simpan()
    {
        $data = [
            'biaya_layanan'     => (string) $this->request->getPost('biaya_layanan'),
            'batas_bayar_menit' => (string) $this->request->getPost('batas_bayar_menit'),
            'wajib_review'      => $this->request->getPost('wajib_review') === '1' ? '1' : '0',
        ];
        if (! $this->validateData($data, [
            'biaya_layanan'     => ['label' => 'Biaya layanan', 'rules' => 'required|is_natural|less_than_equal_to[100000]'],
            'batas_bayar_menit' => ['label' => 'Batas waktu pembayaran', 'rules' => 'required|is_natural_no_zero|greater_than_equal_to[5]|less_than_equal_to[1440]'],
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        model(PengaturanModel::class)->simpan($data);
        catat_aktivitas('pengaturan', 'Mengubah pengaturan aplikasi');

        return redirect()->to(url_to('portal.pengaturan'))->with('success', 'Pengaturan disimpan.');
    }

    public function aktivitas(): string
    {
        $m = model(LogAktivitasModel::class)->select('log_aktivitas.*, users.nama, users.role')->join('users', 'users.id = log_aktivitas.user_id', 'left')->orderBy('log_aktivitas.id', 'DESC');

        return view('portal/aktivitas', ['title' => 'Log Aktivitas', 'rows' => $m->paginate(25), 'pager' => $m->pager]);
    }
}
