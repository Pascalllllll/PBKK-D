<?= $this->extend('layouts/portal') ?>

<?= $this->section('content') ?>
<div class="row"><div class="col-xl-6">
<?= form_open(url_to('portal.pengaturan.simpan'), ['class' => 'stat', 'novalidate' => true]) ?>
    <div class="mb-3">
        <label class="form-label" for="biaya_layanan">Biaya layanan per pesanan</label>
        <div class="input-group"><span class="input-group-text">Rp</span><input class="form-control<?= invalid('biaya_layanan') ?>" type="number" min="0" id="biaya_layanan" name="biaya_layanan" value="<?= old('biaya_layanan', pengaturan('biaya_layanan')) ?>"><?= field_error('biaya_layanan') ?></div>
        <div class="form-text">Tidak dikenakan untuk pesanan tiket gratis.</div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="batas_bayar_menit">Batas waktu pembayaran</label>
        <div class="input-group"><input class="form-control<?= invalid('batas_bayar_menit') ?>" type="number" min="5" max="1440" id="batas_bayar_menit" name="batas_bayar_menit" value="<?= old('batas_bayar_menit', pengaturan('batas_bayar_menit')) ?>"><span class="input-group-text">menit</span><?= field_error('batas_bayar_menit') ?></div>
        <div class="form-text">Selama waktu ini kuota tiket ditahan. Setelahnya pesanan kedaluwarsa dan kuota dilepas.</div>
    </div>
    <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" role="switch" id="wajib_review" name="wajib_review" value="1" <?= pengaturan('wajib_review') === '1' ? 'checked' : '' ?>>
        <label class="form-check-label" for="wajib_review">Acara baru dari penyelenggara wajib disetujui admin</label>
    </div>
    <button class="btn btn-primary">Simpan pengaturan</button>
<?= form_close() ?>
</div></div>
<?= $this->endSection() ?>
