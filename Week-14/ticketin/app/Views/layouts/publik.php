<!doctype html>
<html lang="id">
<head><?= $this->include('layouts/_head') ?></head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg nav-publik sticky-top">
    <div class="container">
        <a class="navbar-brand logo" href="<?= url_to('beranda') ?>"><i class="bi bi-ticket-perforated-fill"></i> Ticketin</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama" aria-controls="navUtama" aria-expanded="false" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navUtama">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link<?= menu_aktif('/', true) ?>" href="<?= url_to('beranda') ?>">Beranda</a></li>
                <li class="nav-item"><a class="nav-link<?= menu_aktif('/acara') ?>" href="<?= url_to('acara') ?>">Jelajahi Acara</a></li>
            </ul>
            <ul class="navbar-nav align-items-lg-center gap-lg-1">
                <?php if (user()): ?>
                    <?php if (punya_role('pelanggan')): ?>
                        <li class="nav-item"><a class="nav-link<?= menu_aktif('/tiket') ?>" href="<?= url_to('tiket') ?>"><i class="bi bi-qr-code me-1"></i>Tiket Saya</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="<?= halaman_awal(user('role')) ?>"><i class="bi bi-grid me-1"></i>Portal</a></li>
                    <?php endif ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-person-circle me-1"></i><?= esc(user('nama')) ?></a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if (punya_role('pelanggan')): ?><li><a class="dropdown-item" href="<?= url_to('pesanan') ?>"><i class="bi bi-receipt me-2"></i>Pesanan Saya</a></li><?php endif ?>
                            <li><a class="dropdown-item" href="<?= url_to('profil') ?>"><i class="bi bi-person me-2"></i>Profil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><?= form_open(url_to('keluar')) ?><button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button><?= form_close() ?></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url_to('masuk') ?>">Masuk</a></li>
                    <li class="nav-item"><a class="btn btn-primary btn-sm px-3" href="<?= url_to('daftar') ?>">Daftar</a></li>
                <?php endif ?>
            </ul>
        </div>
    </div>
</nav>
<main class="flex-grow-1 py-4">
    <div class="container"><?= $this->include('layouts/_alerts') ?></div>
    <?= $this->renderSection('content') ?>
</main>
<footer class="footer-publik py-4 mt-4">
    <div class="container d-flex flex-wrap justify-content-between gap-2 small">
        <span><strong class="text-white"><i class="bi bi-ticket-perforated-fill"></i> Ticketin</strong> · pemesanan tiket seminar, konser, festival, dan kegiatan komunitas</span>
        <span>© 2026 · Hosea Felix Sanjaya (5025241177)</span>
    </div>
</footer>
<?= $this->include('layouts/_scripts') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>
