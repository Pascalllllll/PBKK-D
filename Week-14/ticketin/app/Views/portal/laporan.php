<?= $this->extend('layouts/portal') ?>

<?= $this->section('content') ?>
<?php $q = static fn (array $tambah = []) => http_build_query(['jenis' => $jenis] + $lap['filter'] + $tambah); ?>
<div class="stat mb-3">
    <form class="row g-2 align-items-end" method="get">
        <div class="col-md-3"><label class="form-label small" for="jenis">Jenis laporan</label><select class="form-select" id="jenis" name="jenis"><?php foreach (\App\Services\LaporanService::JENIS as $k => $n): ?><option value="<?= $k ?>" <?= $jenis === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach ?></select></div>
        <div class="col-md-2"><label class="form-label small" for="dari">Dari</label><input class="form-control" type="date" id="dari" name="dari" value="<?= $lap['filter']['dari'] ?>"></div>
        <div class="col-md-2"><label class="form-label small" for="sampai">Sampai</label><input class="form-control" type="date" id="sampai" name="sampai" value="<?= $lap['filter']['sampai'] ?>"></div>
        <div class="col-md-3"><label class="form-label small" for="acara">Acara</label><select class="form-select" id="acara" name="acara"><option value="">Semua acara</option><?php foreach ($acara as $id => $n): ?><option value="<?= $id ?>" <?= $lap['filter']['acara'] === $id ? 'selected' : '' ?>><?= esc($n) ?></option><?php endforeach ?></select></div>
        <div class="col-md-2 d-grid"><button class="btn btn-primary">Tampilkan</button></div>
    </form>
</div>
<div class="stat p-0 mb-4">
    <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div><span class="fw-bold"><?= $lap['judul'] ?></span> <span class="small text-secondary"><?= tanggal($lap['filter']['dari'], false) ?> s.d. <?= tanggal($lap['filter']['sampai'], false) ?> · <?= count($lap['rows']) ?> baris</span></div>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-outline-success" href="<?= url_to('portal.laporan.unduh') ?>?<?= $q(['format' => 'csv']) ?>"><i class="bi bi-filetype-csv"></i> Excel (CSV)</a>
            <a class="btn btn-sm btn-outline-danger" href="<?= url_to('portal.laporan.unduh') ?>?<?= $q(['format' => 'pdf']) ?>"><i class="bi bi-filetype-pdf"></i> PDF</a>
        </div>
    </div>
    <div class="table-responsive"><table class="table align-middle mb-0 small">
        <thead><tr><?php foreach ($lap['kolom'] as $k): ?><th class="<?= in_array($k, $lap['uang'], true) ? 'text-end' : '' ?>"><?= $k ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($lap['rows'] as $r): ?><tr><?php foreach ($lap['kolom'] as $k): ?><td class="<?= in_array($k, $lap['uang'], true) ? 'text-end' : '' ?>"><?= in_array($k, $lap['uang'], true) ? rupiah($r[$k]) : (str_contains($k, 'Tanggal') || str_contains($k, 'Waktu') ? tanggal($r[$k], false, str_contains($k, 'Waktu')) : esc($r[$k])) ?></td><?php endforeach ?></tr><?php endforeach ?>
        <?php if ($lap['rows'] === []): ?><tr><td colspan="<?= count($lap['kolom']) ?>" class="text-center text-secondary py-4">Tidak ada data pada periode ini.</td></tr><?php endif ?>
        </tbody>
        <?php if ($lap['total'] && $lap['rows']): ?><tfoot><tr class="fw-bold"><?php foreach ($lap['kolom'] as $i => $k): ?><td class="<?= isset($lap['total'][$k]) ? 'text-end' : '' ?>"><?= isset($lap['total'][$k]) ? rupiah($lap['total'][$k]) : ($i === 0 ? 'Total' : '') ?></td><?php endforeach ?></tr></tfoot><?php endif ?>
    </table></div>
</div>
<?php if ($jenis !== 'pendapatan'): ?>
    <div class="stat"><h2 class="h6 fw-bold">Ringkasan pendapatan per acara</h2>
        <?php foreach ($ringkas['rows'] as $r): ?><div class="d-flex justify-content-between small border-top py-1"><span><?= esc($r['Acara']) ?></span><span class="fw-semibold"><?= rupiah($r['Total diterima']) ?></span></div><?php endforeach ?>
        <div class="d-flex justify-content-between fw-bold border-top pt-2"><span>Total</span><span><?= rupiah($ringkas['total']['Total diterima'] ?? 0) ?></span></div>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
