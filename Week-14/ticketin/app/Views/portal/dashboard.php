<?= $this->extend('layouts/portal') ?>
<?php $r = user('role'); ?>
<?= $this->section('subjudul') ?><div class="small text-secondary"><?= $r === 'penyelenggara' ? 'Statistik acara milik Anda' : ($r === 'petugas' ? 'Acara yang ditugaskan kepada Anda' : 'Seluruh acara') ?> · <?= tanggal(date('Y-m-d')) ?></div><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if ($r === 'petugas'): ?>
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="stat d-flex gap-3"><div class="ikon" style="background:#dcfce7;color:#15803d"><i class="bi bi-door-open"></i></div><div><div class="small text-secondary">Check-in hari ini</div><div class="angka"><?= $checkin['masuk'] ?></div></div></div></div>
        <div class="col-md-4"><div class="stat d-flex gap-3"><div class="ikon" style="background:#fee2e2;color:#b91c1c"><i class="bi bi-x-octagon"></i></div><div><div class="small text-secondary">Ditolak hari ini</div><div class="angka"><?= $checkin['ditolak'] ?></div></div></div></div>
    </div>
    <div class="stat p-0">
        <div class="p-3 fw-bold">Acara yang ditugaskan</div>
        <div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>Acara</th><th>Jadwal</th><th>Lokasi</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tugas as $a): ?>
                <tr><td class="fw-semibold"><?= esc($a['nama']) ?></td><td><?= tanggal($a['tanggal']) ?>, <?= jam($a['jam_mulai']) ?></td><td><?= esc($a['tempat']) ?>, <?= esc($a['kota']) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-primary" href="<?= url_to('portal.checkin.acara', $a['id']) ?>"><i class="bi bi-qr-code-scan"></i> Mulai check-in</a></td></tr>
            <?php endforeach ?>
            <?php if ($tugas === []): ?><tr><td colspan="4" class="text-center text-secondary py-4">Belum ada penugasan. Hubungi admin.</td></tr><?php endif ?>
            </tbody>
        </table></div>
    </div>
<?php else: ?>
    <?php if ($r === 'admin' && $ringkas['review']): ?>
        <div class="alert alert-warning d-flex justify-content-between align-items-center"><span><i class="bi bi-hourglass-split"></i> <?= $ringkas['review'] ?> acara menunggu review.</span><a class="btn btn-sm btn-warning" href="<?= url_to('portal.acara') ?>?status=review">Periksa</a></div>
    <?php endif ?>
    <div class="row g-3 mb-4">
        <?php foreach ([
            ['Pendapatan 30 hari', rupiah($ringkas['pendapatan']), 'bi-cash-stack', '#e0e7ff', '#4338ca'],
            ['Tiket terjual', number_format((int) $ringkas['terjual'], 0, ',', '.'), 'bi-ticket-perforated', '#fef3c7', '#b45309'],
            ['Transaksi lunas (30 hari)', $ringkas['transaksi'], 'bi-receipt', '#dcfce7', '#15803d'],
            ['Acara aktif', $ringkas['aktif'], 'bi-calendar-event', '#fce7f3', '#be185d'],
        ] as [$label, $angka, $ikon, $bg, $fg]): ?>
            <div class="col-sm-6 col-xl-3"><div class="stat h-100 d-flex gap-3"><div class="ikon" style="background:<?= $bg ?>;color:<?= $fg ?>"><i class="bi <?= $ikon ?>"></i></div><div><div class="small text-secondary"><?= $label ?></div><div class="angka"><?= $angka ?></div></div></div></div>
        <?php endforeach ?>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-xl-8"><div class="stat h-100"><h2 class="h6 fw-bold">Pendapatan harian (14 hari)</h2><canvas id="grafikHarian" height="110"></canvas></div></div>
        <div class="col-xl-4"><div class="stat h-100"><h2 class="h6 fw-bold">Tiket terjual per kategori</h2>
            <?php if ($perKategori): ?><canvas id="grafikKategori" height="200"></canvas><?php else: ?><p class="small text-secondary">Belum ada penjualan.</p><?php endif ?>
        </div></div>
    </div>
    <div class="row g-3">
        <div class="col-xl-7"><div class="stat p-0 h-100">
            <div class="p-3 d-flex justify-content-between"><span class="fw-bold">Pesanan terbaru</span><a class="small" href="<?= url_to('portal.pesanan') ?>">Semua</a></div>
            <div class="table-responsive"><table class="table align-middle mb-0 small">
                <thead><tr><th>Kode</th><th>Pemesan</th><th>Acara</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($terbaru as $p): ?>
                    <tr><td><a class="font-monospace" href="<?= url_to('portal.pesanan.detail', $p['id']) ?>"><?= esc($p['kode']) ?></a></td><td><?= esc($p['nama_pemesan']) ?></td><td><?= esc($p['acara']) ?></td><td class="text-end"><?= rupiah($p['total'], true) ?></td><td><?= badge($p['status']) ?></td></tr>
                <?php endforeach ?>
                </tbody>
            </table></div>
        </div></div>
        <div class="col-xl-5"><div class="stat h-100">
            <div class="d-flex justify-content-between mb-2"><span class="fw-bold">Acara terlaris</span><span class="small text-secondary">Check-in hari ini: <?= $checkin['masuk'] ?> masuk, <?= $checkin['ditolak'] ?> ditolak</span></div>
            <?php foreach ($terlaris as $i => $a): ?>
                <div class="d-flex align-items-center gap-2 py-2 border-top">
                    <span class="badge text-bg-light border"><?= $i + 1 ?></span>
                    <div class="flex-grow-1 small"><div class="fw-semibold"><?= esc($a['nama']) ?></div><div class="text-secondary"><?= tanggal($a['tanggal']) ?></div></div>
                    <div class="small text-end"><strong><?= (int) $a['terjual'] ?></strong> tiket<br><?= badge($a['status']) ?></div>
                </div>
            <?php endforeach ?>
        </div></div>
    </div>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($r !== 'petugas'): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    Chart.defaults.font.family = 'Manrope';
    new Chart(document.getElementById('grafikHarian'), {
        type: 'bar',
        data: { labels: <?= json_encode(array_map(static fn ($t) => date('j/n', strtotime($t)), array_keys($harian))) ?>, datasets: [{ data: <?= json_encode(array_values($harian)) ?>, backgroundColor: '#4338ca', borderRadius: 6 }] },
        options: { plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return 'Rp' + c.raw.toLocaleString('id-ID'); } } } },
                   scales: { y: { ticks: { callback: function (v) { return v >= 1e6 ? 'Rp' + v / 1e6 + 'jt' : 'Rp' + v / 1e3 + 'rb'; } } }, x: { grid: { display: false } } } }
    });
    <?php if ($perKategori): ?>
    new Chart(document.getElementById('grafikKategori'), {
        type: 'doughnut',
        data: { labels: <?= json_encode(array_column($perKategori, 'nama')) ?>, datasets: [{ data: <?= json_encode(array_map('intval', array_column($perKategori, 'n'))) ?>, backgroundColor: ['#4338ca', '#f59e0b', '#0f766e', '#be185d', '#0284c7', '#6b7280'] }] },
        options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
    });
    <?php endif ?>
</script>
<?php endif ?>
<?= $this->endSection() ?>
