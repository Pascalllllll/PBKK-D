<?php

namespace App\Services;

/** Laporan dalam bentuk seragam: judul, kolom, baris, kolom uang. Satu data untuk tampilan, CSV, dan PDF. */
class LaporanService
{
    public const JENIS = [
        'pendapatan' => 'Pendapatan per acara',
        'kategori'   => 'Penjualan per kategori tiket',
        'transaksi'  => 'Transaksi lunas',
        'kehadiran'  => 'Kehadiran peserta',
    ];

    /**
     * @param array{dari: string, sampai: string, acara?: int} $f
     * @param list<int>|null $acaraIds batasan untuk penyelenggara; null = semua acara (admin)
     */
    public function susun(string $jenis, array $f, ?array $acaraIds): array
    {
        $db = db_connect();
        $q  = $db->table('pemesanan p')->join('acara a', 'a.id = p.acara_id')
            ->where('p.status', 'lunas')
            ->where('p.lunas_at >=', $f['dari'] . ' 00:00:00')->where('p.lunas_at <=', $f['sampai'] . ' 23:59:59');
        if ($acaraIds !== null) {
            $q->whereIn('p.acara_id', $acaraIds ?: [0]);
        }
        if (! empty($f['acara'])) {
            $q->where('p.acara_id', (int) $f['acara']);
        }

        [$kolom, $uang, $rows] = match ($jenis) {
            'pendapatan' => [
                ['Acara', 'Tanggal acara', 'Pesanan', 'Tiket', 'Penjualan tiket', 'Biaya layanan', 'Total diterima'],
                ['Penjualan tiket', 'Biaya layanan', 'Total diterima'],
                $q->select("a.nama AS `Acara`, a.tanggal AS `Tanggal acara`, COUNT(DISTINCT p.id) AS `Pesanan`,
                        (SELECT SUM(i.qty) FROM pemesanan_item i JOIN pemesanan x ON x.id = i.pemesanan_id WHERE x.acara_id = a.id AND x.status = 'lunas'
                            AND x.lunas_at BETWEEN " . $db->escape($f['dari'] . ' 00:00:00') . ' AND ' . $db->escape($f['sampai'] . ' 23:59:59') . ") AS `Tiket`,
                        SUM(p.subtotal) AS `Penjualan tiket`, SUM(p.biaya_layanan) AS `Biaya layanan`, SUM(p.total) AS `Total diterima`")
                    ->groupBy('a.id')->orderBy('`Total diterima`', 'DESC', false)->get()->getResultArray(),
            ],
            'kategori' => [
                ['Acara', 'Kategori tiket', 'Harga', 'Terjual', 'Pendapatan'],
                ['Harga', 'Pendapatan'],
                $q->join('pemesanan_item i', 'i.pemesanan_id = p.id')
                    ->select('a.nama AS `Acara`, i.nama_tiket AS `Kategori tiket`, i.harga AS `Harga`, SUM(i.qty) AS `Terjual`, SUM(i.subtotal) AS `Pendapatan`')
                    ->groupBy('a.id, i.tiket_id, i.nama_tiket, i.harga')->orderBy('a.nama')->orderBy('`Pendapatan`', 'DESC', false)->get()->getResultArray(),
            ],
            'transaksi' => [
                ['Kode', 'Waktu lunas', 'Pemesan', 'Acara', 'Metode', 'Total'],
                ['Total'],
                $q->join('pembayaran b', 'b.pemesanan_id = p.id')
                    ->select('p.kode AS `Kode`, p.lunas_at AS `Waktu lunas`, p.nama_pemesan AS `Pemesan`, a.nama AS `Acara`, b.metode AS `Metode`, p.total AS `Total`')
                    ->orderBy('p.lunas_at', 'DESC')->get()->getResultArray(),
            ],
            'kehadiran' => [
                ['Acara', 'Tanggal acara', 'Tiket terbit', 'Hadir', 'Belum hadir', 'Persentase hadir'],
                [],
                $q->join('pemesanan_item i', 'i.pemesanan_id = p.id')->join('e_tiket e', 'e.pemesanan_item_id = i.id')
                    ->select("a.nama AS `Acara`, a.tanggal AS `Tanggal acara`, COUNT(e.id) AS `Tiket terbit`, SUM(e.status = 'terpakai') AS `Hadir`,
                        COUNT(e.id) - SUM(e.status = 'terpakai') AS `Belum hadir`, CONCAT(ROUND(100 * SUM(e.status = 'terpakai') / COUNT(e.id)), '%') AS `Persentase hadir`")
                    ->groupBy('a.id')->orderBy('a.tanggal')->get()->getResultArray(),
            ],
        };

        if ($jenis === 'transaksi') {
            foreach ($rows as &$r) {
                $r['Metode'] = \App\Models\PembayaranModel::METODE[$r['Metode']] ?? $r['Metode'];
            }
        }

        $total = [];
        foreach ($uang as $k) {
            $total[$k] = array_sum(array_column($rows, $k));
        }

        return ['judul' => self::JENIS[$jenis], 'kolom' => $kolom, 'uang' => $uang, 'rows' => $rows, 'total' => $total, 'filter' => $f];
    }

    public function csv(array $lap): string
    {
        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8 dengan benar
        fputcsv($f, $lap['kolom'], ';');
        foreach ($lap['rows'] as $r) {
            fputcsv($f, array_values($r), ';');
        }
        if ($lap['total']) {
            fputcsv($f, array_map(static fn ($k) => $lap['total'][$k] ?? '', $lap['kolom']), ';');
        }
        rewind($f);

        return stream_get_contents($f);
    }
}
