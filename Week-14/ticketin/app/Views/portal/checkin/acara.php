<?= $this->extend('layouts/portal') ?>

<?= $this->section('subjudul') ?><div class="small text-secondary"><?= tanggal($a['tanggal']) ?> · <?= jam($a['jam_mulai'], $a['jam_selesai']) ?> · <?= esc($a['tempat']) ?></div><?= $this->endSection() ?>
<?= $this->section('aksi') ?><a class="btn btn-sm btn-outline-secondary" href="<?= url_to('portal.checkin') ?>"><i class="bi bi-arrow-left"></i> Acara</a><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-3 mb-3" id="rekap">
    <?php foreach ([['total', 'Tiket terbit', 'bi-ticket-perforated', '#e0e7ff', '#4338ca'], ['masuk', 'Sudah masuk', 'bi-door-open', '#dcfce7', '#15803d'], ['belum', 'Belum masuk', 'bi-hourglass', '#fef3c7', '#b45309'], ['ditolak', 'Pemindaian ditolak', 'bi-x-octagon', '#fee2e2', '#b91c1c']] as [$k, $l, $i, $bg, $fg]): ?>
        <div class="col-6 col-xl-3"><div class="stat d-flex gap-3"><div class="ikon" style="background:<?= $bg ?>;color:<?= $fg ?>"><i class="bi <?= $i ?>"></i></div><div><div class="small text-secondary"><?= $l ?></div><div class="angka" data-rekap="<?= $k ?>"><?= $rekap[$k] ?></div></div></div></div>
    <?php endforeach ?>
</div>
<div class="row g-3">
    <div class="col-xl-6">
        <div class="stat">
            <video id="kamera" class="kamera mb-2" playsinline muted></video>
            <div class="d-flex gap-2 mb-3">
                <button class="btn btn-outline-primary" type="button" id="tombolKamera"><i class="bi bi-camera-video"></i> Nyalakan kamera</button>
                <span class="small text-secondary align-self-center" id="infoKamera">Pindai QR Code e-ticket dengan kamera, atau ketik / tempel kodenya.</span>
            </div>
            <form id="formPindai" class="d-flex gap-2" autocomplete="off">
                <input class="form-control form-control-lg font-monospace" id="kode" placeholder="ETK-XXXX-XXXX atau isi QR" aria-label="Kode tiket" autofocus>
                <button class="btn btn-primary btn-lg">Cek</button>
            </form>
            <div id="hasil" class="hasil-pindai mt-3 d-none"></div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="stat p-0">
            <div class="p-3 fw-bold">Riwayat pemindaian</div>
            <div class="table-responsive"><table class="table align-middle mb-0 small">
                <thead><tr><th>Waktu</th><th>Kode</th><th>Peserta</th><th>Hasil</th></tr></thead>
                <tbody id="riwayat">
                <?php foreach ($riwayat as $r): [$l, $w] = \App\Models\CheckInModel::HASIL[$r['hasil']]; ?>
                    <tr><td class="text-nowrap"><?= date('H.i.s', strtotime($r['created_at'])) ?></td><td class="font-monospace"><?= esc($r['kode'] ?? mb_strimwidth($r['kode_dipindai'], 0, 16, '…')) ?></td><td><?= esc($r['nama_peserta'] ?? '-') ?></td><td><span class="badge text-bg-<?= $w ?>"><?= $l ?></span></td></tr>
                <?php endforeach ?>
                </tbody>
            </table></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
<script>
(function () {
    var url = <?= json_encode(url_to('portal.checkin.pindai', $a['id'])) ?>;
    var csrfNama = <?= json_encode(csrf_token()) ?>, csrf = document.querySelector('meta[name=csrf]').content;
    var hasil = document.getElementById('hasil'), input = document.getElementById('kode'), terakhir = '', jeda = 0;

    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

    function kirim(kode) {
        kode = kode.trim();
        if (!kode) return;
        var data = new FormData(); data.append('kode', kode); data.append(csrfNama, csrf);
        fetch(url, { method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                csrf = j.csrf; // token CSRF diganti setiap request
                var ikon = j.hasil === 'berhasil' ? 'bi-check-circle-fill' : (j.hasil === 'sudah_dipakai' ? 'bi-exclamation-triangle-fill' : 'bi-x-circle-fill');
                hasil.className = 'hasil-pindai mt-3 text-bg-' + j.warna;
                hasil.innerHTML = '<div class="d-flex gap-3 align-items-center"><i class="bi ' + ikon + ' fs-1"></i><div><div class="fs-5 fw-bold">' + esc(j.label) + '</div>'
                    + (j.peserta ? '<div>' + esc(j.peserta) + ' · ' + esc(j.tiket) + ' · <span class="font-monospace">' + esc(j.kode) + '</span></div>' : '<div>Kode tidak dikenali untuk acara ini.</div>')
                    + (j.hasil === 'sudah_dipakai' ? '<div class="small">Sudah check-in ' + esc(j.dipakai) + '</div>' : '') + '</div></div>';
                Object.keys(j.rekap).forEach(function (k) { var el = document.querySelector('[data-rekap=' + k + ']'); if (el) el.textContent = j.rekap[k]; });
                var tr = document.createElement('tr');
                tr.innerHTML = '<td>' + new Date().toLocaleTimeString('id-ID') + '</td><td class="font-monospace">' + esc(j.kode || kode.slice(0, 16)) + '</td><td>' + esc(j.peserta || '-') + '</td><td><span class="badge text-bg-' + j.warna + '">' + esc(j.label) + '</span></td>';
                document.getElementById('riwayat').prepend(tr);
                input.value = ''; input.focus();
            });
    }

    document.getElementById('formPindai').addEventListener('submit', function (e) { e.preventDefault(); kirim(input.value); });

    // Kamera + jsQR: kode yang sama tidak dikirim ulang selama 3 detik
    var video = document.getElementById('kamera'), kanvas = document.createElement('canvas'), ctx = kanvas.getContext('2d', { willReadFrequently: true });
    document.getElementById('tombolKamera').addEventListener('click', function () {
        if (!navigator.mediaDevices) { document.getElementById('infoKamera').textContent = 'Kamera hanya bisa dipakai lewat HTTPS atau localhost.'; return; }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (s) {
            video.srcObject = s; video.play(); requestAnimationFrame(pindai);
            document.getElementById('infoKamera').textContent = 'Arahkan kamera ke QR Code.';
        }).catch(function () { document.getElementById('infoKamera').textContent = 'Kamera tidak bisa dibuka. Ketik kode tiket secara manual.'; });
    });
    function pindai() {
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            kanvas.width = video.videoWidth; kanvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0);
            var qr = jsQR(ctx.getImageData(0, 0, kanvas.width, kanvas.height).data, kanvas.width, kanvas.height);
            if (qr && (qr.data !== terakhir || Date.now() > jeda)) { terakhir = qr.data; jeda = Date.now() + 3000; kirim(qr.data); }
        }
        requestAnimationFrame(pindai);
    }
})();
</script>
<?= $this->endSection() ?>
