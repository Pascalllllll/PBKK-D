<?= $this->extend(punya_role('pelanggan') ? 'layouts/publik' : 'layouts/portal') ?>

<?= $this->section('content') ?>
<div class="<?= punya_role('pelanggan') ? 'container' : '' ?>">
    <?php if (punya_role('pelanggan')): ?><h1 class="h4 fw-bold mb-3">Profil</h1><?php endif ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="kotak p-4 h-100">
                <h2 class="h6 fw-bold mb-3">Data diri</h2>
                <?= form_open(url_to('profil.simpan'), ['novalidate' => true]) ?>
                    <div class="mb-3"><label class="form-label" for="nama">Nama</label><input class="form-control<?= invalid('nama') ?>" id="nama" name="nama" value="<?= old('nama', $u['nama']) ?>"><?= field_error('nama') ?></div>
                    <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control<?= invalid('email') ?>" type="email" id="email" name="email" value="<?= old('email', $u['email']) ?>"><?= field_error('email') ?></div>
                    <div class="mb-3"><label class="form-label" for="telepon">Nomor HP</label><input class="form-control<?= invalid('telepon') ?>" id="telepon" name="telepon" value="<?= old('telepon', $u['telepon']) ?>"><?= field_error('telepon') ?></div>
                    <button class="btn btn-primary">Simpan</button>
                <?= form_close() ?>
            </div>
        </div>
        <div class="col-lg-6" id="sandi">
            <div class="kotak p-4 h-100">
                <h2 class="h6 fw-bold mb-3">Ganti kata sandi</h2>
                <?= form_open(url_to('profil.sandi'), ['novalidate' => true]) ?>
                    <div class="mb-3"><label class="form-label" for="sandi_lama">Kata sandi lama</label><input class="form-control<?= invalid('sandi_lama') ?>" type="password" id="sandi_lama" name="sandi_lama" autocomplete="current-password"><?= field_error('sandi_lama') ?></div>
                    <div class="mb-3"><label class="form-label" for="password">Kata sandi baru</label><input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password" autocomplete="new-password"><?= field_error('password') ?></div>
                    <div class="mb-3"><label class="form-label" for="konfirmasi">Ulangi kata sandi baru</label><input class="form-control<?= invalid('konfirmasi') ?>" type="password" id="konfirmasi" name="konfirmasi" autocomplete="new-password"><?= field_error('konfirmasi') ?></div>
                    <button class="btn btn-outline-primary">Ganti kata sandi</button>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
