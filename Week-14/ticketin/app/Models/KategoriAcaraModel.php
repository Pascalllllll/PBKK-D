<?php

namespace App\Models;

use CodeIgniter\Model;

class KategoriAcaraModel extends Model
{
    protected $table          = 'kategori_acara';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['nama', 'slug', 'ikon'];
    protected $validationRules = [
        'id'   => 'permit_empty|is_natural_no_zero',
        'nama' => ['label' => 'Nama kategori', 'rules' => 'required|min_length[3]|max_length[60]'],
        'slug' => ['label' => 'Slug', 'rules' => 'required|alpha_dash|is_unique[kategori_acara.slug,id,{id}]'],
        'ikon' => ['label' => 'Ikon', 'rules' => 'required|alpha_dash|max_length[40]'],
    ];
    protected $validationMessages = ['slug' => ['is_unique' => 'Kategori dengan nama ini sudah ada.']];

    /** Kategori beserta jumlah acara terbit yang akan datang. */
    public function denganJumlah(): array
    {
        return $this->select('kategori_acara.*, COUNT(acara.id) AS jumlah')
            ->join('acara', "acara.kategori_id = kategori_acara.id AND acara.status = 'terbit' AND acara.deleted_at IS NULL AND acara.tanggal >= CURDATE()", 'left')
            ->groupBy('kategori_acara.id')->orderBy('kategori_acara.nama')->findAll();
    }

    public function pilihan(): array
    {
        return array_column($this->orderBy('nama')->findAll(), 'nama', 'id');
    }
}
