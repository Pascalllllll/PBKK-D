<?= $this->extend('layouts/portal') ?>

<?= $this->section('aksi') ?><a class="btn btn-primary btn-sm" href="<?= url_to('portal.pengguna.baru') ?>"><i class="bi bi-person-plus"></i> Pengguna baru</a><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="stat p-0">
    <form class="p-3 d-flex flex-wrap gap-2" method="get">
        <input class="form-control" style="max-width:18rem" name="q" value="<?= esc($f['q']) ?>" placeholder="Nama atau email" aria-label="Cari">
        <select class="form-select" style="max-width:12rem" name="role" aria-label="Role"><option value="">Semua role</option><?php foreach (\App\Models\UserModel::ROLE as $k => $n): ?><option value="<?= $k ?>" <?= $f['role'] === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach ?></select>
        <button class="btn btn-outline-primary">Filter</button>
    </form>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Pengguna</th><th>Role</th><th>Penugasan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $u): ?>
            <tr class="<?= $u['aktif'] ? '' : 'opacity-50' ?>">
                <td><div class="fw-semibold"><?= esc($u['nama']) ?><?= (int) $u['id'] === user('id') ? ' <span class="small text-secondary fw-normal">(Anda)</span>' : '' ?></div><div class="small text-secondary"><?= esc($u['email']) ?></div></td>
                <td><span class="badge peran-<?= $u['role'] ?>"><?= \App\Models\UserModel::ROLE[$u['role']] ?></span></td>
                <td class="small"><?= $u['role'] === 'petugas' ? (esc($u['tugas']) ?: '<span class="text-danger">Belum ditugaskan</span>') : '-' ?></td>
                <td><?= $u['aktif'] ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-secondary" href="<?= url_to('portal.pengguna.ubah', $u['id']) ?>"><i class="bi bi-pencil"></i></a>
                    <?php if ((int) $u['id'] !== user('id')): ?>
                        <?= form_open(url_to('portal.pengguna.status', $u['id']), ['class' => 'd-inline', 'data-confirm' => ($u['aktif'] ? 'Nonaktifkan ' : 'Aktifkan ') . $u['nama'] . '?']) ?><button class="btn btn-sm <?= $u['aktif'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= $u['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button><?= form_close() ?>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
    <div class="p-3"><?= $pager->links('default', 'bs5') ?></div>
</div>
<?= $this->endSection() ?>
