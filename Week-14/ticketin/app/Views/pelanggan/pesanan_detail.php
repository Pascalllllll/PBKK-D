<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<?php $metode = \App\Models\PembayaranModel::METODE[$bayar['metode']] ?? $bayar['metode']; ?>
<div class="container">
    <a class="small" href="<?= url_to('pesanan') ?>"><i class="bi bi-arrow-left"></i> Pesanan saya</a>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1 mb-3">
        <div><h1 class="h4 fw-bold mb-0">Pesanan <span class="font-monospace"><?= esc($p['kode']) ?></span></h1><div class="small text-secondary">Dibuat <?= tanggal($p['created_at'], true, true) ?></div></div>
        <div class="fs-5"><?= badge($p['status']) ?></div>
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
            <?php if ($p['status'] === 'menunggu'): ?>
                <div class="kotak p-4 mb-4 text-center">
                    <div class="small text-secondary">Selesaikan pembayaran dalam</div>
                    <div class="hitung-mundur" id="hitung" data-sampai="<?= strtotime($p['kedaluwarsa_at']) * 1000 ?>">--:--</div>
                    <div class="small text-secondary mb-3">sebelum <?= tanggal($p['kedaluwarsa_at'], false, true) ?> WIB. Lewat dari itu pesanan batal otomatis dan kuota dilepas.</div>
                    <div class="border rounded-3 p-3 mb-3 text-start">
                        <div class="small text-secondary"><?= esc($metode) ?></div>
                        <?php if ($bayar['metode'] === 'qris'): ?>
                            <div class="text-center my-2"><img class="qr" src="<?= \App\Services\ETiketService::qr('QRIS|' . $bayar['referensi'] . '|' . $bayar['jumlah']) ?>" alt="QRIS"></div>
                            <div class="small text-secondary text-center">Pindai dengan aplikasi bank atau e-wallet yang mendukung QRIS.</div>
                        <?php else: ?>
                            <div class="nomor-va font-monospace"><?= esc(chunk_split($bayar['nomor_va'], 4, ' ')) ?></div>
                            <div class="small text-secondary">Transfer dari ATM, m-banking, atau internet banking ke nomor Virtual Account di atas.</div>
                        <?php endif ?>
                        <div class="d-flex justify-content-between mt-3"><span>Jumlah tagihan</span><strong class="harga fs-5"><?= rupiah($bayar['jumlah']) ?></strong></div>
                    </div>
                    <div class="alert alert-info small text-start"><i class="bi bi-info-circle"></i> <strong>Sandbox:</strong> tombol di bawah mengirim notifikasi pembayaran bertanda tangan ke sistem, lewat jalur yang sama dengan webhook payment gateway.</div>
                    <?= form_open(url_to('pesanan.bayar', $p['kode'])) ?><button class="btn btn-primary btn-lg w-100"><i class="bi bi-credit-card me-1"></i>Bayar <?= rupiah($bayar['jumlah']) ?></button><?= form_close() ?>
                    <?= form_open(url_to('pesanan.batal', $p['kode']), ['class' => 'mt-2', 'data-confirm' => 'Batalkan pesanan ini?']) ?><button class="btn btn-link text-danger btn-sm">Batalkan pesanan</button><?= form_close() ?>
                </div>
            <?php elseif ($p['status'] === 'lunas'): ?>
                <div class="kotak p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 fw-bold mb-0">E-ticket (<?= count($tiket) ?>)</h2>
                        <a class="btn btn-sm btn-outline-primary" href="<?= url_to('pesanan.bukti', $p['kode']) ?>" target="_blank"><i class="bi bi-file-earmark-pdf"></i> Bukti transaksi</a>
                    </div>
                    <?php foreach ($tiket as $t): ?>
                        <a class="baris-tiket d-flex justify-content-between align-items-center mb-2 text-decoration-none text-body" href="<?= url_to('tiket.detail', $t['kode']) ?>">
                            <span><span class="fw-semibold"><?= esc($t['nama_peserta']) ?></span><span class="d-block small text-secondary"><?= esc($t['nama_tiket']) ?> · <span class="font-monospace"><?= esc($t['kode']) ?></span></span></span>
                            <span><?= badge($t['status']) ?> <i class="bi bi-chevron-right ms-1"></i></span>
                        </a>
                    <?php endforeach ?>
                </div>
            <?php else: ?>
                <div class="alert alert-secondary"><?= $p['status'] === 'kedaluwarsa' ? 'Pesanan kedaluwarsa karena tidak dibayar sampai batas waktu. Kuota tiket sudah dilepas.' : 'Pesanan ini dibatalkan.' ?> <a href="<?= url_to('acara.detail', $p['acara_slug']) ?>">Pesan lagi</a></div>
            <?php endif ?>
            <div class="kotak p-4">
                <h2 class="h6 fw-bold">Pemesan</h2>
                <div><?= esc($p['nama_pemesan']) ?> · <?= esc($p['email_pemesan']) ?> · <?= esc($p['telepon_pemesan']) ?></div>
                <?php if ($p['status'] !== 'lunas'): ?>
                    <h2 class="h6 fw-bold mt-3">Peserta</h2>
                    <ol class="mb-0"><?php foreach (json_decode($p['peserta'], true) ?: [] as $nama): ?><li><?= esc($nama) ?></li><?php endforeach ?></ol>
                <?php endif ?>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="kotak p-4">
                <div class="d-flex gap-3 mb-3">
                    <img class="thumb" style="width:96px" src="<?= poster_url($p['poster']) ?>" alt="">
                    <div><a class="fw-bold text-body" href="<?= url_to('acara.detail', $p['acara_slug']) ?>"><?= esc($p['acara']) ?></a><div class="small text-secondary"><?= tanggal($p['tanggal']) ?></div></div>
                </div>
                <?php foreach ($item as $it): ?>
                    <div class="d-flex justify-content-between small mb-1"><span><?= esc($it['nama_tiket']) ?> × <?= $it['qty'] ?></span><span><?= rupiah($it['subtotal']) ?></span></div>
                <?php endforeach ?>
                <hr>
                <div class="d-flex justify-content-between small mb-1"><span class="text-secondary">Subtotal</span><span><?= rupiah($p['subtotal']) ?></span></div>
                <div class="d-flex justify-content-between small mb-1"><span class="text-secondary">Biaya layanan</span><span><?= rupiah($p['biaya_layanan']) ?></span></div>
                <div class="d-flex justify-content-between fw-bold mt-2"><span>Total</span><span class="harga"><?= rupiah($p['total'], true) ?></span></div>
                <hr>
                <div class="small text-secondary">Metode: <?= esc($metode) ?><br>Referensi: <span class="font-monospace"><?= esc($bayar['referensi']) ?></span><?= $p['lunas_at'] ? '<br>Lunas: ' . tanggal($p['lunas_at'], true, true) : '' ?></div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        var el = document.getElementById('hitung');
        if (!el) return;
        var tick = function () {
            var s = Math.max(0, Math.floor((parseInt(el.dataset.sampai, 10) - Date.now()) / 1000));
            el.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
            if (s === 0) { setTimeout(function () { location.reload(); }, 1500); return; }
            setTimeout(tick, 1000);
        };
        tick();
    })();
</script>
<?= $this->endSection() ?>
