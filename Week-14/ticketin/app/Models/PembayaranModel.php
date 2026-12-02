<?php

namespace App\Models;

use CodeIgniter\Model;

class PembayaranModel extends Model
{
    public const METODE = ['va_bca' => 'Virtual Account BCA', 'va_bni' => 'Virtual Account BNI', 'va_mandiri' => 'Virtual Account Mandiri', 'qris' => 'QRIS', 'gratis' => 'Gratis'];

    protected $table         = 'pembayaran';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['pemesanan_id', 'referensi', 'metode', 'nomor_va', 'jumlah', 'status', 'diverifikasi_oleh', 'lunas_at'];

    public function daftar(array $f = []): static
    {
        $this->select('pembayaran.*, pemesanan.kode, pemesanan.nama_pemesan, pemesanan.status AS status_pesanan, acara.nama AS acara, v.nama AS verifikator,
                (SELECT COUNT(*) FROM log_pembayaran l WHERE l.pembayaran_id = pembayaran.id) AS jumlah_log')
            ->join('pemesanan', 'pemesanan.id = pembayaran.pemesanan_id')
            ->join('acara', 'acara.id = pemesanan.acara_id')
            ->join('users v', 'v.id = pembayaran.diverifikasi_oleh', 'left');
        if (in_array($f['status'] ?? '', ['menunggu', 'lunas', 'kedaluwarsa', 'batal'], true)) {
            $this->where('pembayaran.status', $f['status']);
        }
        if ($q = trim($f['q'] ?? '')) {
            $this->groupStart()->like('pembayaran.referensi', $q)->orLike('pemesanan.kode', $q)->orLike('pemesanan.nama_pemesan', $q)->groupEnd();
        }

        return $this->orderBy('pembayaran.id', 'DESC');
    }
}
