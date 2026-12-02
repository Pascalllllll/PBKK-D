<?php

namespace App\Controllers;

use App\Models\UserModel;

class Profil extends BaseController
{
    public function index(): string
    {
        return view('pelanggan/profil', ['title' => 'Profil', 'u' => model(UserModel::class)->find(user('id'))]);
    }

    public function simpan()
    {
        $users = model(UserModel::class);
        $u     = $users->find(user('id'));
        $data  = [
            'id'      => $u['id'],
            'nama'    => trim((string) $this->request->getPost('nama')),
            'email'   => strtolower(trim((string) $this->request->getPost('email'))),
            'telepon' => trim((string) $this->request->getPost('telepon')) ?: null,
            'role'    => $u['role'],
        ];
        if (! $users->update($u['id'], $data)) {
            return redirect()->back()->withInput()->with('errors', $users->errors());
        }

        return redirect()->to(url_to('profil'))->with('success', 'Profil diperbarui.');
    }

    public function sandi()
    {
        $users = model(UserModel::class);
        $u     = $users->find(user('id'));
        if (! password_verify((string) $this->request->getPost('sandi_lama'), $u['password'])) {
            return redirect()->to(url_to('profil') . '#sandi')->with('errors', ['sandi_lama' => 'Kata sandi lama salah.']);
        }
        $ok1 = $users->validate(['id' => $u['id'], 'password' => (string) $this->request->getPost('password')]);
        $ok2 = $this->validate(['konfirmasi' => ['label' => 'Ulangi kata sandi', 'rules' => 'required|matches[password]']], ['konfirmasi' => ['matches' => 'Ulangi kata sandi tidak sama.']]);
        if (! $ok1 || ! $ok2) {
            return redirect()->to(url_to('profil') . '#sandi')->with('errors', $users->errors() + $this->validator->getErrors());
        }

        $users->skipValidation(true)->update($u['id'], ['password' => $this->request->getPost('password')]);
        session()->regenerate(true);
        catat_aktivitas('ganti_sandi', 'Mengganti kata sandi');

        return redirect()->to(url_to('profil'))->with('success', 'Kata sandi diganti.');
    }
}
