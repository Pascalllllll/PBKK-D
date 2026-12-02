# Week 14 - Ticketin: Aplikasi Pemesanan dan Pengelolaan Tiket dengan CodeIgniter 4

**Nama**: Hosea Felix Sanjaya  
**NRP**: 5025241177  
**Kelas**: PBKK D

| | |
| :-- | :-- |
| Kode | folder [`ticketin/`](./ticketin) (CodeIgniter 4.7.6, PHP 8.3) |
| Menjalankan | [`run.sh`](./run.sh) (Docker: PHP 8.3 + Apache, MariaDB 11) |
| Tampilan | Bootstrap 5.3, Bootstrap Icons, Chart.js 4, jsQR (dari CDN jsDelivr) |
| Library | `chillerlan/php-qrcode` (QR Code), `dompdf/dompdf` (PDF), `codeigniter4/translations` (pesan validasi bahasa Indonesia) |

## Soal: Aplikasi Ticketin

Latihan minggu ini mengikuti PRD aplikasi **Ticketin**. Pemesanan tiket secara konvensional masih manual: ketersediaan tiket sulit dipantau, data pemesanan tersebar, dan validasi tiket di pintu masuk memakan waktu. Ticketin adalah aplikasi web untuk mencari acara, memesan tiket, membayar, dan mendapatkan e-ticket. Penyelenggara dan admin mengelola acara, tiket, transaksi, pengguna, pembayaran, dan laporan dari satu dashboard.

Jenis acara pada versi awal: seminar dan workshop, konser dan pertunjukan, kegiatan pendidikan, festival dan pameran, serta kegiatan komunitas. Kategori olahraga ditambahkan sebagai contoh kategori yang dikelola admin.

| No | Kebutuhan PRD | Penerapan di Ticketin |
| :-: | :-- | :-- |
| 1 | Autentikasi | Daftar, masuk, keluar, lupa dan reset kata sandi. Sandi di-hash bcrypt, login dibatasi 5 percobaan per menit |
| 2 | Pengguna dan hak akses | Empat role. Admin menambah dan mengubah pengguna, menonaktifkan akun, dan menugaskan petugas ke acara |
| 3 | Manajemen acara | CRUD acara, upload poster, kategori, jadwal, lokasi, status draf → review → terbit → arsip |
| 4 | Katalog acara | Pencarian, filter kategori, kota, waktu, harga maksimal, "hanya gratis", urutan; filter langsung diterapkan |
| 5 | Kategori tiket | Harga, kuota, maksimal per pesanan, periode penjualan, sisa stok, hentikan atau buka penjualan |
| 6 | Pemesanan | Data pemesan dan nama tiap peserta, kode booking unik, batas bayar 15 menit, pesanan kedaluwarsa melepas kuota |
| 7 | Pembayaran | Virtual Account (BCA, BNI, Mandiri) dan QRIS lewat gateway sandbox, webhook ber-signature HMAC, verifikasi manual, log callback, bukti transaksi PDF |
| 8 | E-ticket | Terbit otomatis setelah lunas, satu per peserta, kode unik + QR Code, unduh PDF |
| 9 | Check-in | Pindai QR lewat kamera atau ketik kode; tiket diperiksa keaslian, acara, status bayar, dan status pemakaiannya |
| 10 | Laporan | 4 laporan (pendapatan per acara, per kategori tiket, transaksi, kehadiran), ekspor CSV untuk Excel dan PDF |
| 11 | Dashboard | Statistik, grafik pendapatan harian, tiket per kategori, pesanan terbaru, acara terlaris. Isi berbeda per role |
| 12 | Pengaturan | Biaya layanan, batas waktu pembayaran, wajib persetujuan admin untuk acara baru |

## Pendahuluan

Ada empat role dengan halaman awal masing-masing:

| Role | Hak akses | Halaman awal |
| :-- | :-- | :-- |
| Super Admin | Semua acara, kategori acara, pengguna, pembayaran, laporan, pengaturan, log aktivitas, check-in | `/portal` |
| Penyelenggara | Acara dan tiket miliknya sendiri, pesanan dan peserta acaranya, laporan acaranya | `/portal` |
| Petugas Tiket | Dashboard dan check-in, hanya untuk acara yang ditugaskan | `/portal/checkin` |
| Pelanggan | Katalog, pemesanan, pembayaran, Tiket Saya, riwayat pesanan, profil | `/` |

Alur utamanya:

1. Penyelenggara membuat acara dan kategori tiketnya, lalu mengirim acara untuk direview.
2. Admin menerbitkan acara. Acara muncul di katalog.
3. Pelanggan memilih tiket, mengisi nama peserta, lalu mendapat nomor Virtual Account atau QR QRIS. Kuota ditahan selama 15 menit.
4. Payment gateway mengirim callback ke `/webhook/pembayaran`. Setelah signature-nya terbukti asli, pesanan lunas dan e-ticket terbit untuk setiap peserta.
5. Petugas memindai QR Code di pintu masuk. Tiket yang sudah dipakai ditolak bila dipindai lagi.
6. Admin dan penyelenggara memantau penjualan dari dashboard dan laporan.

Ticketin memakai pola yang sama dengan ShopEase (Week 10 sampai 12): CodeIgniter 4 dengan filter per route group, named route, dan transaksi database dengan `SELECT ... FOR UPDATE`. Bedanya, aturan bisnis sekarang dipisah ke **service layer** (`app/Services`), karena satu aturan dipakai oleh banyak jalur. Contohnya pelunasan: dipanggil webhook, verifikasi manual admin, tombol sandbox, dan pesanan gratis.

```
View (PHP + Bootstrap)
   ↕
Filter: csrf, identitas (cek ulang session), auth / auth:role, tamu
   ↕
Controller: terima request, validasi input, panggil service
   ↕
Service: aturan bisnis di dalam transaksi database
   PemesananService · PembayaranService · ETiketService · CheckinService · LaporanService
   ↕
Model (Query Builder) → MariaDB ci_ticketin

Payment gateway ──POST /webhook/pembayaran──► PembayaranService::terimaNotifikasi()
```

## Struktur Project

