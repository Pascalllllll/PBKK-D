<?php

namespace App\Controllers\Portal;

use App\Models\AcaraModel;
use App\Models\PemesananModel;

class Dashboard extends PortalController
{
    public function index(): string
    {
        $ids = $this->lingkup();
        $db  = db_connect();
        $dalam = static function ($q, string $kolom) use ($ids) {
            return $ids === null ? $q : $q->whereIn($kolom, $ids ?: [0]);
        };

        $dari = date('Y-m-d', strtotime('-29 days'));
        $lunas = $dalam($db->table('pemesanan')->where('status', 'lunas')->where('lunas_at >=', $dari), 'acara_id');
        $ringkas = $lunas->select('COUNT(*) AS transaksi, COALESCE(SUM(total), 0) AS pendapatan')->get()->getRowArray();

        $tiket = $dalam($db->table('tiket')->where('deleted_at', null), 'acara_id')
            ->select('COALESCE(SUM(terjual), 0) AS terjual, COALESCE(SUM(dipesan), 0) AS dipesan')->get()->getRowArray();

        $acaraAktif = $dalam($db->table('acara')->where(['status' => 'terbit', 'deleted_at' => null])->where('tanggal >=', date('Y-m-d')), 'id')->countAllResults();
        $review     = $dalam($db->table('acara')->where(['status' => 'review', 'deleted_at' => null]), 'id')->countAllResults();

        // Pendapatan harian 14 hari terakhir untuk grafik
        $harian = array_fill_keys(array_map(static fn ($i) => date('Y-m-d', strtotime("-{$i} days")), range(13, 0)), 0);
        foreach ($dalam($db->table('pemesanan')->where('status', 'lunas')->where('lunas_at >=', array_key_first($harian)), 'acara_id')
            ->select('DATE(lunas_at) AS tgl, SUM(total) AS n')->groupBy('tgl')->get()->getResultArray() as $r) {
            $harian[$r['tgl']] = (int) $r['n'];
        }

        $perKategori = $dalam($db->table('tiket t')->join('acara a', 'a.id = t.acara_id')->join('kategori_acara k', 'k.id = a.kategori_id')
            ->where('t.deleted_at', null), 't.acara_id')->select('k.nama, SUM(t.terjual) AS n')->groupBy('k.id')->having('n >', 0)->orderBy('n', 'DESC')->get()->getResultArray();

        $checkinHariIni = $dalam($db->table('check_in')->where('created_at >=', date('Y-m-d 00:00:00')), 'acara_id')
            ->select("SUM(hasil = 'berhasil') AS masuk, SUM(hasil != 'berhasil') AS ditolak")->get()->getRowArray();

        $terlaris = model(AcaraModel::class)->lengkap()->where('acara.deleted_at', null);
        if ($ids !== null) {
            $terlaris->whereIn('acara.id', $ids ?: [0]);
        }

        return view('portal/dashboard', [
            'title'       => 'Dashboard',
            'ringkas'     => $ringkas + $tiket + ['aktif' => $acaraAktif, 'review' => $review],
            'harian'      => $harian,
            'perKategori' => $perKategori,
            'checkin'     => array_map('intval', $checkinHariIni),
            'terbaru'     => model(PemesananModel::class)->daftar([], $ids)->findAll(6),
            'terlaris'    => $terlaris->orderBy('terjual', 'DESC')->findAll(5),
            'tugas'       => user('role') === 'petugas' ? model(AcaraModel::class)->lengkap()->whereIn('acara.id', $ids ?: [0])->orderBy('acara.tanggal')->findAll() : [],
        ]);
    }
}
