<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<div class="container"><div class="row justify-content-center"><div class="col-md-8 col-lg-6">
    <a class="small" href="<?= url_to('tiket') ?>"><i class="bi bi-arrow-left"></i> Tiket saya</a>
    <div class="eticket mt-2">
        <div class="kepala">
            <div class="small opacity-75"><i class="bi bi-ticket-perforated-fill"></i> Ticketin · E-Ticket</div>
            <div class="h4 fw-bold mb-0 mt-1"><?= esc($t['acara']) ?></div>
        </div>
        <div class="p-4">
            <div class="row g-3">
                <div class="col-6"><div class="small text-secondary">Peserta</div><div class="fw-bold"><?= esc($t['nama_peserta']) ?></div></div>
                <div class="col-6"><div class="small text-secondary">Kategori</div><div class="fw-bold"><?= esc($t['nama_tiket']) ?></div></div>
                <div class="col-6"><div class="small text-secondary">Tanggal</div><div class="fw-semibold"><?= tanggal($t['tanggal']) ?></div></div>
                <div class="col-6"><div class="small text-secondary">Jam</div><div class="fw-semibold"><?= jam($t['jam_mulai'], $t['jam_selesai']) ?></div></div>
                <div class="col-12"><div class="small text-secondary">Lokasi</div><div class="fw-semibold"><?= esc($t['tempat']) ?>, <?= esc($t['kota']) ?></div></div>
            </div>
        </div>
        <div class="sobek"></div>
        <div class="p-4 text-center">
            <?php if ($t['status'] === 'valid'): ?>
                <img class="qr" src="<?= $qr ?>" alt="QR Code e-ticket">
                <div class="font-monospace fs-5 fw-bold mt-2"><?= esc($t['kode']) ?></div>
                <div class="small text-secondary">Tunjukkan QR Code ini kepada petugas di pintu masuk.</div>
            <?php else: ?>
                <div class="py-4"><i class="bi bi-check2-circle fs-1 text-success"></i><div class="fw-bold mt-2">Sudah digunakan</div><div class="small text-secondary">Check-in <?= tanggal($t['dipakai_at'], true, true) ?></div></div>
                <div class="font-monospace"><?= esc($t['kode']) ?></div>
            <?php endif ?>
        </div>
    </div>
    <div class="d-flex gap-2 mt-3">
        <a class="btn btn-primary flex-grow-1" href="<?= url_to('tiket.pdf', $t['kode']) ?>"><i class="bi bi-download me-1"></i>Unduh PDF</a>
        <a class="btn btn-outline-secondary" href="<?= url_to('pesanan.detail', $t['kode_pesanan']) ?>">Lihat pesanan</a>
    </div>
</div></div></div>
<?= $this->endSection() ?>
