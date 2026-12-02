<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Semua route diberi nama dan view membuat URL dengan url_to().
 * Hak akses dipasang per group lewat filter: 'auth' (wajib login) atau 'auth:role1,role2'.
 *
 * @var RouteCollection $routes
 */
$routes->set404Override('App\Controllers\Beranda::tidakDitemukan');

// ---------- Publik ----------
$routes->get('/', 'Beranda::index', ['as' => 'beranda']);
$routes->get('acara', 'Acara::index', ['as' => 'acara']);
$routes->get('acara/(:segment)', 'Acara::detail/$1', ['as' => 'acara.detail']);

// Callback payment gateway: tanpa session dan tanpa CSRF, keaslian dicek dengan signature
$routes->post('webhook/pembayaran', 'Webhook::pembayaran', ['as' => 'webhook']);

// ---------- Tamu ----------
$routes->group('', ['filter' => 'tamu'], static function (RouteCollection $routes): void {
    $routes->get('masuk', 'Auth::masuk', ['as' => 'masuk']);
    $routes->post('masuk', 'Auth::prosesMasuk', ['as' => 'masuk.proses']);
    $routes->get('daftar', 'Auth::daftar', ['as' => 'daftar']);
    $routes->post('daftar', 'Auth::prosesDaftar', ['as' => 'daftar.proses']);
    $routes->get('lupa-sandi', 'Auth::lupa', ['as' => 'lupa']);
    $routes->post('lupa-sandi', 'Auth::prosesLupa', ['as' => 'lupa.proses']);
    $routes->get('reset-sandi/(:segment)', 'Auth::reset/$1', ['as' => 'reset']);
    $routes->post('reset-sandi/(:segment)', 'Auth::prosesReset/$1', ['as' => 'reset.proses']);
});

// ---------- Semua yang sudah login ----------
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->post('keluar', 'Auth::keluar', ['as' => 'keluar']);
    $routes->get('profil', 'Profil::index', ['as' => 'profil']);
    $routes->post('profil', 'Profil::simpan', ['as' => 'profil.simpan']);
    $routes->post('profil/sandi', 'Profil::sandi', ['as' => 'profil.sandi']);
});

// ---------- Pelanggan ----------
$routes->group('', ['filter' => 'auth:pelanggan'], static function (RouteCollection $routes): void {
    $routes->get('acara/(:segment)/pesan', 'Pesan::form/$1', ['as' => 'pesan']);
    $routes->post('acara/(:segment)/pesan', 'Pesan::buat/$1', ['as' => 'pesan.buat']);

    $routes->get('pesanan', 'Pesanan::index', ['as' => 'pesanan']);
    $routes->get('pesanan/(:segment)', 'Pesanan::detail/$1', ['as' => 'pesanan.detail']);
    $routes->post('pesanan/(:segment)/bayar', 'Pesanan::bayar/$1', ['as' => 'pesanan.bayar']);
    $routes->post('pesanan/(:segment)/batal', 'Pesanan::batal/$1', ['as' => 'pesanan.batal']);
    $routes->get('pesanan/(:segment)/bukti', 'Pesanan::bukti/$1', ['as' => 'pesanan.bukti']);

    $routes->get('tiket', 'Tiket::index', ['as' => 'tiket']);
    $routes->get('tiket/(:segment)', 'Tiket::detail/$1', ['as' => 'tiket.detail']);
    $routes->get('tiket/(:segment)/pdf', 'Tiket::pdf/$1', ['as' => 'tiket.pdf']);
});

