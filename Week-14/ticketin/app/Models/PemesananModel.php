<?php

namespace App\Models;

use CodeIgniter\Model;

class PemesananModel extends Model
{
    public const STATUS = ['menunggu' => 'Menunggu pembayaran', 'lunas' => 'Lunas', 'kedaluwarsa' => 'Kedaluwarsa', 'batal' => 'Dibatalkan'];

    protected $table         = 'pemesanan';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['kode', 'user_id', 'acara_id', 'nama_pemesan', 'email_pemesan', 'telepon_pemesan', 'peserta',
        'subtotal', 'biaya_layanan', 'total', 'status', 'kedaluwarsa_at', 'lunas_at'];

    /** Pesanan beserta acara, metode bayar, dan jumlah tiket. $acaraIds membatasi ke acara tertentu (organizer). */
    public function daftar(array $f = [], ?array $acaraIds = null): static
    {
        $this->select('pemesanan.*, acara.nama AS acara, acara.slug AS acara_slug, acara.tanggal, acara.poster, pembayaran.metode, pembayaran.referensi,
                (SELECT SUM(qty) FROM pemesanan_item WHERE pemesanan_id = pemesanan.id) AS jumlah_tiket')
            ->join('acara', 'acara.id = pemesanan.acara_id')
            ->join('pembayaran', 'pembayaran.pemesanan_id = pemesanan.id', 'left');

        if ($acaraIds !== null) {
            $this->whereIn('pemesanan.acara_id', $acaraIds ?: [0]);
        }
        if (! empty($f['user'])) {
            $this->where('pemesanan.user_id', $f['user']);
        }
        if (isset(self::STATUS[$f['status'] ?? ''])) {
            $this->where('pemesanan.status', $f['status']);
        }
        if (! empty($f['acara'])) {
            $this->where('pemesanan.acara_id', (int) $f['acara']);
        }
        if ($q = trim($f['q'] ?? '')) {
            $this->groupStart()->like('pemesanan.kode', $q)->orLike('pemesanan.nama_pemesan', $q)->orLike('pemesanan.email_pemesan', $q)->groupEnd();
        }

        return $this->orderBy('pemesanan.id', 'DESC');
    }

    public function item(int $pemesananId): array
    {
        return db_connect()->table('pemesanan_item')->where('pemesanan_id', $pemesananId)->get()->getResultArray();
    }
}
