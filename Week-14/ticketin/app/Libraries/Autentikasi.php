<?php

namespace App\Libraries;

use App\Models\UserModel;

/** Status login. Session dicek ulang ke database sekali per request (akun aktif, role terbaru). */
class Autentikasi
{
    private ?array $user = null;
    private bool $dicek  = false;

    public function user(): ?array
    {
        if ($this->dicek) {
            return $this->user;
        }
        $this->dicek = true;

        if (! $id = session('user.id')) {
            return null;
        }
        $row = model(UserModel::class)->find($id);
        if ($row === null || ! $row['aktif']) {
            $this->keluar();
            session()->setFlashdata('warning', 'Akun Anda dinonaktifkan. Hubungi admin Ticketin.');

            return null;
        }
        session()->set('user', self::payload($row));

        return $this->user = $row;
    }

    public function masuk(array $row): void
    {
        session()->regenerate(true); // cegah session fixation
        session()->set('user', self::payload($row));
        $this->user  = $row;
        $this->dicek = true;
    }

    public function keluar(): void
    {
        session()->remove(['user', 'tujuan']);
        session()->regenerate(true);
        $this->user = null;
    }

    private static function payload(array $u): array
    {
        return ['id' => (int) $u['id'], 'nama' => $u['nama'], 'email' => $u['email'], 'role' => $u['role']];
    }
}
