<?php

namespace App\Services;

use App\Models\LogPembayaranModel;

/**
 * Pembayaran lewat payment gateway (sandbox). Gateway mengirim callback ke /webhook/pembayaran.
 * Keaslian callback dibuktikan dengan signature HMAC-SHA256 memakai kunci rahasia bersama.
 */
class PembayaranService
{
    use Transaksi;

    private const KODE_BANK = ['va_bca' => '39012', 'va_bni' => '98812', 'va_mandiri' => '89508'];

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function buat(int $pemesananId, string $metode, int $jumlah): void
    {
        $this->db->table('pembayaran')->insert([
            'pemesanan_id' => $pemesananId,
            'referensi'    => 'PAY-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4))),
            'metode'       => $metode,
            // Nomor VA = kode bank + 11 digit acak
            'nomor_va'     => isset(self::KODE_BANK[$metode]) ? self::KODE_BANK[$metode] . str_pad((string) random_int(0, 99_999_999_999), 11, '0', STR_PAD_LEFT) : null,
            'jumlah'       => $jumlah,
            'status'       => 'menunggu',
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    public static function signature(string $referensi, string $status, int|string $jumlah, string $eventId): string
    {
        return hash_hmac('sha256', "{$referensi}|{$status}|{$jumlah}|{$eventId}", (string) env('payment.serverKey'));
    }

    /**
     * Memproses callback. Mengembalikan [kode HTTP, hasil].
     * Urutan: signature -> idempotensi -> nominal -> catat log -> lunasi.
     *
     * @param array{event_id?: string, referensi?: string, status?: string, jumlah?: int|string, signature?: string} $p
     */
    public function terimaNotifikasi(array $p, ?string $ip = null): array
    {
        $eventId = (string) ($p['event_id'] ?? '');
        $bayar   = $this->db->table('pembayaran')->where('referensi', (string) ($p['referensi'] ?? ''))->get()->getRowArray();
        $sahih   = $eventId !== '' && hash_equals(
            self::signature((string) ($p['referensi'] ?? ''), (string) ($p['status'] ?? ''), (string) ($p['jumlah'] ?? ''), $eventId),
            (string) ($p['signature'] ?? ''),
        );

        [$kode, $hasil] = match (true) {
            ! $sahih         => [401, 'invalid_signature'],
            $bayar === null  => [404, 'unknown_reference'],
            // Hanya log ber-signature sah yang dihitung, jadi callback palsu tidak bisa "memakai" event_id asli
            model(LogPembayaranModel::class)->where(['event_id' => $eventId, 'signature_valid' => 1])->countAllResults() > 0 => [200, 'duplicate'],
            (int) $p['jumlah'] !== (int) $bayar['jumlah'] => [422, 'amount_mismatch'],
            $p['status'] !== 'paid' => [200, 'ignored'],
            default          => [200, 'paid'],
        };

        if ($hasil === 'paid') {
            try {
                $this->lunasi((int) $bayar['pemesanan_id'], null);
            } catch (BisnisException $e) {
                [$kode, $hasil] = [409, 'not_payable'];
            }
        }

        model(LogPembayaranModel::class)->insert([
            'pembayaran_id'   => $bayar['id'] ?? null,
            'event_id'        => mb_substr($eventId ?: '-', 0, 60),
            'payload'         => json_encode($p, JSON_UNESCAPED_SLASHES),
            'signature_valid' => $sahih ? 1 : 0,
            'hasil'           => $hasil,
            'ip'              => $ip,
        ]);

        return [$kode, $hasil];
    }

    /** Payload bertanda tangan seperti yang dikirim gateway. Dipakai tombol simulasi dan pengujian. */
    public static function payloadSandbox(array $bayar, string $status = 'paid'): array
    {
        $p = ['event_id' => 'evt_' . bin2hex(random_bytes(8)), 'referensi' => $bayar['referensi'], 'status' => $status, 'jumlah' => (int) $bayar['jumlah']];

        return $p + ['signature' => self::signature($p['referensi'], $p['status'], $p['jumlah'], $p['event_id'])];
    }

    /**
     * Pelunasan: stok pindah dari reservasi ke terjual, status lunas, e-ticket terbit. Semua dalam satu transaksi.
     * Dipakai webhook, verifikasi manual admin, dan pesanan gratis.
     */
    public function lunasi(int $pemesananId, ?int $verifikator): void
    {
        $this->transaksi(function () use ($pemesananId, $verifikator): void {
            $p = $this->db->query('SELECT * FROM pemesanan WHERE id = ? FOR UPDATE', [$pemesananId])->getRowArray();
            if (($p['status'] ?? null) !== 'menunggu') {
                throw new BisnisException('Pesanan ini tidak sedang menunggu pembayaran.');
            }
            $now = date('Y-m-d H:i:s');

            foreach ($this->db->table('pemesanan_item')->where('pemesanan_id', $pemesananId)->get()->getResultArray() as $it) {
                $this->db->query('UPDATE tiket SET dipesan = GREATEST(dipesan - ?, 0), terjual = terjual + ? WHERE id = ?', [$it['qty'], $it['qty'], $it['tiket_id']]);
            }
            $this->db->table('pemesanan')->where('id', $pemesananId)->update(['status' => 'lunas', 'lunas_at' => $now, 'updated_at' => $now]);
            $this->db->table('pembayaran')->where('pemesanan_id', $pemesananId)
                ->update(['status' => 'lunas', 'lunas_at' => $now, 'diverifikasi_oleh' => $verifikator, 'updated_at' => $now]);

            (new ETiketService())->terbitkan($p);
        });
    }
}
