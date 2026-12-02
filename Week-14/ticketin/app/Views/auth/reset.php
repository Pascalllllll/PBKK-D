<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<div class="container"><div class="row justify-content-center"><div class="col-md-7 col-lg-5">
    <div class="kotak p-4 p-md-5">
        <h1 class="h4 fw-bold mb-4">Atur kata sandi baru</h1>
        <?= form_open(url_to('reset.proses', $token)) ?>
            <div class="mb-3"><label class="form-label" for="password">Kata sandi baru</label><input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password" autocomplete="new-password"><?= field_error('password') ?></div>
            <div class="mb-4"><label class="form-label" for="konfirmasi">Ulangi kata sandi</label><input class="form-control<?= invalid('konfirmasi') ?>" type="password" id="konfirmasi" name="konfirmasi" autocomplete="new-password"><?= field_error('konfirmasi') ?></div>
            <button class="btn btn-primary w-100 py-2">Simpan</button>
        <?= form_close() ?>
    </div>
</div></div></div>
<?= $this->endSection() ?>
