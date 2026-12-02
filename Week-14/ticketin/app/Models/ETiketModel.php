<?php

namespace App\Models;

use CodeIgniter\Model;

class ETiketModel extends Model
{
    protected $table         = 'e_tiket';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = ['pemesanan_item_id', 'kode', 'token_qr', 'nama_peserta', 'status', 'dipakai_at'];

    /** E-ticket beserta data tiket, pesanan, dan acara. */
    public function lengkap(): static
    {
        return $this->select('e_tiket.*, pemesanan_item.nama_tiket, pemesanan_item.harga, pemesanan.kode AS kode_pesanan, pemesanan.user_id,
                pemesanan.status AS status_pesanan, pemesanan.nama_pemesan, acara.id AS acara_id, acara.nama AS acara, acara.slug AS acara_slug,
                acara.tanggal, acara.jam_mulai, acara.jam_selesai, acara.tempat, acara.kota, acara.poster')
            ->join('pemesanan_item', 'pemesanan_item.id = e_tiket.pemesanan_item_id')
            ->join('pemesanan', 'pemesanan.id = pemesanan_item.pemesanan_id')
            ->join('acara', 'acara.id = pemesanan.acara_id');
    }
}
