<?php

namespace App\Services;

use App\Models\AcaraModel;
use App\Models\TiketModel;

class PemesananService
{
    use Transaksi;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Membuat pesanan dan mereservasi stok.
     * Baris tiket dikunci (FOR UPDATE), jadi dua orang yang membeli tiket terakhir bersamaan
     * tidak bisa sama-sama berhasil. Harga selalu diambil dari database, bukan dari form.
     *
     * @param array<int,int>  $jumlah  [tiket_id => qty]
     * @param list<string>    $peserta nama peserta, satu per tiket
     * @param array{nama: string, email: string, telepon: string} $pemesan
     */
    public function buat(int $userId, array $acara, array $jumlah, array $pemesan, array $peserta, string $metode): array
    {
        $jumlah = array_filter(array_map('intval', $jumlah), static fn ($q) => $q > 0);
        if ($jumlah === []) {
            throw new BisnisException('Pilih minimal satu tiket.');
        }
        if ($acara['status'] !== 'terbit' || $acara['tanggal'] < date('Y-m-d')) {
            throw new BisnisException('Acara ini tidak sedang menjual tiket.');
        }
        if (count($peserta) !== array_sum($jumlah)) {
            throw new BisnisException('Isi nama untuk setiap peserta.');
        }

        return $this->transaksi(function () use ($userId, $acara, $jumlah, $pemesan, $peserta, $metode): array {
            $tiket = $this->db->query(
                'SELECT * FROM tiket WHERE id IN ? AND acara_id = ? AND deleted_at IS NULL ORDER BY id FOR UPDATE',
                [array_keys($jumlah), $acara['id']],
            )->getResultArray();
            if (count($tiket) !== count($jumlah)) {
                throw new BisnisException('Tiket yang dipilih tidak ditemukan.');
            }

            $subtotal = 0;
            $item     = [];
            foreach ($tiket as $t) {
                $qty  = $jumlah[$t['id']];
                $sisa = $t['kuota'] - $t['dipesan'] - $t['terjual'];
                $pesan = match (TiketModel::statusJual($t)) {
                    'nonaktif' => 'penjualannya dihentikan',
                    'belum'    => 'belum mulai dijual',
                    'berakhir' => 'sudah tidak dijual',
                    'habis'    => 'sudah habis',
                    default    => null,
                };
                if ($pesan) {
                    throw new BisnisException("Tiket {$t['nama']} {$pesan}.");
                }
                if ($qty > $t['maks_per_pesanan']) {
                    throw new BisnisException("Tiket {$t['nama']} maksimal {$t['maks_per_pesanan']} per pesanan.");
                }
                if ($qty > $sisa) {
                    throw new BisnisException("Sisa tiket {$t['nama']} tinggal {$sisa}.");
                }
                $item[]    = ['tiket_id' => $t['id'], 'nama_tiket' => $t['nama'], 'harga' => $t['harga'], 'qty' => $qty, 'subtotal' => $t['harga'] * $qty];
                $subtotal += $t['harga'] * $qty;
            }

            $gratis = $subtotal === 0;
            $biaya  = $gratis ? 0 : (int) pengaturan('biaya_layanan');
            $kode   = $this->kodeUnik('TKT', 'pemesanan', 'kode');
            $this->db->table('pemesanan')->insert([
                'kode'            => $kode,
                'user_id'         => $userId,
                'acara_id'        => $acara['id'],
                'nama_pemesan'    => $pemesan['nama'],
                'email_pemesan'   => $pemesan['email'],
                'telepon_pemesan' => $pemesan['telepon'],
                'peserta'         => json_encode(array_values($peserta)),
                'subtotal'        => $subtotal,
                'biaya_layanan'   => $biaya,
                'total'           => $subtotal + $biaya,
                'status'          => 'menunggu',
                'kedaluwarsa_at'  => date('Y-m-d H:i:s', time() + 60 * (int) pengaturan('batas_bayar_menit')),
                'created_at'      => date('Y-m-d H:i:s'),
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);
            $id = (int) $this->db->insertID();

            foreach ($item as $it) {
                $this->db->table('pemesanan_item')->insert($it + ['pemesanan_id' => $id]);
                // Stok direservasi, belum terjual. Kembali tersedia jika pesanan kedaluwarsa.
                $this->db->query('UPDATE tiket SET dipesan = dipesan + ? WHERE id = ?', [$it['qty'], $it['tiket_id']]);
            }

            $bayar = new PembayaranService();
            $bayar->buat($id, $gratis ? 'gratis' : $metode, $subtotal + $biaya);
            // Acara gratis tidak perlu dibayar: langsung lunas dan e-ticket terbit
            if ($gratis) {
                $bayar->lunasi($id, null);
            }

            return ['id' => $id, 'kode' => $kode];
        });
    }

    /** Pesanan menunggu yang lewat batas bayar: status kedaluwarsa dan stok reservasi dikembalikan. */
    public function kedaluwarsakan(): int
    {
        $ids = array_column($this->db->table('pemesanan')->select('id')->where('status', 'menunggu')
            ->where('kedaluwarsa_at <', date('Y-m-d H:i:s'))->limit(50)->get()->getResultArray(), 'id');

        $n = 0;
        foreach ($ids as $id) {
            $n += $this->transaksi(function () use ($id): int {
                // Dikunci dan dicek ulang: bisa saja pesanan baru saja dilunasi oleh webhook
                $p = $this->db->query('SELECT status FROM pemesanan WHERE id = ? FOR UPDATE', [$id])->getRowArray();
                if ($p['status'] !== 'menunggu') {
                    return 0;
                }
                $this->lepasReservasi((int) $id);
                $this->db->table('pemesanan')->where('id', $id)->update(['status' => 'kedaluwarsa', 'updated_at' => date('Y-m-d H:i:s')]);
                $this->db->table('pembayaran')->where('pemesanan_id', $id)->update(['status' => 'kedaluwarsa', 'updated_at' => date('Y-m-d H:i:s')]);

                return 1;
            });
        }

        return $n;
    }

    /** Pelanggan membatalkan pesanan yang belum dibayar. */
    public function batal(int $id): void
    {
        $this->transaksi(function () use ($id): void {
            $p = $this->db->query('SELECT status FROM pemesanan WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (($p['status'] ?? null) !== 'menunggu') {
                throw new BisnisException('Hanya pesanan yang belum dibayar yang bisa dibatalkan.');
            }
            $this->lepasReservasi($id);
            $this->db->table('pemesanan')->where('id', $id)->update(['status' => 'batal', 'updated_at' => date('Y-m-d H:i:s')]);
            $this->db->table('pembayaran')->where('pemesanan_id', $id)->update(['status' => 'batal', 'updated_at' => date('Y-m-d H:i:s')]);
        });
    }

    private function lepasReservasi(int $pemesananId): void
    {
        foreach ($this->db->table('pemesanan_item')->where('pemesanan_id', $pemesananId)->get()->getResultArray() as $it) {
            $this->db->query('UPDATE tiket SET dipesan = GREATEST(dipesan - ?, 0) WHERE id = ?', [$it['qty'], $it['tiket_id']]);
        }
    }

    /** Acara yang boleh dipesan publik, atau null. */
    public static function acaraTerbit(string $slug): ?array
    {
        return model(AcaraModel::class)->lengkap()->where(['acara.slug' => $slug, 'acara.status' => 'terbit'])->first();
    }
}
