<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<div class="container">
    <h1 class="h4 fw-bold mb-3">Tiket Saya</h1>
    <?php foreach (['Akan datang' => $mendatang, 'Sudah lewat' => $lewat] as $judul => $daftar): ?>
        <?php if ($daftar === [] && $judul === 'Sudah lewat') continue; ?>
        <h2 class="h6 fw-bold text-secondary text-uppercase small mt-4 mb-2"><?= $judul ?></h2>
        <?php if ($daftar === []): ?><div class="kotak p-4 text-secondary">Belum ada tiket. <a href="<?= url_to('acara') ?>">Cari acara</a></div><?php endif ?>
        <div class="row row-cols-1 row-cols-md-2 g-3">
            <?php foreach ($daftar as $t): ?>
                <div class="col">
                    <a class="kotak p-3 d-flex gap-3 text-decoration-none text-body h-100" href="<?= url_to('tiket.detail', $t['kode']) ?>">
                        <img class="thumb" style="width:110px" src="<?= poster_url($t['poster']) ?>" alt="">
                        <div class="flex-grow-1">
                            <div class="fw-bold"><?= esc($t['acara']) ?></div>
                            <div class="small text-secondary"><?= tanggal($t['tanggal']) ?> · <?= jam($t['jam_mulai']) ?></div>
                            <div class="small mt-1"><?= esc($t['nama_peserta']) ?> · <?= esc($t['nama_tiket']) ?></div>
                            <div class="d-flex justify-content-between align-items-center mt-1"><span class="font-monospace small"><?= esc($t['kode']) ?></span><?= badge($t['status']) ?></div>
                        </div>
                    </a>
                </div>
            <?php endforeach ?>
        </div>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
