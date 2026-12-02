<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<div class="container">
    <h1 class="h4 fw-bold mb-3">Pesanan Saya</h1>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="chip<?= $status === '' ? ' active' : '' ?>" href="<?= url_to('pesanan') ?>">Semua</a>
        <?php foreach (\App\Models\PemesananModel::STATUS as $k => $v): ?><a class="chip<?= $status === $k ? ' active' : '' ?>" href="<?= url_to('pesanan') ?>?status=<?= $k ?>"><?= $v ?></a><?php endforeach ?>
    </div>
    <div class="kotak">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Kode</th><th>Acara</th><th class="text-center">Tiket</th><th class="text-end">Total</th><th>Status</th><th>Dipesan</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="font-monospace fw-semibold"><?= esc($r['kode']) ?></td>
                        <td><div class="fw-semibold"><?= esc($r['acara']) ?></div><div class="small text-secondary"><?= tanggal($r['tanggal']) ?></div></td>
                        <td class="text-center"><?= $r['jumlah_tiket'] ?></td>
                        <td class="text-end"><?= rupiah($r['total'], true) ?></td>
                        <td><?= badge($r['status']) ?></td>
                        <td class="small text-secondary text-nowrap"><?= tanggal($r['created_at'], false, true) ?></td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= url_to('pesanan.detail', $r['kode']) ?>"><?= $r['status'] === 'menunggu' ? 'Bayar' : 'Detail' ?></a></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($rows === []): ?><tr><td colspan="7" class="text-center text-secondary py-4">Belum ada pesanan.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3"><?= $pager->links('default', 'bs5') ?></div>
</div>
<?= $this->endSection() ?>
