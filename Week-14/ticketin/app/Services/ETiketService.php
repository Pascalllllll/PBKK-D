<?php

namespace App\Services;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class ETiketService
{
    use Transaksi;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** Satu e-ticket untuk setiap peserta. Dipanggil di dalam transaksi pelunasan. */
    public function terbitkan(array $pemesanan): void
    {
        $peserta = json_decode($pemesanan['peserta'] ?? '[]', true) ?: [];
        $i       = 0;
        foreach ($this->db->table('pemesanan_item')->where('pemesanan_id', $pemesanan['id'])->orderBy('id')->get()->getResultArray() as $it) {
            for ($n = 0; $n < $it['qty']; $n++) {
                $this->db->table('e_tiket')->insert([
                    'pemesanan_item_id' => $it['id'],
                    'kode'              => $this->kodeUnik('ETK', 'e_tiket', 'kode'),
                    // Isi QR adalah token acak 160-bit, bukan ID, jadi tiket tidak bisa ditebak atau dipalsukan
                    'token_qr'          => bin2hex(random_bytes(20)),
                    'nama_peserta'      => mb_substr(trim($peserta[$i] ?? '') ?: $pemesanan['nama_pemesan'], 0, 100),
                    'status'            => 'valid',
                    'created_at'        => date('Y-m-d H:i:s'),
                ]);
                $i++;
            }
        }
    }

    /** Gambar QR (PNG, data URI) untuk halaman e-ticket dan PDF. */
    public static function qr(string $token): string
    {
        return (new QRCode(new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64'    => true,
            'scale'           => 8,
            'quietzoneSize'   => 2,
        ])))->render($token);
    }
}
