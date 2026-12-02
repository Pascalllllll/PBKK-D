<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/** Menjalankan callback dalam satu transaksi database; error apa pun membuat semuanya di-rollback. */
trait Transaksi
{
    protected BaseConnection $db;

    protected function transaksi(callable $fn): mixed
    {
        $this->db ??= db_connect();
        $this->db->transBegin();

        try {
            $hasil = $fn();
            $this->db->transCommit();

            return $hasil;
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /** Kode acak tanpa huruf yang mirip angka (O/0, I/1), mis. TKT-7QH4-K2MA. */
    protected function kodeUnik(string $awalan, string $tabel, string $kolom): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $acak = '';
            for ($i = 0; $i < 8; $i++) {
                $acak .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
            $kode = $awalan . '-' . substr($acak, 0, 4) . '-' . substr($acak, 4);
        } while ($this->db->table($tabel)->where($kolom, $kode)->countAllResults() > 0);

        return $kode;
    }
}