```
Week-14/
├── README.md
├── run.sh                         # up | start | stop | reset (port 8094)
├── docker/
│   ├── Dockerfile                 # php:8.3-apache + intl, mysqli, gd (FreeType), zip
│   └── init.sql                   # database ci_ticketin + user pbkk
├── img/                           # screenshot hasil
└── ticketin/
    ├── env.docker                 # disalin run.sh menjadi .env (termasuk payment.serverKey)
    ├── app/
    │   ├── Config/
    │   │   ├── Routes.php         # route per role, semuanya bernama
    │   │   ├── Filters.php        # alias auth, tamu, identitas; CSRF kecuali webhook/*
    │   │   ├── Services.php       # service('autentikasi')
    │   │   └── Pager.php          # template paginasi bs5
    │   ├── Commands/KedaluwarsakanPesanan.php   # php spark pesanan:kedaluwarsa (untuk cron)
    │   ├── Controllers/
    │   │   ├── Beranda, Acara, Pesan, Pesanan, Tiket, Profil, Auth
    │   │   ├── Webhook.php        # callback payment gateway
    │   │   └── Portal/            # PortalController (lingkup data) + 11 controller manajemen
    │   ├── Services/              # PemesananService, PembayaranService, ETiketService,
    │   │                          # CheckinService, LaporanService, BisnisException, Transaksi
    │   ├── Filters/               # AuthFilter, GuestFilter, IdentitasFilter
    │   ├── Libraries/             # Autentikasi.php, Pdf.php
    │   ├── Models/                # 11 model
    │   ├── Helpers/app_helper.php # user(), rupiah(), tanggal(), badge(), pengaturan(), catat_aktivitas()
    │   ├── Database/
    │   │   ├── Migrations/        # 13 tabel
    │   │   └── Seeds/TicketinSeeder.php
    │   └── Views/
    │       ├── layouts/           # publik.php, portal.php
    │       ├── publik/ auth/ pelanggan/ portal/
    │       ├── komponen/          # kartu_acara, pager
    │       └── pdf/               # eticket, bukti, laporan
    └── public/
        ├── css/ticketin.css
        └── uploads/poster/        # .htaccess: skrip tidak boleh dijalankan
```

Alasan pembagiannya:

- **Service layer.** Controller hanya menerima input dan memilih respons. Aturan seperti "stok tidak boleh minus" atau "tiket hanya bisa dipakai sekali" ditulis sekali di service, lalu dipakai bersama oleh pelanggan, admin, webhook, seeder, dan perintah spark.
- **`Portal/PortalController::lingkup()`.** Kepemilikan data diatur di satu tempat: admin melihat semua acara, penyelenggara hanya acaranya, petugas hanya acara yang ditugaskan. Semua controller portal memakai method ini, jadi pembatasannya tidak ditulis ulang di setiap query.
- **`BisnisException`.** Pelanggaran aturan bisnis dilempar sebagai exception khusus. Controller menampilkan pesannya ke pengguna, sedangkan transaksi database sudah di-rollback oleh service.

## Bagian 1: Database

### 1. Tabel

Seluruh tabel dibuat lewat satu migration (`2026-12-01-000001_BuatTabelTicketin.php`):

| Tabel | Isi | Catatan |
| :-- | :-- | :-- |
| `users` | Akun, role (ENUM 4 nilai), status aktif, token reset | Email unik, soft delete, token reset disimpan sebagai hash SHA-256 |
| `kategori_acara` | Nama, slug, ikon | Soft delete |
| `acara` | Penyelenggara, kategori, jadwal, tempat, kota, poster, status | Slug unik, status `draf/review/terbit/arsip`, soft delete |
| `tiket` | Kategori tiket: harga, kuota, `dipesan`, `terjual`, maks. per pesanan, periode jual | Stok tersedia = `kuota − dipesan − terjual` |
| `pemesanan` | Kode `TKT-XXXX-XXXX`, pemesan, nama peserta (JSON), total, batas bayar | Status `menunggu/lunas/kedaluwarsa/batal` |
| `pemesanan_item` | Nama dan harga tiket saat dipesan | Snapshot: riwayat tidak berubah saat harga diubah |
| `pembayaran` | Referensi `PAY-...`, metode, nomor VA, jumlah, verifikator | Satu pembayaran per pesanan |
| `log_pembayaran` | Setiap callback gateway: event_id, payload, signature sah atau tidak, hasil | Termasuk callback yang ditolak |
| `e_tiket` | Kode `ETK-XXXX-XXXX`, token QR, nama peserta, status | Kode dan token unik |
| `check_in` | Setiap pemindaian: tiket, acara, petugas, hasil | Hasil `berhasil/sudah_dipakai/tidak_valid/acara_lain/dibatalkan` |
| `petugas_acara` | Penugasan petugas ke acara | Unik per pasangan |
| `log_aktivitas` | Login, perubahan acara, verifikasi bayar, ... | Audit |
| `pengaturan` | Kunci-nilai | Biaya layanan, batas bayar, wajib review |

```
users 1 ── N acara (penyelenggara)          kategori_acara 1 ── N acara
acara 1 ── N tiket ── N pemesanan_item N ── 1 pemesanan N ── 1 users
pemesanan 1 ── 1 pembayaran 1 ── N log_pembayaran
pemesanan_item 1 ── N e_tiket 1 ── N check_in N ── 1 users (petugas)
acara N ── N users (petugas)  lewat petugas_acara
```

Foreign key ke data transaksi memakai `RESTRICT`: acara yang sudah punya pesanan tidak bisa dihapus dari database. Dari aplikasi, acara seperti itu otomatis diarsipkan.

### 2. Menjalankan

```bash
cd Week-14
./run.sh up       # build image, composer install, migrate, seed
./run.sh reset    # hapus database dan poster, lalu up dari awal
```

```
Running: (App) 2026-12-01-000001_App\Database\Migrations\BuatTabelTicketin
Migrations complete.
Seeded: App\Database\Seeds\TicketinSeeder

Ticketin -> http://localhost:8094
```

