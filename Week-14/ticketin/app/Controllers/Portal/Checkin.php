<?php

namespace App\Controllers\Portal;

use App\Models\AcaraModel;
use App\Models\CheckInModel;
use App\Services\CheckinService;

class Checkin extends PortalController
{
    /** Daftar acara yang bisa dipindai user ini. */
    public function index(): string
    {
        $q = model(AcaraModel::class)->lengkap()->where('acara.status', 'terbit')->orderBy('acara.tanggal');
        if (($ids = $this->lingkup()) !== null) {
            $q->whereIn('acara.id', $ids ?: [0]);
        }

        return view('portal/checkin/index', ['title' => 'Check-in', 'rows' => $q->findAll()]);
    }

    public function halaman(int $id): string
    {
        $a = $this->acara($id);

        return view('portal/checkin/acara', [
            'title'   => 'Check-in: ' . $a['nama'], 'a' => $a,
            'rekap'   => (new CheckinService())->rekap($id),
            'riwayat' => model(CheckInModel::class)->riwayat($id),
        ]);
    }

    /** Dipanggil lewat fetch() dari halaman pemindai; mengembalikan JSON. */
    public function pindai(int $id)
    {
        $this->acara($id);
        $svc = new CheckinService();
        $r   = $svc->pindai($id, user('id'), (string) $this->request->getPost('kode'));
        [$label, $warna] = CheckInModel::HASIL[$r['hasil']];

        return $this->response->setJSON([
            'hasil'   => $r['hasil'],
            'label'   => $label,
            'warna'   => $warna,
            'peserta' => $r['tiket']['nama_peserta'] ?? null,
            'kode'    => $r['tiket']['kode'] ?? null,
            'tiket'   => $r['tiket']['nama_tiket'] ?? null,
            'dipakai' => isset($r['tiket']['dipakai_at']) ? tanggal($r['tiket']['dipakai_at'], false, true) : null,
            'rekap'   => $svc->rekap($id),
            'csrf'    => csrf_hash(),
        ]);
    }
}
