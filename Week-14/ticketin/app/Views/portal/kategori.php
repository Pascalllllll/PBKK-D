<?= $this->extend('layouts/portal') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-xl-7">
        <div class="stat p-0"><div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>Kategori</th><th>Ikon</th><th class="text-center">Acara mendatang</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $k): ?>
                <tr>
                    <td><?= form_open(url_to('portal.kategori.perbarui', $k['id']), ['class' => 'd-flex gap-2', 'id' => 'ubah' . $k['id']]) ?><input class="form-control form-control-sm" name="nama" value="<?= esc($k['nama']) ?>" aria-label="Nama"><?= form_close() ?></td>
                    <td><div class="d-flex align-items-center gap-2"><i class="bi bi-<?= esc($k['ikon']) ?> fs-5 text-primary"></i><input form="ubah<?= $k['id'] ?>" class="form-control form-control-sm" style="width:9rem" name="ikon" value="<?= esc($k['ikon']) ?>" aria-label="Ikon"></div></td>
                    <td class="text-center"><?= $k['jumlah'] ?></td>
                    <td class="text-end text-nowrap">
                        <button form="ubah<?= $k['id'] ?>" class="btn btn-sm btn-outline-primary">Simpan</button>
                        <?= form_open(url_to('portal.kategori.hapus', $k['id']), ['class' => 'd-inline', 'data-confirm' => "Hapus kategori {$k['nama']}?"]) ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button><?= form_close() ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table></div></div>
    </div>
    <div class="col-xl-5">
        <div class="stat">
            <h2 class="h6 fw-bold mb-3">Tambah kategori</h2>
            <?= form_open(url_to('portal.kategori.simpan')) ?>
                <div class="mb-3"><label class="form-label" for="nama">Nama</label><input class="form-control<?= invalid('nama') . invalid('slug') ?>" id="nama" name="nama" value="<?= old('nama') ?>"><?= field_error('nama') ?: field_error('slug') ?></div>
                <div class="mb-3"><label class="form-label" for="ikon">Ikon Bootstrap Icons</label><input class="form-control" id="ikon" name="ikon" value="<?= old('ikon', 'tag') ?>"><div class="form-text">Nama ikon tanpa awalan <code>bi-</code>, misalnya <code>music-note-beamed</code>.</div></div>
                <button class="btn btn-primary">Tambah</button>
            <?= form_close() ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