```ini
# ticketin/env.docker -> .env
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8094/'
app.appTimezone = 'Asia/Jakarta'
database.default.hostname = pbkk14-db
database.default.database = ci_ticketin
# Kunci rahasia bersama dengan payment gateway, untuk signature HMAC webhook
payment.serverKey = 'sandbox-ticketin-4f9c2b7e1a'
```

Seeder mengisi 8 akun, 6 kategori, dan 11 acara. Sembilan acara sudah terbit (satu di antaranya sudah lewat), satu menunggu review, dan satu masih draf. Tanggal acara dihitung relatif dari hari ini, jadi katalog selalu berisi acara mendatang. Poster setiap acara digambar dengan GD.

Ada juga 20 pesanan contoh: 18 lunas, satu kedaluwarsa, dan satu menunggu pembayaran. Pesanan itu dibuat lewat service yang sama dengan aplikasi, dan pelunasannya lewat callback bertanda tangan, sehingga stok, e-ticket, dan log webhook-nya konsisten. Acara yang sudah lewat juga diisi riwayat check-in.

Semua akun memakai sandi `demo1234`:

| Role | Email |
| :-- | :-- |
| Super Admin | `admin@ticketin.test` |
| Penyelenggara | `himaskom@ticketin.test`, `kreasi@ticketin.test` |
| Petugas Tiket | `petugas@ticketin.test` (3 acara), `petugas2@ticketin.test` (1 acara) |
| Pelanggan | `budi@mail.test`, `sari@mail.test`, `andi@mail.test` |

## Bagian 2: Pemesanan dan Stok

### 1. Mencegah Overselling

`PemesananService::buat()` adalah bagian paling penting. Bila dua orang membeli tiket terakhir pada saat yang sama, hanya satu yang boleh berhasil. Karena itu baris tiket dikunci di dalam transaksi:

```php
return $this->transaksi(function () use ($userId, $acara, $jumlah, $pemesan, $peserta, $metode): array {
    $tiket = $this->db->query(
        'SELECT * FROM tiket WHERE id IN ? AND acara_id = ? AND deleted_at IS NULL ORDER BY id FOR UPDATE',
        [array_keys($jumlah), $acara['id']],
    )->getResultArray();

    foreach ($tiket as $t) {
        $qty  = $jumlah[$t['id']];
        $sisa = $t['kuota'] - $t['dipesan'] - $t['terjual'];
        $pesan = match (TiketModel::statusJual($t)) {
            'nonaktif' => 'penjualannya dihentikan',
            'belum'    => 'belum mulai dijual',
            'berakhir' => 'sudah tidak dijual',
            'habis'    => 'sudah habis',
            default    => null,
        };
        if ($pesan) {
            throw new BisnisException("Tiket {$t['nama']} {$pesan}.");
        }
        if ($qty > $t['maks_per_pesanan']) { throw new BisnisException(...); }
        if ($qty > $sisa) { throw new BisnisException("Sisa tiket {$t['nama']} tinggal {$sisa}."); }
        // harga dari database, bukan dari form
        $item[] = ['tiket_id' => $t['id'], 'nama_tiket' => $t['nama'], 'harga' => $t['harga'], 'qty' => $qty, ...];
    }
    // ... simpan pemesanan dan item
    // Stok direservasi, belum terjual. Kembali tersedia jika pesanan kedaluwarsa.
    $this->db->query('UPDATE tiket SET dipesan = dipesan + ? WHERE id = ?', [$it['qty'], $it['tiket_id']]);
    // ... buat pembayaran; acara gratis langsung dilunasi
});
```

`ORDER BY id` pada `FOR UPDATE` membuat urutan penguncian selalu sama, jadi dua pesanan yang mengambil beberapa kategori tiket sekaligus tidak saling menunggu (deadlock).

Stok dibagi tiga: `kuota`, `dipesan` (sedang menunggu pembayaran), dan `terjual`. Pembagian ini membuat tiket yang belum dibayar tidak bisa dibeli orang lain, tetapi juga tidak terhitung sebagai penjualan.

### 2. Kode Unik

```php
/** Kode acak tanpa huruf yang mirip angka (O/0, I/1), mis. TKT-7QH4-K2MA. */
protected function kodeUnik(string $awalan, string $tabel, string $kolom): string
{
    $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    // ... 8 karakter acak dengan random_int(), diulang bila sudah dipakai
}
```

### 3. Pesanan Kedaluwarsa

Pesanan `menunggu` yang lewat batas bayar diubah menjadi `kedaluwarsa`, dan reservasi stoknya dilepas. Baris pesanan dikunci dan statusnya dicek ulang, karena bisa saja pesanan itu baru saja dilunasi webhook:

```php
$p = $this->db->query('SELECT status FROM pemesanan WHERE id = ? FOR UPDATE', [$id])->getRowArray();
if ($p['status'] !== 'menunggu') {
    return 0;
}
$this->lepasReservasi((int) $id);
```

Fungsi ini dipanggil di dua tempat: filter global `identitas` pada setiap request (pengganti cron saat pengembangan), dan perintah spark untuk cron di server:

```bash
php spark pesanan:kedaluwarsa
# * * * * * cd /var/www/html && php spark pesanan:kedaluwarsa
```

## Bagian 3: Pembayaran dan Webhook

### 1. Signature HMAC

Route `/webhook/pembayaran` tidak memakai session dan dikecualikan dari CSRF:

```php
// app/Config/Filters.php
'csrf' => ['except' => ['webhook/*']],
```

Karena itu keaslian callback dibuktikan dengan signature HMAC-SHA256, memakai kunci rahasia yang hanya diketahui Ticketin dan payment gateway. `event_id` ikut ditandatangani, jadi orang yang menyadap satu callback tidak bisa mengirimnya ulang dengan event_id lain:

```php
public static function signature(string $referensi, string $status, int|string $jumlah, string $eventId): string
{
    return hash_hmac('sha256', "{$referensi}|{$status}|{$jumlah}|{$eventId}", (string) env('payment.serverKey'));
}
```

### 2. Memproses Callback

