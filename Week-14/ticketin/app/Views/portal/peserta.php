<?= $this->extend('layouts/portal') ?>

<?= $this->section('content') ?>
<div class="stat p-0">
    <form class="p-3 row g-2" method="get">
        <div class="col-md-4"><input class="form-control" name="q" value="<?= esc($f['q']) ?>" placeholder="Kode tiket atau nama peserta" aria-label="Cari"></div>
        <div class="col-md-4"><select class="form-select" name="acara" aria-label="Acara"><option value="">Semua acara</option><?php foreach ($acara as $id => $n): ?><option value="<?= $id ?>" <?= $f['acara'] === $id ? 'selected' : '' ?>><?= esc($n) ?></option><?php endforeach ?></select></div>
        <div class="col-md-2"><select class="form-select" name="status" aria-label="Status"><option value="">Semua</option><option value="valid" <?= $f['status'] === 'valid' ? 'selected' : '' ?>>Belum masuk</option><option value="terpakai" <?= $f['status'] === 'terpakai' ? 'selected' : '' ?>>Sudah masuk</option></select></div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Filter</button></div>
    </form>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Kode tiket</th><th>Peserta</th><th>Acara</th><th>Kategori</th><th>Pesanan</th><th>Status</th><th>Check-in</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $t): ?>
            <tr><td class="font-monospace"><?= esc($t['kode']) ?></td><td class="fw-semibold"><?= esc($t['nama_peserta']) ?></td><td class="small"><?= esc($t['acara']) ?></td><td><?= esc($t['nama_tiket']) ?></td>
                <td class="font-monospace small"><?= esc($t['kode_pesanan']) ?></td><td><?= badge($t['status']) ?></td><td class="small text-nowrap"><?= tanggal($t['dipakai_at'], false, true) ?></td></tr>
        <?php endforeach ?>
        <?php if ($rows === []): ?><tr><td colspan="7" class="text-center text-secondary py-4">Belum ada e-ticket.</td></tr><?php endif ?>
        </tbody>
    </table></div>
    <div class="p-3"><?= $pager->links('default', 'bs5') ?></div>
</div>
<?= $this->endSection() ?>
