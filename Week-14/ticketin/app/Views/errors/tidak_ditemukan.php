<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<div class="container">
    <div class="kotak p-5 text-center my-4">
        <div class="display-1 fw-bold text-primary">404</div>
        <h1 class="h4 fw-bold">Halaman tidak ditemukan</h1>
        <p class="text-secondary">Alamat ini tidak ada, atau Anda tidak punya akses ke halaman tersebut.</p>
        <a class="btn btn-primary" href="<?= user() ? halaman_awal(user('role')) : url_to('beranda') ?>">Kembali</a>
    </div>
</div>
<?= $this->endSection() ?>
