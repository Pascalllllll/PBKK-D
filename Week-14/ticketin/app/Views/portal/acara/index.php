<?= $this->extend('layouts/portal') ?>

<?= $this->section('aksi') ?><a class="btn btn-primary btn-sm" href="<?= url_to('portal.acara.baru') ?>"><i class="bi bi-plus-lg"></i> Acara baru</a><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="chip<?= $f['status'] === '' ? ' active' : '' ?>" href="<?= url_to('portal.acara') ?>">Semua</a>
    <?php foreach (\App\Models\AcaraModel::STATUS as $k => $v): ?><a class="chip<?= $f['status'] === $k ? ' active' : '' ?>" href="<?= url_to('portal.acara') ?>?status=<?= $k ?>"><?= $v ?></a><?php endforeach ?>
</div>
<div class="stat p-0">
    <form class="p-3 d-flex gap-2" method="get">
        <input type="hidden" name="status" value="<?= esc($f['status']) ?>">
        <input class="form-control" style="max-width:20rem" name="q" value="<?= esc($f['q']) ?>" placeholder="Cari nama acara" aria-label="Cari acara">
        <button class="btn btn-outline-primary">Cari</button>
    </form>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Acara</th><th>Jadwal</th><th class="text-center">Terjual</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $a): ?>
            <tr>
                <td><div class="d-flex gap-2 align-items-center"><img class="thumb" src="<?= poster_url($a['poster']) ?>" alt=""><div>
                    <div class="fw-semibold"><?= esc($a['nama']) ?></div>
                    <div class="small text-secondary"><?= esc($a['kategori']) ?><?= user('role') === 'admin' ? ' · ' . esc($a['penyelenggara']) : '' ?></div>
                    <?php if ($a['status'] === 'draf' && $a['catatan_review']): ?><div class="small text-danger"><i class="bi bi-reply"></i> Dikembalikan: <?= esc($a['catatan_review']) ?></div><?php endif ?>
                </div></div></td>
                <td class="small text-nowrap"><?= tanggal($a['tanggal']) ?><br><span class="text-secondary"><?= esc($a['kota']) ?></span></td>
                <td class="text-center"><?= (int) $a['terjual'] ?></td>
                <td><?= badge($a['status']) ?></td>
                <td class="text-end text-nowrap">
                    <?php if (user('role') === 'admin' && $a['status'] === 'review'): ?>
                        <?= form_open(url_to('portal.acara.review', $a['id']), ['class' => 'd-inline']) ?><input type="hidden" name="keputusan" value="terbit"><button class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Terbitkan</button><?= form_close() ?>
                        <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#tolak<?= $a['id'] ?>">Kembalikan</button>
                    <?php endif ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= url_to('portal.tiket', $a['id']) ?>"><i class="bi bi-ticket-perforated"></i> Tiket</a>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= url_to('portal.acara.ubah', $a['id']) ?>" title="Ubah"><i class="bi bi-pencil"></i></a>
                    <?= form_open(url_to('portal.acara.hapus', $a['id']), ['class' => 'd-inline', 'data-confirm' => "Hapus acara {$a['nama']}? Acara yang sudah punya pesanan akan diarsipkan."]) ?><button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button><?= form_close() ?>
                </td>
            </tr>
            <?php if (user('role') === 'admin' && $a['status'] === 'review'): ?>
                <tr class="collapse" id="tolak<?= $a['id'] ?>"><td colspan="5">
                    <?= form_open(url_to('portal.acara.review', $a['id']), ['class' => 'd-flex gap-2']) ?>
                        <input type="hidden" name="keputusan" value="tolak">
                        <input class="form-control form-control-sm" name="catatan" placeholder="Apa yang perlu diperbaiki penyelenggara?" required>
                        <button class="btn btn-sm btn-danger">Kirim</button>
                    <?= form_close() ?>
                </td></tr>
            <?php endif ?>
        <?php endforeach ?>
        <?php if ($rows === []): ?><tr><td colspan="5" class="text-center text-secondary py-4">Belum ada acara.</td></tr><?php endif ?>
        </tbody>
    </table></div>
    <div class="p-3"><?= $pager->links('default', 'bs5') ?></div>
</div>
<?= $this->endSection() ?>
