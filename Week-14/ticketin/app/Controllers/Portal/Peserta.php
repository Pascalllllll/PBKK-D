<?php

namespace App\Controllers\Portal;

use App\Models\ETiketModel;

/** Daftar e-ticket / peserta per acara. */
class Peserta extends PortalController
{
    public function index(): string
    {
        $f = ['acara' => (int) $this->request->getGet('acara'), 'status' => (string) $this->request->getGet('status'), 'q' => trim((string) $this->request->getGet('q'))];
        $m = model(ETiketModel::class);
        $m->lengkap()->where('pemesanan.status', 'lunas')->orderBy('e_tiket.id', 'DESC');
        if (($ids = $this->lingkup()) !== null) {
            $m->whereIn('acara.id', $ids ?: [0]);
        }
        if ($f['acara']) {
            $m->where('acara.id', $f['acara']);
        }
        if (in_array($f['status'], ['valid', 'terpakai'], true)) {
            $m->where('e_tiket.status', $f['status']);
        }
        if ($f['q'] !== '') {
            $m->groupStart()->like('e_tiket.kode', $f['q'])->orLike('e_tiket.nama_peserta', $f['q'])->groupEnd();
        }

        return view('portal/peserta', ['title' => 'E-Ticket & Peserta', 'rows' => $m->paginate(15), 'pager' => $m->pager, 'f' => $f, 'acara' => $this->pilihanAcara()]);
    }
}
