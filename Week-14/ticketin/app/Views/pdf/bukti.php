<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
    @page { margin: 36px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1f2937; }
    h1 { font-size: 18px; margin: 0; color: #312e81; }
    .lunas { display: inline-block; border: 2px solid #15803d; color: #15803d; padding: 2px 10px; font-weight: bold; border-radius: 6px; }
    table { width: 100%; border-collapse: collapse; }
    .info td { padding: 3px 0; }
    .rinci th { text-align: left; border-bottom: 1px solid #d1d5db; padding: 6px 4px; font-size: 10px; color: #6b7280; }
    .rinci td { padding: 6px 4px; border-bottom: 1px solid #f3f4f6; }
    .kanan { text-align: right; }
    .total td { font-weight: bold; font-size: 13px; border-top: 2px solid #312e81; }
</style></head>
<body>
<table><tr><td><h1>Ticketin</h1><div style="color:#6b7280">Bukti transaksi</div></td><td class="kanan"><span class="lunas">LUNAS</span></td></tr></table>
<hr>
<table class="info">
    <tr><td style="width:30%">Kode pesanan</td><td><strong><?= esc($p['kode']) ?></strong></td></tr>
    <tr><td>Referensi pembayaran</td><td><?= esc($bayar['referensi']) ?></td></tr>
    <tr><td>Metode</td><td><?= \App\Models\PembayaranModel::METODE[$bayar['metode']] ?><?= $bayar['nomor_va'] ? ' · ' . esc($bayar['nomor_va']) : '' ?></td></tr>
    <tr><td>Waktu lunas</td><td><?= tanggal($p['lunas_at'], true, true) ?> WIB</td></tr>
    <tr><td>Pemesan</td><td><?= esc($p['nama_pemesan']) ?> (<?= esc($p['email_pemesan']) ?>)</td></tr>
    <tr><td>Acara</td><td><?= esc($p['acara']) ?>, <?= tanggal($p['tanggal']) ?></td></tr>
</table>
<br>
<table class="rinci">
    <tr><th>Tiket</th><th class="kanan">Harga</th><th class="kanan">Jumlah</th><th class="kanan">Subtotal</th></tr>
    <?php foreach ($item as $it): ?><tr><td><?= esc($it['nama_tiket']) ?></td><td class="kanan"><?= rupiah($it['harga']) ?></td><td class="kanan"><?= $it['qty'] ?></td><td class="kanan"><?= rupiah($it['subtotal']) ?></td></tr><?php endforeach ?>
    <tr><td colspan="3" class="kanan">Biaya layanan</td><td class="kanan"><?= rupiah($p['biaya_layanan']) ?></td></tr>
    <tr class="total"><td colspan="3" class="kanan">Total dibayar</td><td class="kanan"><?= rupiah($p['total']) ?></td></tr>
</table>
<p style="color:#6b7280; margin-top:24px">Dokumen ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan. E-ticket dapat diunduh dari menu Tiket Saya.</p>
</body></html>
