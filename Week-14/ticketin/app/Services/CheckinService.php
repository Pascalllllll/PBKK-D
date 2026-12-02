<?php

namespace App\Services;

use App\Models\CheckInModel;

class CheckinService
{
    /**
     * Memindai satu kode (token QR atau kode tiket) di pintu masuk sebuah acara.
     *
     * @return array{hasil: string, tiket: array|null}
     */
    public function pindai(int $acaraId, int $petugasId, string $kode): array
    {
        $db    = db_connect();
        $kode  = trim($kode);
        $tiket = $db->table('e_tiket')
            ->select('e_tiket.*, pemesanan.acara_id, pemesanan.status AS status_pesanan, pemesanan_item.nama_tiket')
            ->join('pemesanan_item', 'pemesanan_item.id = e_tiket.pemesanan_item_id')
            ->join('pemesanan', 'pemesanan.id = pemesanan_item.pemesanan_id')
            ->groupStart()->where('e_tiket.token_qr', strtolower($kode))->orWhere('e_tiket.kode', strtoupper($kode))->groupEnd()
            ->get()->getRowArray();

        $hasil = match (true) {
            $tiket === null                                                     => 'tidak_valid',
            (int) $tiket['acara_id'] !== $acaraId                               => 'acara_lain',
            $tiket['status_pesanan'] !== 'lunas' || $tiket['status'] === 'batal' => 'dibatalkan',
            default                                                             => null,
        };

        if ($hasil === null) {
            // Update atomik: hanya satu dari dua pemindaian bersamaan yang bisa mengubah valid -> terpakai
            $db->table('e_tiket')->where(['id' => $tiket['id'], 'status' => 'valid'])
                ->update(['status' => 'terpakai', 'dipakai_at' => date('Y-m-d H:i:s')]);
            $hasil = $db->affectedRows() === 1 ? 'berhasil' : 'sudah_dipakai';
            $tiket = $db->table('e_tiket')->where('id', $tiket['id'])->get()->getRowArray() + ['nama_tiket' => $tiket['nama_tiket']];
        }

        model(CheckInModel::class)->insert([
            'e_tiket_id'    => $tiket['id'] ?? null,
            'acara_id'      => $acaraId,
            'petugas_id'    => $petugasId,
            'kode_dipindai' => mb_substr($kode, 0, 100),
            'hasil'         => $hasil,
        ]);

        return ['hasil' => $hasil, 'tiket' => $tiket];
    }

    /** Rekap: total tiket terbit, sudah masuk, belum masuk, pemindaian ditolak. */
    public function rekap(int $acaraId): array
    {
        $db  = db_connect();
        $row = $db->query(
            "SELECT COUNT(e.id) AS total, SUM(e.status = 'terpakai') AS masuk
               FROM e_tiket e JOIN pemesanan_item i ON i.id = e.pemesanan_item_id JOIN pemesanan p ON p.id = i.pemesanan_id
              WHERE p.acara_id = ? AND p.status = 'lunas'",
            [$acaraId],
        )->getRowArray();
        $ditolak = $db->table('check_in')->where('acara_id', $acaraId)->where('hasil !=', 'berhasil')->countAllResults();

        return ['total' => (int) $row['total'], 'masuk' => (int) $row['masuk'], 'belum' => (int) $row['total'] - (int) $row['masuk'], 'ditolak' => $ditolak];
    }
}
