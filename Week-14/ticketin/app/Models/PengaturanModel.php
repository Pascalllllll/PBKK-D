<?php

namespace App\Models;

use CodeIgniter\Model;

class PengaturanModel extends Model
{
    public const BAWAAN = ['biaya_layanan' => '5000', 'batas_bayar_menit' => '15', 'wajib_review' => '1'];

    protected $table            = 'pengaturan';
    protected $primaryKey       = 'kunci';
    protected $returnType       = 'array';
    protected $useAutoIncrement = false;
    protected $allowedFields    = ['kunci', 'nilai'];

    private ?array $cache = null;

    public function nilai(string $kunci): string
    {
        $this->cache ??= array_column($this->findAll(), 'nilai', 'kunci') + self::BAWAAN;

        return (string) $this->cache[$kunci];
    }

    public function simpan(array $data): void
    {
        foreach (array_intersect_key($data, self::BAWAAN) as $k => $v) {
            $this->upsert(['kunci' => $k, 'nilai' => (string) $v]);
        }
        $this->cache = null;
    }
}
