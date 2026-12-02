<?= $this->extend('layouts/portal') ?>

<?= $this->section('subjudul') ?><div class="small text-secondary"><?= esc($p['acara']) ?> · <?= badge($p['status']) ?></div><?= $this->endSection() ?>
<?= $this->section('aksi') ?><a class="btn btn-sm btn-outline-secondary" href="<?= url_to('portal.pesanan') ?>"><i class="bi bi-arrow-left"></i> Pesanan</a><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-xl-7">
        <div class="stat mb-3">
            <h2 class="h6 fw-bold">Pemesan</h2>
            <div><?= esc($p['nama_pemesan']) ?> · <?= esc($p['email_pemesan']) ?> · <?= esc($p['telepon_pemesan']) ?></div>
            <div class="small text-secondary">Dibuat <?= tanggal($p['created_at'], true, true) ?> · batas bayar <?= tanggal($p['kedaluwarsa_at'], false, true) ?><?= $p['lunas_at'] ? ' · lunas ' . tanggal($p['lunas_at'], false, true) : '' ?></div>
        </div>
        <div class="stat p-0">
            <div class="p-3 fw-bold">E-ticket</div>
            <div class="table-responsive"><table class="table align-middle mb-0 small">
                <thead><tr><th>Kode</th><th>Peserta</th><th>Kategori</th><th>Status</th><th>Check-in</th></tr></thead>
                <tbody>
                <?php foreach ($tiket as $t): ?><tr><td class="font-monospace"><?= esc($t['kode']) ?></td><td><?= esc($t['nama_peserta']) ?></td><td><?= esc($t['nama_tiket']) ?></td><td><?= badge($t['status']) ?></td><td><?= tanggal($t['dipakai_at'], false, true) ?></td></tr><?php endforeach ?>
                <?php if ($tiket === []): ?><tr><td colspan="5" class="text-center text-secondary py-3">E-ticket terbit setelah pesanan lunas.</td></tr><?php endif ?>
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="stat">
            <?php foreach ($item as $it): ?><div class="d-flex justify-content-between small mb-1"><span><?= esc($it['nama_tiket']) ?> × <?= $it['qty'] ?> @ <?= rupiah($it['harga']) ?></span><span><?= rupiah($it['subtotal']) ?></span></div><?php endforeach ?>
            <hr>
            <div class="d-flex justify-content-between small"><span>Biaya layanan</span><span><?= rupiah($p['biaya_layanan']) ?></span></div>
            <div class="d-flex justify-content-between fw-bold mt-2"><span>Total</span><span><?= rupiah($p['total'], true) ?></span></div>
            <hr>
            <div class="small">Pembayaran: <?= \App\Models\PembayaranModel::METODE[$bayar['metode']] ?? '-' ?> · <span class="font-monospace"><?= esc($bayar['referensi']) ?></span> · <?= badge($bayar['status']) ?></div>
            <?php if (user('role') === 'admin'): ?><a class="btn btn-sm btn-outline-primary mt-2" href="<?= url_to('portal.pembayaran.detail', $bayar['id']) ?>">Detail pembayaran &amp; log</a><?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
