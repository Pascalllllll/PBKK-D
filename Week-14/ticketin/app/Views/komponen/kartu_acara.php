<?php /** @var array $a acara dari AcaraModel::lengkap() */ ?>
<a class="kartu-acara" href="<?= url_to('acara.detail', $a['slug']) ?>">
    <img src="<?= poster_url($a['poster']) ?>" alt="Poster <?= esc($a['nama']) ?>" loading="lazy">
    <div class="p-3 d-flex flex-column flex-grow-1">
        <div class="tanggal-kecil mb-1"><?= tanggal($a['tanggal']) ?> · <?= jam($a['jam_mulai']) ?></div>
        <div class="fw-bold mb-1"><?= esc($a['nama']) ?></div>
        <div class="small text-secondary mb-2"><i class="bi bi-geo-alt"></i> <?= esc($a['tempat']) ?>, <?= esc($a['kota']) ?></div>
        <div class="mt-auto d-flex justify-content-between align-items-end">
            <div>
                <div class="small text-secondary">Mulai dari</div>
                <div class="harga<?= (int) $a['harga_min'] === 0 ? ' gratis' : '' ?>"><?= $a['harga_min'] === null ? '-' : rupiah($a['harga_min'], true) ?></div>
            </div>
            <span class="small <?= (int) $a['sisa'] <= 0 ? 'text-danger fw-semibold' : ((int) $a['sisa'] <= 20 ? 'text-warning-emphasis fw-semibold' : 'text-secondary') ?>">
                <?= (int) $a['sisa'] <= 0 ? 'Habis' : ((int) $a['sisa'] <= 20 ? 'Sisa ' . $a['sisa'] : '<i class="bi bi-tag"></i> ' . esc($a['kategori'])) ?>
            </span>
        </div>
    </div>
</a>