```php
[$kode, $hasil] = match (true) {
    ! $sahih         => [401, 'invalid_signature'],
    $bayar === null  => [404, 'unknown_reference'],
    // Hanya log ber-signature sah yang dihitung, jadi callback palsu tidak bisa "memakai" event_id asli
    model(LogPembayaranModel::class)->where(['event_id' => $eventId, 'signature_valid' => 1])->countAllResults() > 0 => [200, 'duplicate'],
    (int) $p['jumlah'] !== (int) $bayar['jumlah'] => [422, 'amount_mismatch'],
    $p['status'] !== 'paid' => [200, 'ignored'],
    default          => [200, 'paid'],
};
```

- Signature dibandingkan dengan `hash_equals()`, bukan `===`, supaya lama perbandingan tidak membocorkan berapa karakter yang cocok.
- Callback yang sama bisa dikirim ulang oleh gateway (idempotensi). Callback berulang dijawab `duplicate` dengan status 200, supaya gateway berhenti mengirim ulang, dan pesanan tidak diproses dua kali.
- Semua callback, termasuk yang ditolak, dicatat di `log_pembayaran` dan bisa dilihat admin.

### 3. Pelunasan

Ada empat jalur yang melunasi pesanan: webhook, verifikasi manual admin, tombol sandbox pelanggan, dan pesanan gratis. Keempatnya memanggil fungsi yang sama:

```php
public function lunasi(int $pemesananId, ?int $verifikator): void
{
    $this->transaksi(function () use ($pemesananId, $verifikator): void {
        $p = $this->db->query('SELECT * FROM pemesanan WHERE id = ? FOR UPDATE', [$pemesananId])->getRowArray();
        if (($p['status'] ?? null) !== 'menunggu') {
            throw new BisnisException('Pesanan ini tidak sedang menunggu pembayaran.');
        }
        foreach (/* item pesanan */ as $it) {
            $this->db->query('UPDATE tiket SET dipesan = GREATEST(dipesan - ?, 0), terjual = terjual + ? WHERE id = ?', [$it['qty'], $it['qty'], $it['tiket_id']]);
        }
        // status pesanan dan pembayaran -> lunas, diverifikasi_oleh diisi bila manual
        (new ETiketService())->terbitkan($p);
    });
}
```

Tombol **Bayar** di halaman pelanggan (mode sandbox) tidak mengubah status secara langsung. Tombol itu membuat payload bertanda tangan lalu memanggil `terimaNotifikasi()`, sehingga alurnya identik dengan callback gateway sungguhan.

## Bagian 4: E-Ticket dan Check-in

### 1. E-Ticket dan QR Code

```php
$this->db->table('e_tiket')->insert([
    'pemesanan_item_id' => $it['id'],
    'kode'              => $this->kodeUnik('ETK', 'e_tiket', 'kode'),
    // Isi QR adalah token acak 160-bit, bukan ID, jadi tiket tidak bisa ditebak atau dipalsukan
    'token_qr'          => bin2hex(random_bytes(20)),
    'nama_peserta'      => ...,
]);
```

Gambar QR dibuat di server dengan `chillerlan/php-qrcode` sebagai PNG data URI, lalu dipakai di halaman e-ticket dan di PDF. PDF e-ticket dan bukti transaksi dirender Dompdf dari view `pdf/eticket.php` dan `pdf/bukti.php`. Gambar di PDF hanya diambil dari data URI (`isRemoteEnabled = false`), jadi Dompdf tidak pernah mengambil URL dari luar.

E-ticket dan bukti transaksi hanya bisa dibuka pemiliknya. Pesanan atau tiket milik orang lain dijawab 404.

### 2. Check-in

Halaman check-in membaca QR dari kamera dengan `jsQR` di browser, lalu mengirim kodenya lewat `fetch` (beserta token CSRF) ke `CheckinService::pindai()`:

```php
$hasil = match (true) {
    $tiket === null                                                     => 'tidak_valid',
    (int) $tiket['acara_id'] !== $acaraId                               => 'acara_lain',
    $tiket['status_pesanan'] !== 'lunas' || $tiket['status'] === 'batal' => 'dibatalkan',
    default                                                             => null,
};

if ($hasil === null) {
    // Update atomik: hanya satu dari dua pemindaian bersamaan yang bisa mengubah valid -> terpakai
    $db->table('e_tiket')->where(['id' => $tiket['id'], 'status' => 'valid'])
        ->update(['status' => 'terpakai', 'dipakai_at' => date('Y-m-d H:i:s')]);
    $hasil = $db->affectedRows() === 1 ? 'berhasil' : 'sudah_dipakai';
}
```

Syarat `status = 'valid'` di dalam `WHERE` membuat database sendiri yang memutuskan siapa yang menang bila dua petugas memindai tiket yang sama pada detik yang sama. Setiap pemindaian, baik berhasil maupun ditolak, dicatat di `check_in` untuk rekap kehadiran.

Token CSRF CodeIgniter diganti setiap request, jadi respons JSON pemindaian ikut mengirim token baru untuk pemindaian berikutnya.

## Bagian 5: Hak Akses dan Keamanan

### 1. Route dan Filter

```php
$routes->group('', ['filter' => 'auth:pelanggan'], ...);            // pemesanan, pesanan, tiket
$routes->group('portal', ['namespace' => 'App\Controllers\Portal'], static function ($routes) {
    $routes->get('/', 'Dashboard::index', ['as' => 'portal', 'filter' => 'auth:admin,penyelenggara,petugas']);
    $routes->group('checkin', ['filter' => 'auth:admin,petugas'], ...);
    $routes->group('', ['filter' => 'auth:admin,penyelenggara'], ...); // acara, tiket, pesanan, laporan
    $routes->group('', ['filter' => 'auth:admin'], ...);               // review, kategori, pengguna, pembayaran, pengaturan
});
```

Role yang tidak berhak mendapat **404**, bukan 403, supaya keberadaan halaman manajemen tidak bocor:

```php
if (! empty($arguments) && ! in_array($user['role'], $arguments, true)) {
    throw PageNotFoundException::forPageNotFound();
}
```

Filter global `identitas` membaca ulang akun dari database setiap request. Akun yang dinonaktifkan admin langsung keluar, dan perubahan role langsung berlaku.

### 2. Kepemilikan Data

