<?php

namespace App\Models;

use CodeIgniter\Model;

class CheckInModel extends Model
{
    public const HASIL = ['berhasil' => ['Berhasil', 'success'], 'sudah_dipakai' => ['Sudah digunakan', 'warning'],
        'tidak_valid' => ['Tidak valid', 'danger'], 'acara_lain' => ['Acara lain', 'danger'], 'dibatalkan' => ['Tiket dibatalkan', 'danger']];

    protected $table         = 'check_in';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $allowedFields = ['e_tiket_id', 'acara_id', 'petugas_id', 'kode_dipindai', 'hasil'];

    public function riwayat(int $acaraId, int $limit = 15): array
    {
        return $this->select('check_in.*, e_tiket.kode, e_tiket.nama_peserta, users.nama AS petugas')
            ->join('e_tiket', 'e_tiket.id = check_in.e_tiket_id', 'left')
            ->join('users', 'users.id = check_in.petugas_id')
            ->where('check_in.acara_id', $acaraId)->orderBy('check_in.id', 'DESC')->findAll($limit);
    }
}
