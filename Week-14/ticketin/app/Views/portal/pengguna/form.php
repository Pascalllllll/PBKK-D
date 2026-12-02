<?= $this->extend('layouts/portal') ?>

<?= $this->section('aksi') ?><a class="btn btn-sm btn-outline-secondary" href="<?= url_to('portal.pengguna') ?>"><i class="bi bi-arrow-left"></i> Pengguna</a><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $v = static fn ($k, $d = '') => old($k, $u[$k] ?? $d); $tugasLama = array_map('intval', (array) (old('tugas') ?? $tugas)); ?>
<?= form_open($u ? url_to('portal.pengguna.perbarui', $u['id']) : url_to('portal.pengguna.simpan'), ['novalidate' => true]) ?>
<div class="row g-4">
    <div class="col-xl-6">
        <div class="stat">
            <div class="mb-3"><label class="form-label" for="nama">Nama</label><input class="form-control<?= invalid('nama') ?>" id="nama" name="nama" value="<?= esc($v('nama')) ?>"><?= field_error('nama') ?></div>
            <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control<?= invalid('email') ?>" type="email" id="email" name="email" value="<?= esc($v('email')) ?>"><?= field_error('email') ?></div>
            <div class="mb-3"><label class="form-label" for="telepon">Nomor HP</label><input class="form-control<?= invalid('telepon') ?>" id="telepon" name="telepon" value="<?= esc($v('telepon')) ?>"><?= field_error('telepon') ?></div>
            <div class="mb-3"><label class="form-label" for="role">Role</label>
                <select class="form-select" id="role" name="role" <?= $u && (int) $u['id'] === user('id') ? 'disabled' : '' ?>>
                    <?php foreach (\App\Models\UserModel::ROLE as $k => $n): ?><option value="<?= $k ?>" <?= $v('role', 'pelanggan') === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach ?>
                </select></div>
            <div><label class="form-label" for="password">Kata sandi<?= $u ? ' baru <span class="small text-secondary">(kosongkan bila tidak diganti)</span>' : '' ?></label><input class="form-control<?= invalid('password') ?>" type="password" id="password" name="password" autocomplete="new-password"><?= field_error('password') ?></div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="stat" id="kotakTugas">
            <h2 class="h6 fw-bold">Penugasan petugas</h2>
            <p class="small text-secondary">Hanya untuk role Petugas Tiket. Petugas hanya bisa memindai tiket pada acara yang dicentang.</p>
            <?php foreach ($acara as $id => $n): ?>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="tugas[]" value="<?= $id ?>" id="tugas<?= $id ?>" <?= in_array($id, $tugasLama, true) ? 'checked' : '' ?>><label class="form-check-label" for="tugas<?= $id ?>"><?= esc($n) ?></label></div>
            <?php endforeach ?>
        </div>
        <button class="btn btn-primary mt-3"><?= $u ? 'Simpan perubahan' : 'Tambah pengguna' ?></button>
    </div>
</div>
<?= form_close() ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        var role = document.getElementById('role'), kotak = document.getElementById('kotakTugas');
        var atur = function () { kotak.style.opacity = role.value === 'petugas' ? 1 : .45; kotak.querySelectorAll('input').forEach(function (i) { i.disabled = role.value !== 'petugas'; }); };
        role.addEventListener('change', atur); atur();
    })();
</script>
<?= $this->endSection() ?>
