<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function masuk(): string
    {
        return view('auth/masuk', ['title' => 'Masuk']);
    }

    public function prosesMasuk()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        if (! $this->validateData(['email' => $email, 'password' => (string) $this->request->getPost('password')], [
            'email'    => ['label' => 'Email', 'rules' => 'required|valid_email'],
            'password' => ['label' => 'Kata sandi', 'rules' => 'required'],
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // 5 percobaan per menit per pasangan IP + email
        $throttler = service('throttler');
        if ($throttler->check('masuk-' . md5($this->request->getIPAddress() . $email), 5, MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan. Coba lagi dalam ' . max(1, $throttler->getTokenTime()) . ' detik.');
        }

        $user = model(UserModel::class)->periksa($email, (string) $this->request->getPost('password'));
        if ($user === null) {
            catat_aktivitas('login_gagal', "Login gagal untuk {$email}", null);

            return redirect()->back()->withInput()->with('error', 'Email atau kata sandi salah.');
        }
        if (! $user['aktif']) {
            return redirect()->back()->withInput()->with('error', 'Akun ini dinonaktifkan. Hubungi admin Ticketin.');
        }

        service('autentikasi')->masuk($user);
        catat_aktivitas('login', 'Masuk ke aplikasi', (int) $user['id']);

        return $this->keTujuan($user, 'Selamat datang, ' . $user['nama'] . '!');
    }

    public function daftar(): string
    {
        return view('auth/daftar', ['title' => 'Daftar']);
    }

    public function prosesDaftar()
    {
        $data = [
            'nama'     => trim((string) $this->request->getPost('nama')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'telepon'  => trim((string) $this->request->getPost('telepon')) ?: null,
            'password' => (string) $this->request->getPost('password'),
            'role'     => 'pelanggan', // role tidak pernah diambil dari form
        ];
        $users = model(UserModel::class);
        $ok1   = $users->validate($data);
        $ok2   = $this->validate(['konfirmasi' => ['label' => 'Ulangi kata sandi', 'rules' => 'required|matches[password]']], ['konfirmasi' => ['matches' => 'Ulangi kata sandi tidak sama.']]);
        if (! $ok1 || ! $ok2) {
            return redirect()->back()->withInput()->with('errors', $users->errors() + $this->validator->getErrors());
        }

        $user = $users->find($users->insert($data));
        service('autentikasi')->masuk($user);
        catat_aktivitas('daftar', 'Mendaftar sebagai pelanggan', (int) $user['id']);

        return $this->keTujuan($user, 'Akun berhasil dibuat. Selamat datang di Ticketin!');
    }

    public function keluar()
    {
        catat_aktivitas('logout', 'Keluar dari aplikasi');
        service('autentikasi')->keluar();

        return redirect()->to(url_to('masuk'))->with('success', 'Anda sudah keluar.');
    }

    public function lupa(): string
    {
        return view('auth/lupa', ['title' => 'Lupa Kata Sandi']);
    }

    /**
     * Membuat token reset 60 menit. Pesannya sama untuk email terdaftar maupun tidak,
     * supaya halaman ini tidak bisa dipakai untuk mengecek email mana yang punya akun.
     */
    public function prosesLupa()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        if (! $this->validateData(['email' => $email], ['email' => ['label' => 'Email', 'rules' => 'required|valid_email']])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $users  = model(UserModel::class);
        $tautan = null;
        if (($user = $users->cariEmail($email)) && $user['aktif']) {
            $token = bin2hex(random_bytes(32));
            $users->skipValidation(true)->update($user['id'], ['reset_hash' => hash('sha256', $token), 'reset_kedaluwarsa' => date('Y-m-d H:i:s', time() + HOUR)]);
            $tautan = url_to('reset', $token);
            // Belum ada server email: tautan ditulis ke log aplikasi
            log_message('info', "Tautan reset sandi untuk {$email}: {$tautan}");
        }

        $r = redirect()->to(url_to('lupa'))->with('success', 'Jika email tersebut terdaftar, tautan untuk mengatur ulang kata sandi sudah dikirim. Tautan berlaku 60 menit.');

        // Mode pengembangan saja: tautan ditampilkan supaya alurnya bisa dicoba tanpa email
        return ENVIRONMENT === 'development' && $tautan ? $r->with('tautan_dev', $tautan) : $r;
    }

    public function reset(string $token)
    {
        if ($this->userDariToken($token) === null) {
            return redirect()->to(url_to('lupa'))->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }

        return view('auth/reset', ['title' => 'Atur Ulang Kata Sandi', 'token' => $token]);
    }

    public function prosesReset(string $token)
    {
        $user = $this->userDariToken($token);
        if ($user === null) {
            return redirect()->to(url_to('lupa'))->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }
        $users = model(UserModel::class);
        $data  = ['id' => $user['id'], 'password' => (string) $this->request->getPost('password')];
        $ok1   = $users->validate($data);
        $ok2   = $this->validate(['konfirmasi' => ['label' => 'Ulangi kata sandi', 'rules' => 'required|matches[password]']], ['konfirmasi' => ['matches' => 'Ulangi kata sandi tidak sama.']]);
        if (! $ok1 || ! $ok2) {
            return redirect()->back()->with('errors', $users->errors() + $this->validator->getErrors());
        }

        // Token hanya bisa dipakai sekali
        $users->skipValidation(true)->update($user['id'], ['password' => $data['password'], 'reset_hash' => null, 'reset_kedaluwarsa' => null]);
        catat_aktivitas('reset_sandi', 'Mengatur ulang kata sandi lewat tautan', (int) $user['id']);

        return redirect()->to(url_to('masuk'))->with('success', 'Kata sandi diperbarui. Silakan masuk.');
    }

    private function userDariToken(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return model(UserModel::class)->where('reset_hash', hash('sha256', $token))->where('reset_kedaluwarsa >', date('Y-m-d H:i:s'))->first();
    }

    private function keTujuan(array $user, string $pesan)
    {
        $tujuan = session('tujuan');
        session()->remove('tujuan');
        // Tujuan dipakai hanya untuk pelanggan (mis. kembali ke checkout)
        $url = $user['role'] === 'pelanggan' && $tujuan ? $tujuan : halaman_awal($user['role']);

        return redirect()->to($url)->with('success', $pesan);
    }
}
