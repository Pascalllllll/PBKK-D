<?= $this->extend('layouts/portal') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="chip<?= $f['status'] === '' ? ' active' : '' ?>" href="<?= url_to('portal.pembayaran') ?>">Semua</a>
    <?php foreach (['menunggu' => 'Menunggu', 'lunas' => 'Lunas', 'kedaluwarsa' => 'Kedaluwarsa', 'batal' => 'Dibatalkan'] as $k => $n): ?><a class="chip<?= $f['status'] === $k ? ' active' : '' ?>" href="<?= url_to('portal.pembayaran') ?>?status=<?= $k ?>"><?= $n ?></a><?php endforeach ?>
</div>
<div class="stat p-0">
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Referensi</th><th>Pesanan</th><th>Metode</th><th class="text-end">Jumlah</th><th>Status</th><th>Diverifikasi</th><th class="text-center">Log</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $b): ?>
            <tr>
                <td class="font-monospace small"><?= esc($b['referensi']) ?></td>
                <td><div class="font-monospace small"><?= esc($b['kode']) ?></div><div class="small text-secondary"><?= esc($b['nama_pemesan']) ?> · <?= esc($b['acara']) ?></div></td>
                <td class="small"><?= \App\Models\PembayaranModel::METODE[$b['metode']] ?></td>
                <td class="text-end"><?= rupiah($b['jumlah'], true) ?></td>
                <td><?= badge($b['status']) ?></td>
                <td class="small"><?= $b['status'] === 'lunas' ? ($b['verifikator'] ? 'Manual: ' . esc($b['verifikator']) : ($b['metode'] === 'gratis' ? 'Otomatis (gratis)' : 'Webhook')) : '-' ?></td>
                <td class="text-center"><?= $b['jumlah_log'] ?></td>
                <td class="text-end text-nowrap">
                    <?php if ($b['status'] === 'menunggu'): ?>
                        <?= form_open(url_to('portal.pembayaran.verifikasi', $b['id']), ['class' => 'd-inline', 'data-confirm' => "Tandai {$b['kode']} lunas? E-ticket akan langsung terbit."]) ?><button class="btn btn-sm btn-success">Verifikasi</button><?= form_close() ?>
                    <?php endif ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= url_to('portal.pembayaran.detail', $b['id']) ?>">Detail</a>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
    <div class="p-3"><?= $pager->links('default', 'bs5') ?></div>
</div>
<?= $this->endSection() ?>