```php
protected function lingkup(): ?array
{
    return match (user('role')) {
        'admin'         => null,  // semua acara
        'penyelenggara' => /* id acara miliknya */,
        'petugas'       => /* id acara di petugas_acara */,
        default         => [],
    };
}
```

Penyelenggara yang membuka `/portal/acara/1/ubah` untuk acara penyelenggara lain mendapat 404, walaupun route-nya boleh ia akses.

### 3. Publikasi Acara

Bila pengaturan **wajib review** aktif, penyelenggara hanya bisa memilih "Simpan sebagai draf" atau "Kirim untuk review". Status `terbit` yang dikirim lewat request buatan diturunkan menjadi `review`. Admin juga tidak bisa menerbitkan acara yang belum punya kategori tiket.

### 4. Upload Poster

```php
'poster' => 'max_size[poster,2048]|is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|ext_in[poster,jpg,jpeg,png,webp]',
```

1. Aturan validasi di atas hanya dijalankan bila memang ada berkas yang diunggah, karena poster bersifat opsional.
2. Berkas dicek ulang dengan `getimagesize()`, lalu disimpan dengan nama acak `bin2hex(random_bytes(16))` dan ekstensi hasil `guessExtension()` dari MIME asli, bukan dari nama file kiriman pengguna.
3. `public/uploads/poster/.htaccess` melarang skrip dijalankan di folder itu.

### 5. Lainnya

| Ancaman | Penanganan |
| :-- | :-- |
| CSRF | Filter `csrf` global untuk semua form; webhook memakai signature |
| XSS | Semua data pengguna ditampilkan lewat `esc()`; di JavaScript check-in lewat `textContent` |
| SQL Injection | Query Builder atau binding parameter `?` |
| Tebak sandi | 5 percobaan per menit per pasangan IP + email (`throttler`) |
| Enumerasi email | Pesan login dan lupa sandi sama untuk email terdaftar maupun tidak; `password_verify` tetap dijalankan dengan hash pengganti |
| Reset sandi | Token 256-bit, disimpan sebagai hash, berlaku 60 menit, hanya bisa dipakai sekali |
| Manipulasi harga | Harga selalu diambil dari database di dalam transaksi |
| Riwayat | Login, pembuatan dan perubahan acara, verifikasi bayar, perubahan pengguna, dan pengaturan dicatat di `log_aktivitas` |

Belum ada server email, jadi tautan reset sandi ditulis ke log aplikasi. Di mode `development` tautan itu juga ditampilkan di halaman supaya alurnya bisa dicoba.

## Bagian 6: Laporan

`LaporanService::susun($jenis, $filter, $lingkup)` menyusun empat laporan dalam bentuk yang seragam: judul, kolom, baris, dan kolom uang. Satu data yang sama dipakai untuk tabel di halaman, file CSV, dan PDF:

| Laporan | Isi |
| :-- | :-- |
| Pendapatan per acara | Jumlah pesanan, tiket, penjualan tiket, biaya layanan, total diterima |
| Penjualan per kategori tiket | Harga, tiket terjual, pendapatan per kategori |
| Transaksi lunas | Kode, waktu lunas, pemesan, acara, metode, total |
| Kehadiran peserta | Tiket terbit, hadir, belum hadir, persentase hadir |

Filternya periode dan acara. Untuk penyelenggara, data otomatis dibatasi ke acaranya sendiri. CSV ditulis dengan BOM UTF-8 dan pemisah `;` supaya langsung terbuka rapi di Excel versi Indonesia. PDF dibatasi 1.000 baris agar Dompdf tidak kehabisan memori; data lengkap ada di CSV.

## Kendala dan Solusi

| Kendala | Penyebab | Solusi |
| :-- | :-- | :-- |
| Seeder gagal: `Call to undefined function imagettftext()` | Ekstensi GD di image Docker sebelumnya dibangun tanpa FreeType | Dockerfile Week 14 menambahkan `libfreetype6-dev` dan `--with-freetype`, dengan tag image sendiri (`pbkk-ci4-php-ft`) supaya image Week 09 sampai 12 tidak tertimpa |
| Filter "Hanya acara gratis" error 500: `Unknown column 'harga_min' in 'HAVING'` | `paginate()` menghitung jumlah baris tanpa kolom alias di SELECT | Subquery harga termurah dijadikan konstanta dan dipakai langsung di `WHERE` |
| Daftar acara penyelenggara error: `Column 'id' in SELECT is ambiguous` | `lingkup()` memakai instance `AcaraModel` yang sama dengan query yang sedang disusun, sehingga kedua query tercampur | `lingkup()` dan `pilihanAcara()` memakai query builder baru dari `db_connect()` |
| Halaman check-in error 500 | Method `Checkin::acara()` bentrok dengan `PortalController::acara()` yang return type-nya berbeda | Method halaman diganti nama menjadi `halaman()` |
| Acara tanpa poster ditolak "Poster maksimal 2 MB." | Aturan `max_size` dan `is_image` tetap dijalankan walaupun tidak ada berkas | Aturan poster hanya dijalankan bila ada berkas yang diunggah |
| Pesanan gratis contoh tercatat dua log `not_payable` | Seeder mengirim callback untuk pesanan yang sudah lunas saat dibuat | Seeder hanya mengirim callback untuk pembayaran yang masih menunggu |
| Pesan validasi muncul dalam bahasa Inggris | App starter belum memuat terjemahan | Memasang `codeigniter4/translations` dan `defaultLocale = 'id'` |

## Alur Data

Budi memesan 2 tiket Festival Malam Akustik Kampus (Rp75.000) dengan Virtual Account BCA:

