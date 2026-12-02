<?php

namespace App\Models;

use CodeIgniter\Model;

class AcaraModel extends Model
{
    public const STATUS = ['draf' => 'Draf', 'review' => 'Menunggu review', 'terbit' => 'Terbit', 'arsip' => 'Arsip'];

    /** Harga tiket termurah yang masih aktif; dipakai di SELECT dan WHERE (alias tidak bisa dipakai di WHERE). */
    private const HARGA_MIN = '(SELECT MIN(t.harga) FROM tiket t WHERE t.acara_id = acara.id AND t.aktif = 1 AND t.deleted_at IS NULL)';

    protected $table          = 'acara';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = ['penyelenggara_id', 'kategori_id', 'nama', 'slug', 'deskripsi', 'syarat', 'poster',
        'tanggal', 'jam_mulai', 'jam_selesai', 'tempat', 'kota', 'status', 'catatan_review'];
    protected $validationRules = [
        'kategori_id' => ['label' => 'Kategori', 'rules' => 'required|is_not_unique[kategori_acara.id]'],
        'nama'        => ['label' => 'Nama acara', 'rules' => 'required|min_length[5]|max_length[150]'],
        'deskripsi'   => ['label' => 'Deskripsi', 'rules' => 'required|min_length[20]'],
        'syarat'      => ['label' => 'Syarat', 'rules' => 'permit_empty|max_length[2000]'],
        'tanggal'     => ['label' => 'Tanggal', 'rules' => 'required|valid_date[Y-m-d]'],
        'jam_mulai'   => ['label' => 'Jam mulai', 'rules' => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]'],
        'jam_selesai' => ['label' => 'Jam selesai', 'rules' => 'permit_empty|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]'],
        'tempat'      => ['label' => 'Tempat', 'rules' => 'required|max_length[150]'],
        'kota'        => ['label' => 'Kota', 'rules' => 'required|max_length[60]'],
        'status'      => ['label' => 'Status', 'rules' => 'required|in_list[draf,review,terbit,arsip]'],
    ];
    protected $validationMessages = [
        'kategori_id' => ['required' => 'Pilih kategori acara.', 'is_not_unique' => 'Pilih kategori acara.'],
        'nama'        => ['min_length' => 'Nama acara minimal 5 karakter.'],
        'deskripsi'   => ['min_length' => 'Deskripsi minimal 20 karakter, ceritakan acaranya.'],
    ];

    /**
     * Acara beserta kategori, penyelenggara, harga termurah, dan sisa kuota.
     */
    public function lengkap(): static
    {
        return $this->select("acara.*, kategori_acara.nama AS kategori, kategori_acara.ikon, users.nama AS penyelenggara,
                " . self::HARGA_MIN . " AS harga_min,
                (SELECT COALESCE(SUM(t.kuota - t.dipesan - t.terjual), 0) FROM tiket t WHERE t.acara_id = acara.id AND t.aktif = 1 AND t.deleted_at IS NULL) AS sisa,
                (SELECT COALESCE(SUM(t.terjual), 0) FROM tiket t WHERE t.acara_id = acara.id AND t.deleted_at IS NULL) AS terjual")
            ->join('kategori_acara', 'kategori_acara.id = acara.kategori_id')
            ->join('users', 'users.id = acara.penyelenggara_id');
    }

    /**
     * Katalog publik: hanya acara terbit yang belum lewat.
     *
     * @param array{q?: string, kategori?: string, kota?: string, waktu?: string, harga_maks?: int, gratis?: bool, urut?: string} $f
     */
    public function katalog(array $f): static
    {
        $this->lengkap()->where('acara.status', 'terbit')->where('acara.tanggal >=', date('Y-m-d'));

        if ($q = trim($f['q'] ?? '')) {
            $this->groupStart()->like('acara.nama', $q)->orLike('acara.deskripsi', $q)->orLike('acara.tempat', $q)->groupEnd();
        }
        if (! empty($f['kategori'])) {
            $this->where('kategori_acara.slug', $f['kategori']);
        }
        if (! empty($f['kota'])) {
            $this->where('acara.kota', $f['kota']);
        }
        match ($f['waktu'] ?? '') {
            'minggu_ini' => $this->where('acara.tanggal <=', date('Y-m-d', strtotime('+7 days'))),
            'bulan_ini'  => $this->where('acara.tanggal <=', date('Y-m-t')),
            'bulan_depan' => $this->where('acara.tanggal >=', date('Y-m-01', strtotime('first day of next month')))
                ->where('acara.tanggal <=', date('Y-m-t', strtotime('first day of next month'))),
            default => null,
        };
        // WHERE dengan subquery, bukan HAVING alias, supaya paginate() bisa menghitung jumlah baris
        if (! empty($f['gratis'])) {
            $this->where(self::HARGA_MIN . ' = 0', null, false);
        } elseif (! empty($f['harga_maks'])) {
            $this->where(self::HARGA_MIN . ' <= ' . (int) $f['harga_maks'], null, false);
        }

        return match ($f['urut'] ?? '') {
            'termurah' => $this->orderBy('harga_min', 'ASC'),
            'terlaris' => $this->orderBy('terjual', 'DESC'),
            default    => $this->orderBy('acara.tanggal', 'ASC')->orderBy('acara.jam_mulai', 'ASC'),
        };
    }

    public function kota(): array
    {
        return array_column($this->select('kota')->distinct()->where('status', 'terbit')->orderBy('kota')->findAll(), 'kota');
    }

    /** Slug unik dari nama, ditambah angka bila sudah dipakai (termasuk acara yang sudah dihapus). */
    public function slugUnik(string $nama, ?int $kecuali = null): string
    {
        $dasar = url_title($nama, '-', true) ?: 'acara';
        $slug  = $dasar;
        for ($i = 2; ; $i++) {
            $q = $this->withDeleted()->where('slug', $slug);
            if ($kecuali) {
                $q->where('id !=', $kecuali);
            }
            if ($q->countAllResults() === 0) {
                return $slug;
            }
            $slug = "{$dasar}-{$i}";
        }
    }
}
