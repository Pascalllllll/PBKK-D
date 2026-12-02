<?= $this->extend('layouts/portal') ?>

<?= $this->section('content') ?>
<div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
    <?php foreach ($rows as $a): ?>
        <div class="col"><div class="stat h-100 d-flex flex-column">
            <img class="poster-besar mb-2" src="<?= poster_url($a['poster']) ?>" alt="">
            <div class="fw-bold"><?= esc($a['nama']) ?></div>
            <div class="small text-secondary mb-3"><?= tanggal($a['tanggal']) ?> · <?= jam($a['jam_mulai']) ?><br><?= esc($a['tempat']) ?>, <?= esc($a['kota']) ?></div>
            <a class="btn btn-primary mt-auto" href="<?= url_to('portal.checkin.acara', $a['id']) ?>"><i class="bi bi-qr-code-scan"></i> Buka pemindai</a>
        </div></div>
    <?php endforeach ?>
</div>
<?php if ($rows === []): ?><div class="stat text-center text-secondary py-5">Belum ada acara yang ditugaskan kepada Anda.</div><?php endif ?>
<?= $this->endSection() ?>