// ---------- Portal manajemen ----------
$routes->group('portal', ['namespace' => 'App\Controllers\Portal'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Dashboard::index', ['as' => 'portal', 'filter' => 'auth:admin,penyelenggara,petugas']);

    // Check-in: petugas pada acara yang ditugaskan, admin pada semua acara
    $routes->group('checkin', ['filter' => 'auth:admin,petugas'], static function (RouteCollection $routes): void {
        $routes->get('/', 'Checkin::index', ['as' => 'portal.checkin']);
        $routes->get('(:num)', 'Checkin::halaman/$1', ['as' => 'portal.checkin.acara']);
        $routes->post('(:num)', 'Checkin::pindai/$1', ['as' => 'portal.checkin.pindai']);
    });

    // Admin dan penyelenggara (penyelenggara hanya melihat acaranya sendiri)
    $routes->group('', ['filter' => 'auth:admin,penyelenggara'], static function (RouteCollection $routes): void {
        $routes->get('acara', 'Acara::index', ['as' => 'portal.acara']);
        $routes->get('acara/baru', 'Acara::baru', ['as' => 'portal.acara.baru']);
        $routes->post('acara', 'Acara::simpan', ['as' => 'portal.acara.simpan']);
        $routes->get('acara/(:num)/ubah', 'Acara::ubah/$1', ['as' => 'portal.acara.ubah']);
        $routes->post('acara/(:num)', 'Acara::perbarui/$1', ['as' => 'portal.acara.perbarui']);
        $routes->post('acara/(:num)/hapus', 'Acara::hapus/$1', ['as' => 'portal.acara.hapus']);

        $routes->get('acara/(:num)/tiket', 'Tiket::index/$1', ['as' => 'portal.tiket']);
        $routes->post('acara/(:num)/tiket', 'Tiket::simpan/$1', ['as' => 'portal.tiket.simpan']);
        $routes->get('tiket/(:num)/ubah', 'Tiket::ubah/$1', ['as' => 'portal.tiket.ubah']);
        $routes->post('tiket/(:num)', 'Tiket::perbarui/$1', ['as' => 'portal.tiket.perbarui']);
        $routes->post('tiket/(:num)/status', 'Tiket::status/$1', ['as' => 'portal.tiket.status']);

        $routes->get('pesanan', 'Pesanan::index', ['as' => 'portal.pesanan']);
        $routes->get('pesanan/(:num)', 'Pesanan::detail/$1', ['as' => 'portal.pesanan.detail']);
        $routes->get('peserta', 'Peserta::index', ['as' => 'portal.peserta']);
        $routes->get('laporan', 'Laporan::index', ['as' => 'portal.laporan']);
        $routes->get('laporan/unduh', 'Laporan::unduh', ['as' => 'portal.laporan.unduh']);
    });

    // Khusus admin
    $routes->group('', ['filter' => 'auth:admin'], static function (RouteCollection $routes): void {
        $routes->post('acara/(:num)/review', 'Acara::review/$1', ['as' => 'portal.acara.review']);

        $routes->get('kategori', 'Kategori::index', ['as' => 'portal.kategori']);
        $routes->post('kategori', 'Kategori::simpan', ['as' => 'portal.kategori.simpan']);
        $routes->post('kategori/(:num)', 'Kategori::perbarui/$1', ['as' => 'portal.kategori.perbarui']);
        $routes->post('kategori/(:num)/hapus', 'Kategori::hapus/$1', ['as' => 'portal.kategori.hapus']);

        $routes->get('pengguna', 'Pengguna::index', ['as' => 'portal.pengguna']);
        $routes->get('pengguna/baru', 'Pengguna::baru', ['as' => 'portal.pengguna.baru']);
        $routes->post('pengguna', 'Pengguna::simpan', ['as' => 'portal.pengguna.simpan']);
        $routes->get('pengguna/(:num)/ubah', 'Pengguna::ubah/$1', ['as' => 'portal.pengguna.ubah']);
        $routes->post('pengguna/(:num)', 'Pengguna::perbarui/$1', ['as' => 'portal.pengguna.perbarui']);
        $routes->post('pengguna/(:num)/status', 'Pengguna::status/$1', ['as' => 'portal.pengguna.status']);

        $routes->get('pembayaran', 'Pembayaran::index', ['as' => 'portal.pembayaran']);
        $routes->get('pembayaran/(:num)', 'Pembayaran::detail/$1', ['as' => 'portal.pembayaran.detail']);
        $routes->post('pembayaran/(:num)/verifikasi', 'Pembayaran::verifikasi/$1', ['as' => 'portal.pembayaran.verifikasi']);

        $routes->get('pengaturan', 'Pengaturan::index', ['as' => 'portal.pengaturan']);
        $routes->post('pengaturan', 'Pengaturan::simpan', ['as' => 'portal.pengaturan.simpan']);
        $routes->get('aktivitas', 'Pengaturan::aktivitas', ['as' => 'portal.aktivitas']);
    });
});
