<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<?php $a = $acara; $pelanggan = ! user() || punya_role('pelanggan'); ?>
<div class="container">
    <nav class="small mb-3"><a href="<?= url_to('acara') ?>">Jelajahi Acara</a> / <?= esc($a['kategori']) ?></nav>
    <div class="row g-4">
        <div class="col-lg-7">
            <img class="poster-besar mb-4" src="<?= poster_url($a['poster']) ?>" alt="Poster <?= esc($a['nama']) ?>">
            <span class="badge text-bg-light border mb-2"><i class="bi bi-<?= esc($a['ikon']) ?> me-1"></i><?= esc($a['kategori']) ?></span>
            <h1 class="h2 fw-bold"><?= esc($a['nama']) ?></h1>
            <div class="small text-secondary mb-4">Diselenggarakan oleh <strong><?= esc($a['penyelenggara']) ?></strong></div>
            <div class="row g-3 mb-4">
                <div class="col-sm-6"><div class="kotak p-3 h-100"><i class="bi bi-calendar3 text-primary"></i> <strong><?= tanggal($a['tanggal']) ?></strong><div class="small text-secondary"><?= jam($a['jam_mulai'], $a['jam_selesai']) ?></div></div></div>
                <div class="col-sm-6"><div class="kotak p-3 h-100"><i class="bi bi-geo-alt text-primary"></i> <strong><?= esc($a['tempat']) ?></strong><div class="small text-secondary"><?= esc($a['kota']) ?></div></div></div>
            </div>
            <h2 class="h5 fw-bold">Tentang acara</h2>
            <div class="mb-4"><?= nl2br(esc($a['deskripsi'])) ?></div>
            <?php if ($a['syarat']): ?>
                <h2 class="h5 fw-bold">Syarat dan ketentuan</h2>
                <div class="small text-secondary"><?= nl2br(esc($a['syarat'])) ?></div>
            <?php endif ?>
        </div>
        <div class="col-lg-5">
            <form class="kotak p-4 panel-tiket" method="get" action="<?= url_to('pesan', $a['slug']) ?>" id="formTiket">
                <h2 class="h5 fw-bold mb-3">Pilih tiket</h2>
                <?php foreach ($tiket as $t): $buka = $t['status_jual'] === 'buka'; $maks = min((int) $t['maks_per_pesanan'], max(0, (int) $t['sisa'])); ?>
                    <div class="baris-tiket mb-2<?= $buka ? '' : ' mati' ?>">
                        <div class="d-flex justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold"><?= esc($t['nama']) ?></div>
                                <?php if ($t['deskripsi']): ?><div class="small text-secondary"><?= esc($t['deskripsi']) ?></div><?php endif ?>
                                <div class="harga<?= (int) $t['harga'] === 0 ? ' gratis' : '' ?>"><?= rupiah($t['harga'], true) ?></div>
                            </div>
                            <div class="text-end">
                                <?php if ($buka): ?>
                                    <input class="form-control qty" type="number" name="jumlah[<?= $t['id'] ?>]" min="0" max="<?= $maks ?>" value="0" data-harga="<?= $t['harga'] ?>" aria-label="Jumlah <?= esc($t['nama']) ?>">
                                    <div class="small text-secondary mt-1">Sisa <?= $t['sisa'] ?> · maks. <?= $t['maks_per_pesanan'] ?></div>
                                <?php else: ?>
                                    <?= badge($t['status_jual']) ?>
                                    <?php if ($t['status_jual'] === 'belum'): ?><div class="small text-secondary mt-1">Mulai <?= tanggal($t['mulai_jual'], false, true) ?></div><?php endif ?>
                                <?php endif ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
                <?php if ($tiket === []): ?><p class="text-secondary">Tiket belum tersedia.</p><?php endif ?>
                <div class="d-flex justify-content-between align-items-center border-top pt-3 mt-3">
                    <span class="text-secondary"><span id="jmlTiket">0</span> tiket</span>
                    <span class="fs-5 fw-bold harga" id="total">Rp0</span>
                </div>
                <?php if ($pelanggan): ?>
                    <button class="btn btn-primary btn-lg w-100 mt-3" id="tombolPesan" disabled>Pesan Sekarang</button>
                    <?php if (! user()): ?><div class="small text-secondary text-center mt-2">Anda akan diminta masuk lebih dulu.</div><?php endif ?>
                <?php else: ?>
                    <div class="alert alert-secondary small mt-3 mb-0">Anda masuk sebagai <?= \App\Models\UserModel::ROLE[user('role')] ?>. Pemesanan tiket hanya untuk akun pelanggan.</div>
                <?php endif ?>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        var f = document.getElementById('formTiket'), qty = f.querySelectorAll('.qty'), tombol = document.getElementById('tombolPesan');
        var rp = function (n) { return n === 0 ? 'Rp0' : 'Rp' + n.toLocaleString('id-ID'); };
        var hitung = function () {
            var n = 0, total = 0;
            qty.forEach(function (q) {
                var v = Math.max(0, Math.min(parseInt(q.value || 0, 10), parseInt(q.max, 10)));
                if (String(v) !== q.value) q.value = v;
                n += v; total += v * parseInt(q.dataset.harga, 10);
            });
            document.getElementById('jmlTiket').textContent = n;
            document.getElementById('total').textContent = rp(total);
            if (tombol) tombol.disabled = n === 0;
        };
        qty.forEach(function (q) { q.addEventListener('input', hitung); });
        // Baris dengan jumlah 0 tidak ikut dikirim, URL checkout jadi rapi
        f.addEventListener('submit', function () { qty.forEach(function (q) { if (q.value === '0') q.disabled = true; }); });
        hitung();
    })();
</script>
<?= $this->endSection() ?>
