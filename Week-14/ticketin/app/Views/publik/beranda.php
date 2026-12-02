<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<div class="container">
    <section class="hero p-4 p-md-5 mb-5">
        <div class="row">
            <div class="col-lg-8">
                <h1 class="display-6 fw-bold mb-3">Seminar, konser, festival. Pesan tiketnya di sini.</h1>
                <p class="lead mb-4">Pilih acara, bayar lewat Virtual Account atau QRIS, lalu tunjukkan QR Code e-ticket di pintu masuk.</p>
                <form class="row g-2" action="<?= url_to('acara') ?>" method="get" role="search">
                    <div class="col-md-6"><input class="form-control form-control-lg border-0" name="q" placeholder="Cari acara, tempat..." aria-label="Cari acara"></div>
                    <div class="col-md-3">
                        <select class="form-select form-select-lg border-0" name="kota" aria-label="Kota">
                            <option value="">Semua kota</option>
                            <?php foreach ($kota as $k): ?><option><?= esc($k) ?></option><?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-grid"><button class="btn btn-primary btn-lg"><i class="bi bi-search me-1"></i>Cari</button></div>
                </form>
            </div>
        </div>
    </section>

    <section class="mb-5">
        <h2 class="h5 fw-bold mb-3">Kategori</h2>
        <div class="row row-cols-3 row-cols-md-6 g-2">
            <?php foreach ($kategori as $k): ?>
                <div class="col"><a class="kat-chip" href="<?= url_to('acara') ?>?kategori=<?= $k['slug'] ?>"><i class="bi bi-<?= esc($k['ikon']) ?>"></i><span class="small fw-semibold"><?= esc($k['nama']) ?></span><span class="small text-secondary"><?= $k['jumlah'] ?> acara</span></a></div>
            <?php endforeach ?>
        </div>
    </section>

    <?php if ($populer): ?>
    <section class="mb-5">
        <h2 class="h5 fw-bold mb-3">Paling banyak dipesan</h2>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
            <?php foreach ($populer as $a): ?><div class="col"><?= view('komponen/kartu_acara', ['a' => $a]) ?></div><?php endforeach ?>
        </div>
    </section>
    <?php endif ?>

    <section>
        <div class="d-flex justify-content-between align-items-end mb-3">
            <h2 class="h5 fw-bold mb-0">Segera berlangsung</h2>
            <a class="small fw-semibold" href="<?= url_to('acara') ?>">Lihat semua <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
            <?php foreach ($terdekat as $a): ?><div class="col"><?= view('komponen/kartu_acara', ['a' => $a]) ?></div><?php endforeach ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
