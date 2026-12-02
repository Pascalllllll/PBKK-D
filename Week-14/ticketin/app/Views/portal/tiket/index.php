<?= $this->extend('layouts/portal') ?>

<?= $this->section('subjudul') ?><div class="small text-secondary"><?= esc($a['nama']) ?> · <?= tanggal($a['tanggal']) ?> · <?= badge($a['status']) ?></div><?= $this->endSection() ?>
<?= $this->section('aksi') ?><a class="btn btn-sm btn-outline-secondary" href="<?= url_to('portal.acara') ?>"><i class="bi bi-arrow-left"></i> Daftar acara</a><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$sum = static fn ($k) => array_sum(array_column($rows, $k));
$v = static fn ($k, $d = '') => old($k, $t[$k] ?? $d);
$dt = static fn ($x) => $x ? date('Y-m-d\TH:i', strtotime($x)) : '';
?>
<div class="row g-3 mb-4">
    <?php foreach ([['Kuota', $sum('kuota')], ['Terjual', $sum('terjual')], ['Direservasi', $sum('dipesan')], ['Tersedia', max(0, $sum('sisa'))]] as [$l, $n]): ?>
        <div class="col-6 col-md-3"><div class="stat"><div class="small text-secondary"><?= $l ?></div><div class="angka"><?= $n ?></div></div></div>
    <?php endforeach ?>
</div>
<div class="row g-4">
    <div class="col-xl-7">
        <div class="stat p-0">
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th>Kategori</th><th class="text-end">Harga</th><th class="text-center">Terjual / Kuota</th><th>Penjualan</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr class="<?= $t && $t['id'] === $r['id'] ? 'table-primary' : '' ?>">
                        <td><div class="fw-semibold"><?= esc($r['nama']) ?></div><div class="small text-secondary">Maks. <?= $r['maks_per_pesanan'] ?>/pesanan<?= $r['akhir_jual'] ? ' · s.d. ' . tanggal($r['akhir_jual'], false, true) : '' ?></div></td>
                        <td class="text-end"><?= rupiah($r['harga'], true) ?></td>
                        <td class="text-center"><?= $r['terjual'] ?> / <?= $r['kuota'] ?><div class="small text-secondary"><?= $r['dipesan'] ?> direservasi</div></td>
                        <td><?= badge($r['status_jual']) ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary" href="<?= url_to('portal.tiket.ubah', $r['id']) ?>"><i class="bi bi-pencil"></i></a>
                            <?= form_open(url_to('portal.tiket.status', $r['id']), ['class' => 'd-inline']) ?>
                                <button class="btn btn-sm <?= $r['aktif'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"><?= $r['aktif'] ? 'Hentikan' : 'Buka lagi' ?></button>
                            <?= form_close() ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if ($rows === []): ?><tr><td colspan="5" class="text-center text-secondary py-5"><i class="bi bi-ticket-perforated fs-2 d-block mb-2"></i>Belum ada kategori tiket. Tambahkan minimal satu agar acara bisa dijual.</td></tr><?php endif ?>
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="stat">
            <h2 class="h6 fw-bold mb-3"><?= $t ? 'Ubah ' . esc($t['nama']) : 'Tambah kategori tiket' ?></h2>
            <?= form_open($t ? url_to('portal.tiket.perbarui', $t['id']) : url_to('portal.tiket.simpan', $a['id']), ['novalidate' => true]) ?>
                <div class="mb-3"><label class="form-label" for="nama">Nama</label><input class="form-control<?= invalid('nama') ?>" id="nama" name="nama" value="<?= esc($v('nama')) ?>" placeholder="Reguler, VIP, Early Bird"><?= field_error('nama') ?></div>
                <div class="mb-3"><label class="form-label" for="deskripsi">Keterangan <span class="small text-secondary">(opsional)</span></label><input class="form-control" id="deskripsi" name="deskripsi" value="<?= esc($v('deskripsi')) ?>"></div>
                <div class="row g-3 mb-3">
                    <div class="col-6"><label class="form-label" for="harga">Harga (Rp)</label><input class="form-control<?= invalid('harga') ?>" type="number" min="0" id="harga" name="harga" value="<?= esc($v('harga', '0')) ?>"><?= field_error('harga') ?: '<div class="form-text">0 untuk acara gratis.</div>' ?></div>
                    <div class="col-6"><label class="form-label" for="kuota">Kuota</label><input class="form-control<?= invalid('kuota') ?>" type="number" min="1" id="kuota" name="kuota" value="<?= esc($v('kuota', '100')) ?>"><?= field_error('kuota') ?></div>
                    <div class="col-6"><label class="form-label" for="maks_per_pesanan">Maks. per pesanan</label><input class="form-control<?= invalid('maks_per_pesanan') ?>" type="number" min="1" max="10" id="maks_per_pesanan" name="maks_per_pesanan" value="<?= esc($v('maks_per_pesanan', '5')) ?>"><?= field_error('maks_per_pesanan') ?></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6"><label class="form-label" for="mulai_jual">Mulai dijual</label><input class="form-control" type="datetime-local" id="mulai_jual" name="mulai_jual" value="<?= esc(old('mulai_jual') ?? $dt($t['mulai_jual'] ?? null)) ?>"></div>
                    <div class="col-6"><label class="form-label" for="akhir_jual">Akhir penjualan</label><input class="form-control" type="datetime-local" id="akhir_jual" name="akhir_jual" value="<?= esc(old('akhir_jual') ?? $dt($t['akhir_jual'] ?? null)) ?>"></div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary"><?= $t ? 'Simpan' : 'Tambah' ?></button>
                    <?php if ($t): ?><a class="btn btn-outline-secondary" href="<?= url_to('portal.tiket', $a['id']) ?>">Batal</a><?php endif ?>
                </div>
            <?= form_close() ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
