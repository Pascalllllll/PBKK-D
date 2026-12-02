<?= $this->extend('layouts/portal') ?>

<?= $this->section('aksi') ?><a class="btn btn-sm btn-outline-secondary" href="<?= url_to('portal.acara') ?>"><i class="bi bi-arrow-left"></i> Daftar acara</a><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $v = static fn (string $k, $d = '') => old($k, $a[$k] ?? $d); ?>
<?php if ($a && $a['status'] === 'draf' && $a['catatan_review']): ?><div class="alert alert-warning"><strong>Catatan dari admin:</strong> <?= esc($a['catatan_review']) ?></div><?php endif ?>
<?= form_open_multipart($a ? url_to('portal.acara.perbarui', $a['id']) : url_to('portal.acara.simpan'), ['novalidate' => true]) ?>
<div class="row g-4">
    <div class="col-xl-8">
        <div class="stat mb-3">
            <div class="mb-3"><label class="form-label" for="nama">Nama acara</label><input class="form-control<?= invalid('nama') ?>" id="nama" name="nama" value="<?= esc($v('nama')) ?>"><?= field_error('nama') ?></div>
            <div class="row g-3 mb-3">
                <div class="col-md-6"><label class="form-label" for="kategori_id">Kategori</label>
                    <select class="form-select<?= invalid('kategori_id') ?>" id="kategori_id" name="kategori_id"><option value="">Pilih kategori</option>
                        <?php foreach ($kategori as $id => $n): ?><option value="<?= $id ?>" <?= (int) $v('kategori_id') === $id ? 'selected' : '' ?>><?= esc($n) ?></option><?php endforeach ?>
                    </select><?= field_error('kategori_id') ?></div>
                <?php if ($penyelenggara): ?>
                    <div class="col-md-6"><label class="form-label" for="penyelenggara_id">Penyelenggara</label>
                        <select class="form-select" id="penyelenggara_id" name="penyelenggara_id">
                            <?php foreach ($penyelenggara as $id => $n): ?><option value="<?= $id ?>" <?= (int) $v('penyelenggara_id') === $id ? 'selected' : '' ?>><?= esc($n) ?></option><?php endforeach ?>
                        </select></div>
                <?php endif ?>
            </div>
            <div class="mb-3"><label class="form-label" for="deskripsi">Deskripsi</label><textarea class="form-control<?= invalid('deskripsi') ?>" id="deskripsi" name="deskripsi" rows="6"><?= esc($v('deskripsi')) ?></textarea><?= field_error('deskripsi') ?></div>
            <div><label class="form-label" for="syarat">Syarat dan ketentuan <span class="small text-secondary">(opsional)</span></label><textarea class="form-control" id="syarat" name="syarat" rows="3"><?= esc($v('syarat')) ?></textarea></div>
        </div>
        <div class="stat">
            <h2 class="h6 fw-bold mb-3">Jadwal dan lokasi</h2>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label" for="tanggal">Tanggal</label><input class="form-control<?= invalid('tanggal') ?>" type="date" id="tanggal" name="tanggal" value="<?= esc($v('tanggal')) ?>"><?= field_error('tanggal') ?></div>
                <div class="col-md-4"><label class="form-label" for="jam_mulai">Jam mulai</label><input class="form-control<?= invalid('jam_mulai') ?>" type="time" id="jam_mulai" name="jam_mulai" value="<?= esc(substr((string) $v('jam_mulai'), 0, 5)) ?>"><?= field_error('jam_mulai') ?></div>
                <div class="col-md-4"><label class="form-label" for="jam_selesai">Jam selesai</label><input class="form-control" type="time" id="jam_selesai" name="jam_selesai" value="<?= esc(substr((string) $v('jam_selesai'), 0, 5)) ?>"></div>
                <div class="col-md-8"><label class="form-label" for="tempat">Tempat</label><input class="form-control<?= invalid('tempat') ?>" id="tempat" name="tempat" value="<?= esc($v('tempat')) ?>" placeholder="Nama gedung / venue"><?= field_error('tempat') ?></div>
                <div class="col-md-4"><label class="form-label" for="kota">Kota</label><input class="form-control<?= invalid('kota') ?>" id="kota" name="kota" value="<?= esc($v('kota')) ?>"><?= field_error('kota') ?></div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="stat mb-3">
            <label class="form-label" for="poster">Poster</label>
            <img id="pratinjau" class="poster-besar mb-2" src="<?= poster_url($a['poster'] ?? null) ?>" alt="Pratinjau poster">
            <input class="form-control<?= invalid('poster') ?>" type="file" id="poster" name="poster" accept="image/jpeg,image/png,image/webp">
            <?= field_error('poster') ?: '<div class="form-text">JPG, PNG, atau WEBP, maks. 2 MB. Rasio 16:9.</div>' ?>
        </div>
        <div class="stat mb-3">
            <label class="form-label" for="status">Status publikasi</label>
            <select class="form-select" id="status" name="status">
                <?php foreach ($statusBoleh as $k => $n): ?><option value="<?= $k ?>" <?= $v('status', 'draf') === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach ?>
            </select>
            <?php if (user('role') !== 'admin' && pengaturan('wajib_review') === '1'): ?><div class="form-text">Acara tampil di situs setelah disetujui admin.</div><?php endif ?>
        </div>
        <button class="btn btn-primary w-100"><?= $a ? 'Simpan perubahan' : 'Simpan dan lanjut ke tiket' ?></button>
    </div>
</div>
<?= form_close() ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.getElementById('poster').addEventListener('change', function () {
        if (this.files[0]) document.getElementById('pratinjau').src = URL.createObjectURL(this.files[0]);
    });
</script>
<?= $this->endSection() ?>
