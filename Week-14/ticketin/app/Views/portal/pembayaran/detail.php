<?= $this->extend('layouts/portal') ?>

<?= $this->section('subjudul') ?><div class="small text-secondary"><?= esc($b['kode']) ?> · <?= esc($b['acara']) ?></div><?= $this->endSection() ?>
<?= $this->section('aksi') ?><a class="btn btn-sm btn-outline-secondary" href="<?= url_to('portal.pembayaran') ?>"><i class="bi bi-arrow-left"></i> Pembayaran</a><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-xl-4">
        <div class="stat">
            <dl class="row small mb-0">
                <dt class="col-5 fw-normal text-secondary">Status</dt><dd class="col-7"><?= badge($b['status']) ?></dd>
                <dt class="col-5 fw-normal text-secondary">Metode</dt><dd class="col-7"><?= \App\Models\PembayaranModel::METODE[$b['metode']] ?></dd>
                <dt class="col-5 fw-normal text-secondary">No. VA</dt><dd class="col-7 font-monospace"><?= esc($b['nomor_va'] ?? '-') ?></dd>
                <dt class="col-5 fw-normal text-secondary">Jumlah</dt><dd class="col-7 fw-bold"><?= rupiah($b['jumlah']) ?></dd>
                <dt class="col-5 fw-normal text-secondary">Pemesan</dt><dd class="col-7"><?= esc($b['nama_pemesan']) ?></dd>
                <dt class="col-5 fw-normal text-secondary">Lunas</dt><dd class="col-7"><?= tanggal($b['lunas_at'], false, true) ?></dd>
                <dt class="col-5 fw-normal text-secondary">Verifikasi</dt><dd class="col-7"><?= $b['verifikator'] ? 'Manual oleh ' . esc($b['verifikator']) : ($b['status'] === 'lunas' ? 'Webhook' : '-') ?></dd>
            </dl>
            <?php if ($b['status'] === 'menunggu'): ?>
                <hr>
                <p class="small text-secondary">Gunakan verifikasi manual bila dana sudah masuk tetapi callback gateway tidak sampai.</p>
                <?= form_open(url_to('portal.pembayaran.verifikasi', $b['id']), ['data-confirm' => 'Tandai pembayaran ini lunas?']) ?><button class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i>Verifikasi manual</button><?= form_close() ?>
            <?php endif ?>
        </div>
    </div>
    <div class="col-xl-8">
        <div class="stat p-0">
            <div class="p-3 fw-bold">Log callback payment gateway</div>
            <div class="table-responsive"><table class="table align-middle mb-0 small">
                <thead><tr><th>Waktu</th><th>Event ID</th><th>Signature</th><th>Hasil</th><th>Payload</th></tr></thead>
                <tbody>
                <?php foreach ($log as $l): ?>
                    <tr>
                        <td class="text-nowrap"><?= tanggal($l['created_at'], false, true) ?></td>
                        <td class="font-monospace"><?= esc($l['event_id']) ?></td>
                        <td><?= $l['signature_valid'] ? '<span class="badge text-bg-success">Valid</span>' : '<span class="badge text-bg-danger">Tidak valid</span>' ?></td>
                        <td><code><?= esc($l['hasil']) ?></code></td>
                        <td style="max-width:22rem"><pre class="payload"><?= esc($l['payload']) ?></pre></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($log === []): ?><tr><td colspan="5" class="text-center text-secondary py-3">Belum ada callback.</td></tr><?php endif ?>
                </tbody>
            </table></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
