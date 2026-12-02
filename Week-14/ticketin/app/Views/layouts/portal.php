<?php $r = user('role'); ?>
<!doctype html>
<html lang="id">
<head><?= $this->include('layouts/_head') ?></head>
<body>
<div class="portal">
<aside class="portal-sidebar p-3"><div class="isi">
    <div class="d-flex align-items-center justify-content-between mb-lg-3">
        <a class="logo text-white text-decoration-none fs-5 px-2" href="<?= url_to('portal') ?>"><i class="bi bi-ticket-perforated-fill"></i> Ticketin</a>
        <button class="btn btn-sm text-white d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#menuPortal" aria-controls="menuPortal" aria-expanded="false" aria-label="Menu"><i class="bi bi-list fs-4"></i></button>
    </div>
    <nav class="nav flex-column gap-1 collapse d-lg-flex mt-2 mt-lg-0" id="menuPortal">
        <a class="nav-link<?= menu_aktif('/portal', true) ?>" href="<?= url_to('portal') ?>"><i class="bi bi-speedometer2"></i>Dashboard</a>
        <?php if ($r !== 'petugas'): ?>
            <div class="judul-menu">Acara</div>
            <a class="nav-link<?= menu_aktif('/portal/acara') . menu_aktif('/portal/tiket') ?>" href="<?= url_to('portal.acara') ?>"><i class="bi bi-calendar-event"></i><?= $r === 'admin' ? 'Semua Acara' : 'Acara Saya' ?>
                <?php if ($r === 'admin' && ($n = db_connect()->table('acara')->where(['status' => 'review', 'deleted_at' => null])->countAllResults())): ?><span class="badge text-bg-warning ms-auto"><?= $n ?></span><?php endif ?>
            </a>
            <?php if ($r === 'admin'): ?><a class="nav-link<?= menu_aktif('/portal/kategori') ?>" href="<?= url_to('portal.kategori') ?>"><i class="bi bi-tags"></i>Kategori Acara</a><?php endif ?>
            <div class="judul-menu">Transaksi</div>
            <a class="nav-link<?= menu_aktif('/portal/pesanan') ?>" href="<?= url_to('portal.pesanan') ?>"><i class="bi bi-receipt"></i>Pesanan</a>
            <?php if ($r === 'admin'): ?><a class="nav-link<?= menu_aktif('/portal/pembayaran') ?>" href="<?= url_to('portal.pembayaran') ?>"><i class="bi bi-credit-card"></i>Pembayaran</a><?php endif ?>
            <a class="nav-link<?= menu_aktif('/portal/peserta') ?>" href="<?= url_to('portal.peserta') ?>"><i class="bi bi-people"></i>E-Ticket &amp; Peserta</a>
            <a class="nav-link<?= menu_aktif('/portal/laporan') ?>" href="<?= url_to('portal.laporan') ?>"><i class="bi bi-file-earmark-bar-graph"></i>Laporan</a>
        <?php endif ?>
        <?php if ($r !== 'penyelenggara'): ?>
            <div class="judul-menu">Pintu masuk</div>
            <a class="nav-link<?= menu_aktif('/portal/checkin') ?>" href="<?= url_to('portal.checkin') ?>"><i class="bi bi-qr-code-scan"></i>Check-in QR</a>
        <?php endif ?>
        <?php if ($r === 'admin'): ?>
            <div class="judul-menu">Sistem</div>
            <a class="nav-link<?= menu_aktif('/portal/pengguna') ?>" href="<?= url_to('portal.pengguna') ?>"><i class="bi bi-person-gear"></i>Pengguna</a>
            <a class="nav-link<?= menu_aktif('/portal/pengaturan') ?>" href="<?= url_to('portal.pengaturan') ?>"><i class="bi bi-sliders"></i>Pengaturan</a>
            <a class="nav-link<?= menu_aktif('/portal/aktivitas') ?>" href="<?= url_to('portal.aktivitas') ?>"><i class="bi bi-journal-text"></i>Log Aktivitas</a>
        <?php endif ?>
        <div class="judul-menu">Lainnya</div>
        <a class="nav-link" href="<?= url_to('beranda') ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i>Lihat situs</a>
        <a class="nav-link<?= menu_aktif('/profil') ?>" href="<?= url_to('profil') ?>"><i class="bi bi-person"></i>Profil</a>
    </nav>
</div></aside>
<div class="portal-main">
    <header class="portal-topbar px-3 px-md-4 py-3 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <div>
            <h1 class="h5 fw-bold mb-0"><?= esc($title) ?></h1>
            <?= $this->renderSection('subjudul') ?>
        </div>
        <div class="d-flex align-items-center gap-3">
            <?= $this->renderSection('aksi') ?>
            <div class="text-end small lh-sm">
                <div class="fw-semibold"><?= esc(user('nama')) ?></div>
                <span class="badge peran-<?= $r ?>"><?= \App\Models\UserModel::ROLE[$r] ?></span>
            </div>
            <?= form_open(url_to('keluar')) ?><button class="btn btn-sm btn-outline-danger" title="Keluar" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></button><?= form_close() ?>
        </div>
    </header>
    <main class="p-3 p-md-4">
        <?= $this->include('layouts/_alerts') ?>
        <?= $this->renderSection('content') ?>
    </main>
</div>
</div>
<?= $this->include('layouts/_scripts') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>
