<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    public const ROLE = ['admin' => 'Super Admin', 'penyelenggara' => 'Penyelenggara', 'petugas' => 'Petugas Tiket', 'pelanggan' => 'Pelanggan'];

    /** Hash pengganti saat email tidak ditemukan, supaya waktu respons sama dengan sandi salah. */
    private const HASH_PALSU = '$2y$10$CnLS.tVMy4WeV9lXJ6NYnOdhQxm1naYYQ9e18vHbHiPEa7aULdUPC';

    protected $table            = 'users';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = ['nama', 'email', 'telepon', 'password', 'role', 'aktif', 'reset_hash', 'reset_kedaluwarsa'];
    protected $beforeInsert     = ['hashPassword'];
    protected $beforeUpdate     = ['hashPassword'];
    protected $validationRules  = [
        'id'       => 'permit_empty|is_natural_no_zero',
        'nama'     => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[100]'],
        'email'    => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[100]|is_unique[users.email,id,{id}]'],
        'telepon'  => ['label' => 'Nomor HP', 'rules' => 'permit_empty|regex_match[/^(\+62|0)8[0-9]{8,12}$/]'],
        'password' => ['label' => 'Kata sandi', 'rules' => 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]'],
        'role'     => ['label' => 'Role', 'rules' => 'required|in_list[admin,penyelenggara,petugas,pelanggan]'],
    ];
    protected $validationMessages = [
        'nama'     => ['min_length' => 'Nama minimal 3 huruf.'],
        'email'    => ['is_unique' => 'Email ini sudah terdaftar.', 'valid_email' => 'Format email tidak valid.'],
        'telepon'  => ['regex_match' => 'Nomor HP harus diawali 08 atau +628.'],
        'password' => ['min_length' => 'Kata sandi minimal 8 karakter.', 'regex_match' => 'Kata sandi harus berisi huruf dan angka.'],
    ];

    protected function hashPassword(array $data): array
    {
        if (! empty($data['data']['password'])) {
            $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);
        } else {
            unset($data['data']['password']);
        }

        return $data;
    }

    public function cariEmail(string $email): ?array
    {
        return $this->where('email', strtolower(trim($email)))->first();
    }

    /** User bila email dan sandi cocok. password_verify tetap jalan untuk email yang tidak ada. */
    public function periksa(string $email, string $password): ?array
    {
        $user = $this->cariEmail($email);

        return password_verify($password, $user['password'] ?? self::HASH_PALSU) && $user ? $user : null;
    }

    /** Petugas yang ditugaskan ke sebuah acara. */
    public function petugasAcara(int $acaraId): array
    {
        return $this->select('users.id, users.nama')->join('petugas_acara', 'petugas_acara.petugas_id = users.id')
            ->where('petugas_acara.acara_id', $acaraId)->findAll();
    }
}