| # | Request | Yang terjadi di database |
| :-: | :-- | :-- |
| 1 | `GET /acara/malam-akustik-kampus/pesan?jumlah[1]=2` (belum login) | Tidak ada. `AuthFilter` menyimpan URL tujuan, redirect `/masuk` |
| 2 | `POST /masuk` | Session baru (`regenerate`), kembali ke halaman checkout |
| 3 | `POST /acara/malam-akustik-kampus/pesan` | Satu transaksi: `FOR UPDATE` tiket, cek periode, maks. per pesanan, dan sisa; `pemesanan` TKT-... (Rp150.000 + layanan Rp5.000), `pemesanan_item`, `tiket.dipesan` 0 → 2, `pembayaran` dengan nomor VA |
| 4 | Gateway: `POST /webhook/pembayaran` (signature sah) | Satu transaksi: `pemesanan` dan `pembayaran` → lunas, `tiket.dipesan` 2 → 0, `terjual` 4 → 6, 2 baris `e_tiket`; `log_pembayaran` hasil `paid` |
| 5 | Gateway mengirim callback yang sama lagi | Tidak ada perubahan; log `duplicate` |
| 6 | Petugas: `POST /portal/checkin/1` (token QR) | `e_tiket` valid → terpakai; `check_in` hasil `berhasil` |
| 7 | Tiket yang sama dipindai lagi | `affectedRows() = 0` → `check_in` hasil `sudah_dipakai` |

Satu request pemindaian melewati lapisan berikut:

```
Kamera (jsQR) membaca token QR
      │  fetch POST /portal/checkin/1  (kode, csrf_test_name)
      ▼
csrf ✓ → identitas (cek ulang akun) → auth:admin,petugas ✓
      ▼
Portal\Checkin::pindai(1)
      │  acara(1): id 1 ada di petugas_acara milik petugas ini? ─ tidak → 404
      ▼
CheckinService::pindai()
      │  cari e_tiket (token_qr / kode) → cocokkan acara → cek status lunas
      │  UPDATE e_tiket SET status='terpakai' WHERE id=? AND status='valid'
      │  INSERT check_in (hasil)
      ▼
JSON {hasil, label, peserta, rekap, csrf baru}  →  kotak hasil + baris riwayat di halaman
```

## Tanggung Jawab Tiap File

| File | Tanggung jawab |
| :-- | :-- |
| `app/Config/Routes.php` | Route publik, pelanggan, portal per role, webhook |
| `app/Config/Filters.php` | Alias filter, CSRF global kecuali `webhook/*`, filter `identitas` global |
| `app/Filters/AuthFilter.php` | Wajib login, simpan URL tujuan, role salah → 404 |
| `app/Filters/IdentitasFilter.php` | Cek ulang akun, kedaluwarsakan pesanan, header `no-store` |
| `app/Libraries/Autentikasi.php` | Status login, masuk, keluar |
| `app/Libraries/Pdf.php` | Render view ke PDF dengan Dompdf |
| `app/Services/PemesananService.php` | Membuat pesanan dan reservasi, kedaluwarsa, batal |
| `app/Services/PembayaranService.php` | Membuat pembayaran, signature, webhook, pelunasan |
| `app/Services/ETiketService.php` | Menerbitkan e-ticket, membuat gambar QR |
| `app/Services/CheckinService.php` | Memindai tiket, rekap kehadiran |
| `app/Services/LaporanService.php` | Empat laporan, ekspor CSV |
| `app/Controllers/Portal/PortalController.php` | Lingkup data per role |
| `app/Controllers/Portal/*.php` | Dashboard, acara, tiket, pesanan, peserta, pembayaran, laporan, kategori, pengguna, pengaturan, check-in |
| `app/Controllers/{Acara,Pesan,Pesanan,Tiket,Profil,Auth,Webhook}.php` | Halaman publik dan pelanggan |
| `app/Commands/KedaluwarsakanPesanan.php` | `php spark pesanan:kedaluwarsa` |
| `app/Models/*.php` | Akses tabel, validasi, query katalog dan daftar |
| `app/Views/pdf/*.php` | Template e-ticket, bukti transaksi, laporan |
| `app/Database/Seeds/TicketinSeeder.php` | Data contoh lewat service yang sama dengan aplikasi |

## Pengujian

Skenario berikut diuji dengan `curl` (cookie jar per akun, token CSRF diambil dari form) pada database yang baru di-reset. Isi tabel dicek langsung di MariaDB.

| No | Skenario | Hasil |
| :-: | :-- | :-- |
| 1 | Pesan 2 tiket Festival (Rp75.000) | Redirect ke `/pesanan/TKT-...`, total Rp155.000, `tiket.dipesan` 0 → 2 |
| 2 | Webhook dengan signature palsu | `{"ok":false,"result":"invalid_signature"}` HTTP 401 |
| 3 | Webhook bertanda tangan sah, tetapi jumlah Rp1.000 | `{"ok":false,"result":"amount_mismatch"}` HTTP 422 |
| 4 | Webhook sah | `{"ok":true,"result":"paid"}` HTTP 200. Pesanan dan pembayaran lunas, 2 e-ticket terbit, dipesan/terjual 0/6 |
| 5 | Webhook yang sama dikirim ulang | `{"ok":true,"result":"duplicate"}` HTTP 200, tidak ada perubahan |
| 6 | Form `POST /masuk` tanpa token CSRF | 403 (webhook tidak terkena CSRF, form biasa tetap) |
| 7 | Pesan 3 tiket Fun Run (maks. 2 per pesanan) | "Tiket Peserta maksimal 2 per pesanan." |
| 8 | Tiket Mahasiswa yang baru dibuka 2 hari lagi / Early Bird yang sudah lewat | "Tiket Mahasiswa belum mulai dijual." / "Tiket Early Bird sudah tidak dijual." |
| 9 | Checkout dengan email, HP, dan nama peserta salah | Pesan per field, termasuk "Isi nama setiap peserta." |
| 10 | Dua pelanggan memesan 2 tiket Fun Run terakhir bersamaan | Satu menjadi pesanan, satu kembali ke checkout. Sisa 0, pesanan menunggu hanya 1 |
| 11 | Batas bayar dilewati, lalu ada request apa pun | Pesanan menjadi kedaluwarsa, sisa Fun Run kembali 2 |
| 12 | Petugas memindai tiket valid, lalu tiket yang sama, kode palsu, dan tiket acara lain | Berhasil / Sudah digunakan / Tidak valid / Acara lain; rekap ditolak bertambah 1 tiap kali |
| 13 | Petugas dan admin memindai tiket yang sama bersamaan | Satu "Berhasil", satu "Sudah digunakan" |
| 14 | Petugas membuka pemindai acara yang tidak ditugaskan | 404 |
| 15 | Pelanggan membuka `/portal`, `/portal/pengguna`, `/portal/pembayaran` | 404, 404, 404 |
| 16 | Penyelenggara mengubah acara milik penyelenggara lain / membuka pengguna / pembayaran | 404 / 404 / 404 |
| 17 | Petugas membuka `/portal/acara`, `/portal/laporan` | 404, 404 |
| 18 | Admin membuka checkout | 404 (pemesanan hanya untuk pelanggan) |
| 19 | Pelanggan lain membuka pesanan atau e-ticket Budi | 404, 404 |
| 20 | Penyelenggara mengirim acara dengan `status=terbit` | Tersimpan sebagai `review` |
| 21 | Form acara dengan nama "Ab" dan field kosong | "Nama acara minimal 5 karakter.", "Pilih kategori acara.", dan pesan field lain |
| 22 | Berkas PHP diunggah sebagai poster dengan tipe `image/png` | "Poster harus berupa gambar." |
| 23 | Admin menerbitkan acara tanpa kategori tiket; setelah tiket ditambah | "Acara belum punya kategori tiket, jadi belum bisa diterbitkan." / terbit, halaman publik 200 |
| 24 | Penyelenggara mencoba menerbitkan sendiri lewat route review | 404 |
| 25 | Hapus acara yang sudah punya pesanan | "Malam Akustik Kampus sudah punya pesanan, jadi diarsipkan, bukan dihapus." |
| 26 | Verifikasi manual dua kali | Pertama: "Pembayaran ... diverifikasi. E-ticket sudah terbit.", verifikator Admin Ticketin. Kedua: "Pesanan ini tidak sedang menunggu pembayaran." |
| 27 | Lupa sandi untuk email terdaftar dan tidak terdaftar | Pesan sama persis |
| 28 | Reset sandi lalu tautan dipakai lagi | "Kata sandi diperbarui."; tautan kedua kali diarahkan ke halaman lupa sandi; login dengan sandi baru berhasil |
| 29 | 6 kali login salah dalam semenit | "Terlalu banyak percobaan. Coba lagi dalam 4 detik." |
| 30 | 51 halaman GET dibuka per role (tamu 10, pelanggan 5, admin 24, penyelenggara 7, petugas 5) | 200 untuk role yang berhak, PDF dan CSV laporan terunduh, log aplikasi tanpa error |

