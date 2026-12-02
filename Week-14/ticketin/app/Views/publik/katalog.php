<?= $this->extend('layouts/publik') ?>

<?php
$label = ['minggu_ini' => '7 hari ke depan', 'bulan_ini' => 'Bulan ini', 'bulan_depan' => 'Bulan depan'];
$aktif = [];
foreach (['q' => 'Kata kunci: %s', 'kategori' => 'Kategori: %s', 'kota' => 'Kota: %s'] as $k => $fmt) {
    if ($filter[$k] !== '') {
        $aktif[$k] = sprintf($fmt, $k === 'kategori' ? (array_column($kategori, 'nama', 'slug')[$filter[$k]] ?? $filter[$k]) : $filter[$k]);
    }
}
if (isset($label[$filter['waktu']])) { $aktif['waktu'] = $label[$filter['waktu']]; }
if ($filter['gratis']) { $aktif['gratis'] = 'Hanya gratis'; } elseif ($filter['harga_maks']) { $aktif['harga_maks'] = 'Maks. ' . rupiah($filter['harga_maks']); }
$tanpa = static fn (string $k) => url_to('acara') . '?' . http_build_query(array_filter(array_diff_key($filter, [$k => 1, 'gratis' => $k === 'gratis'])));
?>

<?= $this->section('content') ?>
<div class="container">
    <div class="row g-4">
        <aside class="col-lg-3">
            <form id="filter" class="kotak p-3" method="get" action="<?= url_to('acara') ?>">
                <label class="form-label small fw-semibold" for="q">Kata kunci</label>
                <input class="form-control mb-3" id="q" name="q" value="<?= esc($filter['q']) ?>" placeholder="mis. jazz">
                <label class="form-label small fw-semibold" for="kategori">Kategori</label>
                <select class="form-select mb-3" id="kategori" name="kategori">
                    <option value="">Semua kategori</option>
                    <?php foreach ($kategori as $k): ?><option value="<?= $k['slug'] ?>" <?= $filter['kategori'] === $k['slug'] ? 'selected' : '' ?>><?= esc($k['nama']) ?> (<?= $k['jumlah'] ?>)</option><?php endforeach ?>
                </select>
                <label class="form-label small fw-semibold" for="kota">Kota</label>
                <select class="form-select mb-3" id="kota" name="kota">
                    <option value="">Semua kota</option>
                    <?php foreach ($kota as $k): ?><option <?= $filter['kota'] === $k ? 'selected' : '' ?>><?= esc($k) ?></option><?php endforeach ?>
                </select>
                <label class="form-label small fw-semibold" for="waktu">Waktu</label>
                <select class="form-select mb-3" id="waktu" name="waktu">
                    <option value="">Kapan saja</option>
                    <?php foreach ($label as $k => $v): ?><option value="<?= $k ?>" <?= $filter['waktu'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?>
                </select>
                <label class="form-label small fw-semibold" for="harga_maks">Harga maksimal</label>
                <select class="form-select mb-3" id="harga_maks" name="harga_maks" <?= $filter['gratis'] ? 'disabled' : '' ?>>
                    <option value="">Berapa saja</option>
                    <?php foreach ([50000, 100000, 250000, 500000] as $h): ?><option value="<?= $h ?>" <?= $filter['harga_maks'] === $h ? 'selected' : '' ?>>≤ <?= rupiah($h) ?></option><?php endforeach ?>
                </select>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="gratis" name="gratis" value="1" <?= $filter['gratis'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="gratis">Hanya acara gratis</label>
                </div>
                <label class="form-label small fw-semibold" for="urut">Urutkan</label>
                <select class="form-select mb-3" id="urut" name="urut">
                    <option value="">Tanggal terdekat</option>
                    <option value="termurah" <?= $filter['urut'] === 'termurah' ? 'selected' : '' ?>>Harga termurah</option>
                    <option value="terlaris" <?= $filter['urut'] === 'terlaris' ? 'selected' : '' ?>>Paling banyak dipesan</option>
                </select>
                <noscript><button class="btn btn-primary w-100">Terapkan</button></noscript>
            </form>
        </aside>
        <div class="col-lg-9">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h1 class="h4 fw-bold mb-0">Jelajahi Acara</h1>
                <span class="small text-secondary"><?= $total ?> acara</span>
            </div>
            <?php if ($aktif): ?>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <?php foreach ($aktif as $k => $teks): ?><a class="chip-filter" href="<?= $tanpa($k) ?>" title="Hapus filter"><?= esc($teks) ?> <i class="bi bi-x-circle-fill"></i></a><?php endforeach ?>
                    <a class="small align-self-center" href="<?= url_to('acara') ?>">Hapus semua</a>
                </div>
            <?php endif ?>
            <?php if ($acara === []): ?>
                <div class="kotak p-5 text-center text-secondary"><i class="bi bi-calendar-x fs-1 d-block mb-2"></i>Tidak ada acara yang cocok dengan filter ini.</div>
            <?php endif ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3">
                <?php foreach ($acara as $a): ?><div class="col"><?= view('komponen/kartu_acara', ['a' => $a]) ?></div><?php endforeach ?>
            </div>
            <div class="mt-4 d-flex justify-content-center"><?= $pager->links('default', 'bs5') ?></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    // Filter langsung diterapkan saat diubah; kata kunci setelah berhenti mengetik
    (function () {
        var f = document.getElementById('filter'), jeda;
        var kirim = function () {
            [].forEach.call(f.elements, function (el) { if (!el.value || (el.type === 'checkbox' && !el.checked)) el.disabled = true; });
            f.submit();
        };
        f.addEventListener('change', function (e) { if (e.target.name !== 'q') kirim(); });
        f.q.addEventListener('input', function () { clearTimeout(jeda); jeda = setTimeout(kirim, 600); });
    })();
</script>
<?= $this->endSection() ?>
