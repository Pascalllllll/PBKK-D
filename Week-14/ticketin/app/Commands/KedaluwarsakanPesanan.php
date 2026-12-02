<?php

namespace App\Commands;

use App\Services\PemesananService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Untuk cron, mis. setiap menit: * * * * * php spark pesanan:kedaluwarsa */
class KedaluwarsakanPesanan extends BaseCommand
{
    protected $group       = 'Ticketin';
    protected $name        = 'pesanan:kedaluwarsa';
    protected $description = 'Membatalkan pesanan yang lewat batas bayar dan mengembalikan kuota tiketnya.';

    public function run(array $params)
    {
        helper('app');
        $total = 0;
        do {
            $n      = (new PemesananService())->kedaluwarsakan();
            $total += $n;
        } while ($n > 0);

        CLI::write("{$total} pesanan dikedaluwarsakan.", $total ? 'yellow' : 'green');
    }
}
