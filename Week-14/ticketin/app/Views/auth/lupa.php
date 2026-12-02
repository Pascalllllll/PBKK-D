<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<div class="container"><div class="row justify-content-center"><div class="col-md-7 col-lg-5">
    <div class="kotak p-4 p-md-5">
        <h1 class="h4 fw-bold mb-1">Lupa kata sandi</h1>
        <p class="small text-secondary mb-4">Masukkan email akun Anda. Kami kirimkan tautan untuk membuat kata sandi baru.</p>
        <?php if ($tautan = session('tautan_dev')): ?>
            <div class="alert alert-secondary small"><strong>Mode pengembangan:</strong> belum ada server email, jadi tautannya ditampilkan di sini.<br><a href="<?= esc($tautan) ?>" class="text-break"><?= esc($tautan) ?></a></div>
        <?php endif ?>
        <?= form_open(url_to('lupa.proses')) ?>
            <div class="mb-4"><label class="form-label" for="email">Email</label><input class="form-control<?= invalid('email') ?>" type="email" id="email" name="email" value="<?= old('email') ?>"><?= field_error('email') ?></div>
            <button class="btn btn-primary w-100 py-2">Kirim tautan reset</button>
        <?= form_close() ?>
        <div class="text-center mt-3"><a class="small" href="<?= url_to('masuk') ?>">Kembali ke halaman masuk</a></div>
    </div>
</div></div></div>
<?= $this->endSection() ?>
