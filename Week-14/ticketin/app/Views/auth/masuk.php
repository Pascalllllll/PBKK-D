<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<div class="container"><div class="row justify-content-center"><div class="col-md-7 col-lg-5">
    <div class="kotak p-4 p-md-5">
        <h1 class="h4 fw-bold mb-1">Masuk</h1>
        <p class="small text-secondary mb-4">Belum punya akun? <a href="<?= url_to('daftar') ?>">Daftar</a></p>
        <?= form_open(url_to('masuk.proses')) ?>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control<?= invalid('email') ?>" type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="username" autofocus><?= field_error('email') ?>
            </div>
            <div class="mb-2">
                <label class="form-label" for="password">Kata sandi</label>
                <input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password" autocomplete="current-password"><?= field_error('password') ?>
            </div>
            <div class="text-end mb-4"><a class="small" href="<?= url_to('lupa') ?>">Lupa kata sandi?</a></div>
            <button class="btn btn-primary w-100 py-2">Masuk</button>
        <?= form_close() ?>
    </div>
    <details class="small text-secondary mt-3">
        <summary>Akun contoh (sandi semuanya <code>demo1234</code>)</summary>
        <table class="table table-sm small mt-2 mb-0">
            <tr><td><code>admin@ticketin.test</code></td><td>Super Admin</td></tr>
            <tr><td><code>himaskom@ticketin.test</code></td><td>Penyelenggara</td></tr>
            <tr><td><code>petugas@ticketin.test</code></td><td>Petugas tiket</td></tr>
            <tr><td><code>budi@mail.test</code></td><td>Pelanggan</td></tr>
        </table>
    </details>
</div></div></div>
<?= $this->endSection() ?>
