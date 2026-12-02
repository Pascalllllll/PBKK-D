<?= $this->extend('layouts/portal') ?>

<?= $this->section('content') ?>
<div class="stat p-0">
    <form class="p-3 row g-2" method="get">
        <div class="col-md-4"><input class="form-control" name="q" value="<?= esc($f['q']) ?>" placeholder="Kode, nama, atau email pemesan" aria-label="Cari"></div>
        <div class="col-md-3"><select class="form-select" name="acara" aria-label="Acara"><option value="">Semua acara</option><?php foreach ($acara as $id => $n): ?><option value="<?= $id ?>" <?= $f['acara'] === $id ? 'selected' : '' ?>><?= esc($n) ?></option><?php endforeach ?></select></div>
        <div class="col-md-3"><select class="form-select" name="status" aria-label="Status"><option value="">Semua status</option><?php foreach (\App\Models\PemesananModel::STATUS as $k => $n): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach ?></select></div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Filter</button></div>
    </form>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Kode</th><th>Pemesan</th><th>Acara</th><th class="text-center">Tiket</th><th class="text-end">Total</th><th>Metode</th><th>Status</th><th>Dibuat</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $p): ?>
            <tr>
                <td><a class="font-monospace fw-semibold" href="<?= url_to('portal.pesanan.detail', $p['id']) ?>"><?= esc($p['kode']) ?></a></td>
                <td><div><?= esc($p['nama_pemesan']) ?></div><div class="small text-secondary"><?= esc($p['email_pemesan']) ?></div></td>
                <td class="small"><?= esc($p['acara']) ?></td>
                <td class="text-center"><?= $p['jumlah_tiket'] ?></td>
                <td class="text-end"><?= rupiah($p['total'], true) ?></td>
                <td class="small"><?= \App\Models\PembayaranModel::METODE[$p['metode']] ?? '-' ?></td>
                <td><?= badge($p['status']) ?></td>
                <td class="small text-secondary text-nowrap"><?= tanggal($p['created_at'], false, true) ?></td>
            </tr>
        <?php endforeach ?>
        <?php if ($rows === []): ?><tr><td colspan="8" class="text-center text-secondary py-4">Tidak ada pesanan.</td></tr><?php endif ?>
        </tbody>
    </table></div>
    <div class="p-3"><?= $pager->links('default', 'bs5') ?></div>
</div>
<?= $this->endSection() ?>
