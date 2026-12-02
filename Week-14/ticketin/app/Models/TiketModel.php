<?php

namespace App\Models;

use CodeIgniter\Model;

/** Kategori tiket sebuah acara (Reguler, VIP, Early Bird, ...). */
class TiketModel extends Model
{
    protected $table          = 'tiket';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['acara_id', 'nama', 'deskripsi', 'harga', 'kuota', 'dipesan', 'terjual', 'maks_per_pesanan', 'mulai_jual', 'akhir_jual', 'aktif'];
    protected $validationRules = [
        'nama'             => ['label' => 'Nama tiket', 'rules' => 'required|min_length[3]|max_length[80]'],
        'deskripsi'        => ['label' => 'Keterangan', 'rules' => 'permit_empty|max_length[255]'],
        'harga'            => ['label' => 'Harga', 'rules' => 'required|is_natural|less_than[100000000]'],
        'kuota'            => ['label' => 'Kuota', 'rules' => 'required|is_natural_no_zero|less_than[100000]'],
        'maks_per_pesanan' => ['label' => 'Maksimal per pesanan', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[10]'],
        'mulai_jual'       => ['label' => 'Mulai dijual', 'rules' => 'permit_empty|valid_date[Y-m-d H:i:s]'],
        'akhir_jual'       => ['label' => 'Akhir penjualan', 'rules' => 'permit_empty|valid_date[Y-m-d H:i:s]'],
    ];

    /** Tiket sebuah acara dengan kolom sisa dan status penjualan saat ini. */
    public function untukAcara(int $acaraId, bool $hanyaAktif = false): array
    {
        $this->select('tiket.*, (kuota - dipesan - terjual) AS sisa')->where('acara_id', $acaraId)->orderBy('harga')->orderBy('id');
        if ($hanyaAktif) {
            $this->where('aktif', 1);
        }

        return array_map(static function (array $t): array {
            $t['status_jual'] = self::statusJual($t);

            return $t;
        }, $this->findAll());
    }

    /** buka / belum / berakhir / habis / nonaktif */
    public static function statusJual(array $t, ?int $sekarang = null): string
    {
        $sekarang ??= time();

        return match (true) {
            ! $t['aktif']                                                  => 'nonaktif',
            $t['mulai_jual'] && strtotime($t['mulai_jual']) > $sekarang    => 'belum',
            $t['akhir_jual'] && strtotime($t['akhir_jual']) < $sekarang    => 'berakhir',
            (int) $t['kuota'] - (int) $t['dipesan'] - (int) $t['terjual'] <= 0 => 'habis',
            default                                                        => 'buka',
        };
    }
}