## Kesimpulan

1. Service layer membuat aturan bisnis cukup ditulis sekali. Pelunasan yang sama dipakai webhook, verifikasi manual, tombol sandbox, pesanan gratis, dan seeder, jadi tidak ada jalur yang lupa menerbitkan e-ticket atau memindahkan stok.
2. Kuota tiket yang dibagi menjadi `dipesan` dan `terjual`, ditambah penguncian `FOR UPDATE`, mencegah overselling. Uji dua pemesanan bersamaan untuk dua tiket terakhir hanya menghasilkan satu pesanan.
3. Webhook tanpa session tetap aman karena keasliannya dibuktikan dengan HMAC. Signature yang mencakup event_id, pencatatan setiap callback, dan penanganan callback berulang membuat pembayaran tidak bisa dipalsukan maupun diproses dua kali.
4. Update atomik dengan syarat `status = 'valid'` menyerahkan keputusan check-in ke database, sehingga satu tiket tetap hanya bisa dipakai sekali walaupun dipindai dua petugas bersamaan.
5. Pembatasan akses dua lapis (role di route group, kepemilikan data di `lingkup()`) membuat penyelenggara dan petugas hanya melihat datanya sendiri. Halaman yang tidak berhak dibuka dijawab 404.
6. Satu sumber data untuk laporan memastikan angka di halaman, CSV, dan PDF selalu sama.

## Hasil (Foto)

### A. Pengunjung

**Gambar 1.** Beranda: pencarian, kategori, acara paling banyak dipesan, acara terdekat
![Beranda](./img/w14-01-beranda.png)

**Gambar 2.** Jelajahi acara dengan filter di samping
![Katalog](./img/w14-02-katalog.png)

**Gambar 3.** "Hanya acara gratis" dicentang, filter aktif tampil sebagai chip
![Filter gratis](./img/w14-03-filter-gratis.png)

**Gambar 4.** Pencarian "jazz"
![Pencarian](./img/w14-04-pencarian.png)

**Gambar 5.** Detail acara: deskripsi, jadwal, lokasi, syarat, dan panel tiket
![Detail acara](./img/w14-05-detail-acara.png)

**Gambar 6.** Memilih 2 tiket VIP, total dihitung otomatis
![Pilih tiket](./img/w14-06-pilih-tiket.png)

**Gambar 7.** Pesan Sekarang tanpa login: diarahkan ke halaman masuk
![Wajib masuk](./img/w14-07-wajib-masuk.png)

**Gambar 8.** Registrasi dengan email yang sudah terdaftar
![Validasi daftar](./img/w14-08-daftar-validasi.png)

**Gambar 9.** Registrasi berhasil, langsung kembali ke checkout tiket yang tadi dipilih
![Kembali ke checkout](./img/w14-09-daftar-kembali-ke-checkout.png)

**Gambar 10.** Lupa kata sandi (tautan ditampilkan karena mode pengembangan)
![Lupa sandi](./img/w14-10-lupa-sandi.png)

### B. Pelanggan

**Gambar 11.** Checkout: data pemesan, nama peserta, metode pembayaran, ringkasan tagihan
![Checkout](./img/w14-11-checkout.png)

**Gambar 12.** Menunggu pembayaran Virtual Account BCA dengan hitung mundur
![Menunggu VA](./img/w14-12-menunggu-va.png)

**Gambar 13.** Menunggu pembayaran QRIS
![Menunggu QRIS](./img/w14-13-menunggu-qris.png)

**Gambar 14.** Pembayaran berhasil, e-ticket terbit untuk setiap peserta
![Pembayaran berhasil](./img/w14-14-pembayaran-berhasil.png)

**Gambar 15.** Bukti transaksi (PDF)
![Bukti transaksi](./img/w14-15-bukti-transaksi-pdf.png)

**Gambar 16.** Tiket Saya: acara mendatang dan yang sudah lewat
![Tiket saya](./img/w14-16-tiket-saya.png)

**Gambar 17.** Detail e-ticket dengan QR Code
![Detail e-ticket](./img/w14-17-detail-eticket.png)

**Gambar 18.** E-ticket (PDF)
![E-ticket PDF](./img/w14-18-eticket-pdf.png)

**Gambar 19.** Riwayat pesanan
![Riwayat pesanan](./img/w14-19-riwayat-pesanan.png)

**Gambar 20.** Profil dan ganti kata sandi
![Profil](./img/w14-20-profil.png)

**Gambar 21.** Pelanggan membuka `/portal`: 404
![Pelanggan 404](./img/w14-21-pelanggan-404.png)

### C. Penyelenggara

**Gambar 22.** Dashboard penyelenggara, hanya acara miliknya
![Dashboard penyelenggara](./img/w14-30-org-dashboard.png)

**Gambar 23.** Acara saya
![Acara saya](./img/w14-31-org-acara-saya.png)

**Gambar 24.** Validasi form acara
![Validasi acara](./img/w14-32-org-validasi-acara.png)

**Gambar 25.** Form acara dengan pratinjau poster; status hanya draf atau kirim untuk review
![Form acara](./img/w14-33-org-form-acara.png)

**Gambar 26.** Setelah acara dibuat, langsung diarahkan ke kategori tiket
![Tiket kosong](./img/w14-34-org-tiket-kosong.png)

**Gambar 27.** Form kategori tiket
![Form tiket](./img/w14-35-org-form-tiket.png)

**Gambar 28.** Daftar kategori tiket dengan ringkasan kuota, terjual, direservasi, tersedia
![Kategori tiket](./img/w14-36-org-kategori-tiket.png)

**Gambar 29.** Acara baru berstatus menunggu review
![Acara review](./img/w14-37-org-acara-review.png)

**Gambar 30.** Pesanan untuk acara milik penyelenggara
![Pesanan penyelenggara](./img/w14-38-org-pesanan.png)

**Gambar 31.** Laporan acara milik penyelenggara
![Laporan penyelenggara](./img/w14-39-org-laporan.png)

**Gambar 32.** Penyelenggara membuka menu Pengguna: 404
![Penyelenggara 404](./img/w14-40-org-404.png)

### D. Super Admin

**Gambar 33.** Dashboard admin
![Dashboard admin](./img/w14-50-admin-dashboard.png)

**Gambar 34.** Acara yang menunggu review
![Acara review](./img/w14-51-admin-acara-review.png)

**Gambar 35.** Acara diterbitkan
![Terbitkan](./img/w14-52-admin-terbitkan.png)

**Gambar 36.** Semua acara
![Daftar acara](./img/w14-53-admin-daftar-acara.png)

**Gambar 37.** Acara baru tampil di halaman publik
![Acara publik](./img/w14-54-acara-baru-publik.png)

**Gambar 38.** Kategori acara
![Kategori](./img/w14-55-admin-kategori.png)

**Gambar 39.** Pengguna dan penugasan petugas
![Pengguna](./img/w14-56-admin-pengguna.png)

**Gambar 40.** Menugaskan petugas ke beberapa acara
![Tugaskan petugas](./img/w14-57-admin-tugaskan-petugas.png)

**Gambar 41.** Semua pesanan
![Pesanan admin](./img/w14-58-admin-pesanan.png)

**Gambar 42.** Pembayaran dan sumber verifikasinya (webhook, manual, otomatis)
![Pembayaran](./img/w14-59-admin-pembayaran.png)

**Gambar 43.** Pembayaran QRIS yang masih menunggu, siap diverifikasi manual
![Verifikasi manual](./img/w14-60-admin-verifikasi-manual.png)

**Gambar 44.** Verifikasi manual berhasil
![Verifikasi berhasil](./img/w14-61-admin-verifikasi-berhasil.png)

**Gambar 45.** Log callback payment gateway beserta status signature
![Log webhook](./img/w14-62-admin-log-webhook.png)

**Gambar 46.** E-ticket dan peserta
![E-ticket peserta](./img/w14-63-admin-eticket-peserta.png)

**Gambar 47.** Laporan pendapatan per acara
![Laporan](./img/w14-64-admin-laporan.png)

**Gambar 48.** Laporan kehadiran peserta
![Laporan kehadiran](./img/w14-65-admin-laporan-kehadiran.png)

**Gambar 49.** Ekspor PDF laporan pendapatan
![PDF pendapatan](./img/w14-66-laporan-pendapatan-pdf.png)

**Gambar 50.** Ekspor PDF laporan kehadiran
![PDF kehadiran](./img/w14-67-laporan-kehadiran-pdf.png)

**Gambar 51.** Pengaturan
![Pengaturan](./img/w14-68-admin-pengaturan.png)

**Gambar 52.** Log aktivitas
![Log aktivitas](./img/w14-69-admin-log-aktivitas.png)

### E. Petugas Tiket

**Gambar 53.** Dashboard petugas: acara yang ditugaskan
![Dashboard petugas](./img/w14-70-petugas-dashboard.png)

**Gambar 54.** Halaman check-in
![Check-in](./img/w14-71-checkin.png)

**Gambar 55.** E-ticket Budi dipindai: berhasil
![Check-in berhasil](./img/w14-72-checkin-berhasil.png)

**Gambar 56.** Tiket yang sama dipindai lagi: sudah digunakan
![Sudah digunakan](./img/w14-73-checkin-sudah-digunakan.png)

**Gambar 57.** Kode yang tidak dikenal: tidak valid
![Tidak valid](./img/w14-74-checkin-tidak-valid.png)

**Gambar 58.** Petugas membuka manajemen acara: 404
![Petugas 404](./img/w14-75-petugas-404.png)

### F. Tampilan HP

**Gambar 59.** Beranda di HP
![Beranda mobile](./img/w14-80-beranda-mobile.png)

**Gambar 60.** E-ticket di HP
![E-ticket mobile](./img/w14-81-eticket-mobile.png)

**Gambar 61.** Pemindai check-in di HP
![Check-in mobile](./img/w14-82-checkin-mobile.png)
