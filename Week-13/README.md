# Week 13 - Pengenalan Laravel: Hello World, Route, Controller, dan View

**Nama**: Hosea Felix Sanjaya  
**NRP**: 5025241177  
**Kelas**: PBKK D

| | |
| :-- | :-- |
| Kode | folder [`hello-world/`](./hello-world) (Laravel 13.45, PHP 8.5) |
| Menjalankan | [`run.sh`](./run.sh) (Docker image `composer:2`, PHP dan Composer tidak perlu dipasang) |
| Pengujian | `php artisan test` (PHPUnit, 8 test) |

## Soal: Laravel Hello World

Latihan minggu ini adalah membuat halaman web pertama dengan Laravel. Isinya sederhana, tetapi sudah mencakup tiga bagian dasar Laravel: router, controller, dan view.

| No | Kebutuhan | Penerapan |
| :-: | :-- | :-- |
| 1 | Membuat project | `laravel new hello-world` dengan Laravel Installer |
| 2 | View Hello World | `resources/views/hello.blade.php`, ditampilkan di `/` |
| 3 | Route langsung ke teks | `/halo` dengan closure, tanpa controller dan view |
| 4 | Route ke controller | `/halo-juga` memanggil `SiteController::haloJuga()` yang mengembalikan view |
| 5 | Mengirim data ke view | `/halo/{nama}`: parameter URL diteruskan controller ke view Blade |
| 6 | Pengujian | Feature test untuk semua halaman, termasuk escaping dan 404 |

## Pendahuluan

Laravel adalah framework PHP berpola MVC, sama seperti CodeIgniter 4 yang dipakai di Week 09 sampai 12. Alur sebuah request di Laravel:

```
Browser ── GET /halo-juga
      ▼
public/index.php ── bootstrap aplikasi
      ▼
Router (routes/web.php) ── mencocokkan URL dengan route yang terdaftar
      │
      ├── /halo        → closure, langsung mengembalikan string
      └── /halo-juga   → SiteController::haloJuga()
                              ▼
                        view('site.halo_juga') → resources/views/site/halo_juga.blade.php
                              ▼
                        Blade dikompilasi menjadi PHP biasa, lalu dirender menjadi HTML
      ▼
Response HTML ke browser
```

Beberapa padanan dengan CodeIgniter 4 dari minggu-minggu sebelumnya:

| | CodeIgniter 4 | Laravel |
| :-- | :-- | :-- |
| Membuat project | `composer create-project codeigniter4/appstarter` | `laravel new` atau `composer create-project laravel/laravel` |
| File route | `app/Config/Routes.php` | `routes/web.php` |
| Route ke controller | `$routes->get('halo', 'Site::halo')` | `Route::get('/halo', [SiteController::class, 'halo'])` |
| Parameter route | `(:segment)` | `{nama}` |
| Lokasi view | `app/Views/site/halo.php` | `resources/views/site/halo.blade.php` |
| Memanggil view | `view('site/halo', $data)` | `view('site.halo', $data)` (titik sebagai pemisah folder) |
| Menampilkan variabel aman | `<?= esc($nama) ?>` | `{{ $nama }}` (otomatis di-escape) |
| CLI | `php spark` | `php artisan` |
| Server pengembangan | `php spark serve` | `php artisan serve` |

## Struktur Project

Hanya file yang dibuat atau diubah yang ditampilkan. Sisanya adalah kerangka bawaan Laravel.

```
Week-13/
├── README.md
├── run.sh                                     # serve | test | routes | stop
├── img/                                       # screenshot hasil
└── hello-world/
    ├── app/Http/Controllers/SiteController.php    # BARU: haloJuga(), haloNama()
    ├── resources/views/
    │   ├── hello.blade.php                        # BARU: Hello World
    │   └── site/
    │       ├── halo_juga.blade.php                # BARU
    │       └── halo_nama.blade.php                # BARU: menampilkan {{ $nama }}
    ├── routes/web.php                             # DIUBAH: empat route
    └── tests/Feature/HaloTest.php                 # BARU: 6 test
```

View untuk `SiteController` dikumpulkan di folder `site/`, jadi satu controller punya satu folder view.

## Bagian 1: Membuat Project

### 1. Instalasi

PHP dan Composer tidak terpasang langsung di komputer, jadi semua perintah dijalankan di dalam container `composer:2` (PHP 8.5). Laravel Installer dipasang lewat Composer, lalu project dibuat dengan `laravel new`:

```bash
cd Week-13
docker run --rm --network host -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer \
  -v "$PWD":/app -w /app composer:2 sh -c '
    composer global require laravel/installer
    /tmp/composer/vendor/bin/laravel new hello-world --no-interaction --database=sqlite --no-boost'
```

```
Laravel Installer 5.33.0
   INFO  Preparing database.
      Creating migration table ..................................... 243.83ms DONE
   INFO  Running migrations.
      0001_01_01_000000_create_users_table .........................  13.57ms DONE
      0001_01_01_000001_create_cache_table ..........................  8.34ms DONE
      0001_01_01_000002_create_jobs_table ..........................  15.04ms DONE

 ┌ Application ready ───────────────────────────────────────────┐
```

- `--no-interaction` melewati pertanyaan starter kit dan pilihan database. Latihan ini tidak memakai starter kit.
- `--database=sqlite` cukup untuk latihan ini karena belum ada tabel yang dipakai. SQLite tidak membutuhkan server database terpisah.

```bash
php artisan --version
# Laravel Framework 13.45.0
```

### 2. Menjalankan

```bash
./run.sh          # Laravel -> http://localhost:8093
./run.sh test     # php artisan test
./run.sh routes   # php artisan route:list --except-vendor
./run.sh stop
```

Di dalam `run.sh`, server dijalankan dengan `php artisan serve` di container. `--host=0.0.0.0` diperlukan supaya server di dalam container bisa diakses dari luar, dan port 8000 di container dipetakan ke 8093 di komputer agar tidak bentrok dengan project minggu sebelumnya (8090-8092):

```bash
docker run -d --name pbkk13-laravel -p "127.0.0.1:8093:8000" composer:2 \
  php artisan serve --host=0.0.0.0 --port=8000
```

Kalau folder `vendor`, `.env`, atau file SQLite belum ada (misalnya setelah clone dari GitHub, karena ketiganya tidak ikut ter-commit), `run.sh` menjalankan `composer install`, `php artisan key:generate`, dan `php artisan migrate` lebih dulu.

### 3. Kendala dan Solusi

| Kendala | Penyebab | Solusi |
| :-- | :-- | :-- |
| `curl error 28 ... Resolving timed out` saat `composer global require` | DNS di jaringan bawaan Docker tidak bisa menjangkau internet | Container dijalankan dengan `--network host` |
| Test escaping dengan `<b>tebal</b>` mendapat 404 | Garis miring pada `</b>` membuat URL menjadi dua segmen, padahal `{nama}` hanya menerima satu segmen | Contoh diganti `<img src=x onerror=alert(1)>`, yang tidak memakai garis miring dan sekaligus contoh XSS yang lebih nyata |

## Bagian 2: Route

`routes/web.php`:

```php
<?php

use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// Halaman utama: langsung mengembalikan view hello.blade.php
Route::get('/', function () {
    return view('hello');
});

// Closure yang langsung mengembalikan teks, tanpa controller dan tanpa view
Route::get('/halo', function () {
    return 'Halo, bro';
});

// Dipetakan ke method di SiteController, yang memanggil view site/halo_juga
Route::get('/halo-juga', [SiteController::class, 'haloJuga']);

// Route berparameter: {nama} dikirim ke method haloNama($nama)
Route::get('/halo/{nama}', [SiteController::class, 'haloNama']);
```

- **Closure** cocok untuk halaman yang sangat sederhana. String yang dikembalikan langsung menjadi isi response dengan `Content-Type: text/html`.
- **`[SiteController::class, 'haloJuga']`** adalah cara Laravel versi baru menunjuk method controller. Penulisan lama `'SiteController@haloJuga'` masih bisa dipakai, tetapi bentuk array lebih aman karena salah ketik nama kelas langsung terdeteksi oleh editor.
- **`{nama}`** menangkap satu segmen URL dan diteruskan ke parameter method dengan urutan yang sama.
- Route di Laravel didaftarkan satu per satu. URL tidak otomatis mengikuti nama controller seperti auto routing di CodeIgniter.

Hasil `php artisan route:list --except-vendor`:

```
  GET|HEAD       / .......................................... routes/web.php:7
  GET|HEAD       halo ...................................... routes/web.php:12
  GET|HEAD       halo-juga ........................... SiteController@haloJuga
  GET|HEAD       halo/{nama} ......................... SiteController@haloNama

                                                            Showing [4] routes
```

## Bagian 3: Controller

`app/Http/Controllers/SiteController.php` (kerangka kosongnya juga bisa dibuat dengan `php artisan make:controller SiteController`):

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class SiteController extends Controller
{
    /** Controller hanya memilih view; tag HTML ditulis di view. */
    public function haloJuga(): View
    {
        return view('site.halo_juga');
    }

    /** Parameter {nama} dari URL diteruskan ke view sebagai variabel $nama. */
    public function haloNama(string $nama): View
    {
        return view('site.halo_nama', ['nama' => $nama]);
    }
}
```

Controller tidak menulis HTML sama sekali. Tugasnya hanya menentukan view mana yang ditampilkan dan data apa yang dikirim. `view('site.halo_juga')` merujuk ke `resources/views/site/halo_juga.blade.php`; titik dipakai sebagai pemisah folder.

## Bagian 4: View

### 1. `hello.blade.php`

```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Hello</title>
</head>
<body>
    <h1>Hello World!</h1>
</body>
</html>
```

### 2. `site/halo_juga.blade.php`

```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Halo Juga</title>
</head>
<body>
    halo juga, bro
</body>
</html>
```

Berbeda dengan `/halo` yang hanya mengirim teks polos, halaman ini berisi dokumen HTML lengkap (`html`, `head`, `title`, `body`). Hasilnya terlihat saat sumber halaman dibuka (Gambar 4).

### 3. `site/halo_nama.blade.php`

```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Halo {{ $nama }}</title>
</head>
<body>
    {{-- {{ }} meng-escape isi variabel, jadi tag HTML dari URL tampil sebagai teks --}}
    <h1>Halo, {{ $nama }}!</h1>
    <p>Nama ini diambil dari URL dan dikirim controller ke view.</p>
</body>
</html>
```

- `{{ $nama }}` dikompilasi Blade menjadi `<?php echo e($nama); ?>`. Fungsi `e()` menjalankan `htmlspecialchars`, jadi isi dari URL tidak bisa menyisipkan tag HTML atau script. Ini setara dengan `esc()` di CodeIgniter, bedanya di Blade escaping terjadi otomatis.
- `{{-- ... --}}` adalah komentar Blade. Berbeda dengan komentar HTML `<!-- -->`, komentar ini tidak ikut terkirim ke browser.
- Kalau memang perlu menampilkan HTML mentah, Blade menyediakan `{!! $isi !!}`. Sintaks itu tidak dipakai di sini karena isinya berasal dari pengguna.

## Bagian 5: Pengujian Otomatis

`tests/Feature/HaloTest.php`:

```php
class HaloTest extends TestCase
{
    public function test_halaman_utama_menampilkan_hello_world(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('hello')
            ->assertSee('<h1>Hello World!</h1>', false);
    }

    public function test_halo_mengembalikan_teks_dari_closure(): void
    {
        $this->get('/halo')
            ->assertOk()
            ->assertContent('Halo, bro');
    }

    public function test_halo_juga_memakai_view_dengan_html_lengkap(): void
    {
        $this->get('/halo-juga')
            ->assertOk()
            ->assertViewIs('site.halo_juga')
            ->assertSee('halo juga, bro')
            ->assertSee('<html', false)
            ->assertSee('</body>', false);
    }

    public function test_halo_nama_meneruskan_parameter_ke_view(): void
    {
        $this->get('/halo/Hosea')
            ->assertOk()
            ->assertViewIs('site.halo_nama')
            ->assertViewHas('nama', 'Hosea')
            ->assertSee('Halo, Hosea!');
    }

    public function test_tag_html_di_parameter_di_escape(): void
    {
        $this->get('/halo/' . rawurlencode('<img src=x onerror=alert(1)>'))
            ->assertOk()
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<img src=x', false);
    }

    public function test_url_yang_tidak_terdaftar_menghasilkan_404(): void
    {
        $this->get('/tidak-ada')->assertNotFound();
    }
}
```

- Feature test mengirim request palsu ke aplikasi tanpa perlu menjalankan server.
- `assertContent()` membandingkan seluruh isi response, sehingga test `/halo` memastikan closure benar-benar hanya mengirim teks.
- `assertViewIs()` dan `assertViewHas()` memeriksa view dan data yang dipakai controller, bukan hanya teks yang tampil.
- Argumen `false` pada `assertSee()` membuat teks dicari apa adanya. Tanpa `false`, Laravel meng-escape teks yang dicari lebih dulu.

```
   PASS  Tests\Feature\HaloTest
  ✓ halaman utama menampilkan hello world                                0.01s
  ✓ halo mengembalikan teks dari closure                                 0.01s
  ✓ halo juga memakai view dengan html lengkap                           0.01s
  ✓ halo nama meneruskan parameter ke view                               0.01s
  ✓ tag html di parameter di escape                                      0.01s
  ✓ url yang tidak terdaftar menghasilkan 404                            0.01s

  Tests:    8 passed (20 assertions)
```

Dua test lain (`Tests\Unit\ExampleTest` dan `Tests\Feature\ExampleTest`) adalah bawaan Laravel.

## Alur Data

Request `GET /halo/Hosea`:

| # | Lapisan | Yang terjadi |
| :-: | :-- | :-- |
| 1 | `public/index.php` | Request masuk, aplikasi Laravel di-bootstrap |
| 2 | Router | `halo/{nama}` cocok, `nama = "Hosea"` |
| 3 | `SiteController::haloNama("Hosea")` | Mengembalikan `view('site.halo_nama', ['nama' => 'Hosea'])` |
| 4 | Blade | `halo_nama.blade.php` dikompilasi ke `storage/framework/views/`, `{{ $nama }}` menjadi `e($nama)` |
| 5 | Response | HTML `<h1>Halo, Hosea!</h1>` dengan status 200 |

Untuk `GET /tidak-ada`, Router tidak menemukan route yang cocok dan Laravel langsung mengembalikan halaman 404 bawaan tanpa memanggil controller.

## Tanggung Jawab Tiap File

| File | Tanggung jawab |
| :-- | :-- |
| `routes/web.php` | Memetakan URL ke closure atau method controller |
| `app/Http/Controllers/SiteController.php` | Memilih view dan menyiapkan data untuknya |
| `resources/views/hello.blade.php` | Halaman Hello World |
| `resources/views/site/halo_juga.blade.php` | Halaman dengan HTML lengkap |
| `resources/views/site/halo_nama.blade.php` | Menampilkan nama dari URL dengan escaping |
| `tests/Feature/HaloTest.php` | Memastikan setiap route memberi response yang benar |
| `run.sh` | Menjalankan server, test, dan daftar route lewat Docker |

## Pengujian

Selain dengan `php artisan test`, setiap halaman dibuka lewat browser dan `curl` saat server berjalan:

| Request | Status | Hasil |
| :-- | :-: | :-- |
| `GET /` | 200 | Judul "Hello World!" |
| `GET /halo` | 200 | Teks `Halo, bro` tanpa tag HTML |
| `GET /halo-juga` | 200 | "halo juga, bro" di dalam dokumen HTML lengkap |
| `GET /halo/Hosea` | 200 | "Halo, Hosea!" |
| `GET /halo/<img src=x onerror=alert(1)>` | 200 | Tag tampil sebagai teks, script tidak berjalan |
| `GET /tidak-ada` | 404 | Halaman 404 bawaan Laravel |

## Kesimpulan

1. Laravel memisahkan tiga hal dengan jelas: router memetakan URL, controller memilih view dan datanya, dan view menyimpan tampilan HTML.
2. Closure di file route cukup untuk halaman yang sangat sederhana. Begitu halaman butuh HTML lengkap atau data, controller dan view membuat kodenya lebih rapi.
3. Konsepnya sama dengan CodeIgniter 4 dari minggu-minggu sebelumnya. Yang berbeda terutama nama file, sintaks route, dan Blade yang meng-escape variabel secara otomatis.
4. Feature test memeriksa response tanpa membuka browser, termasuk hal yang sulit dicek dengan mata, seperti view yang dipakai dan apakah input berbahaya sudah di-escape.
5. Model dan database belum dipakai. Keduanya menjadi langkah berikutnya untuk melengkapi pola MVC.

## Hasil (Foto)

**Gambar 1.** `/`: view `hello.blade.php`
![Hello World](./img/w13-01-hello-world.png)

**Gambar 2.** `/halo`: teks dari closure
![Halo](./img/w13-02-halo.png)

**Gambar 3.** `/halo-juga`: view dari `SiteController`
![Halo juga](./img/w13-03-halo-juga.png)

**Gambar 4.** Sumber halaman `/halo-juga`: dokumen HTML lengkap
![Source halo juga](./img/w13-04-source-halo-juga.png)

**Gambar 5.** `/halo/Hosea`: parameter URL dikirim ke view
![Halo nama](./img/w13-05-halo-nama.png)

**Gambar 6.** `/halo/<img src=x onerror=alert(1)>`: tag tampil sebagai teks, tidak dijalankan
![Halo XSS](./img/w13-06-halo-xss.png)

**Gambar 7.** URL yang tidak terdaftar: 404
![404](./img/w13-07-404.png)

**Gambar 8.** Hasil `php artisan test`
![Artisan test](./img/w13-08-artisan-test.png)

**Gambar 9.** Hasil `php artisan route:list --except-vendor`
![Route list](./img/w13-09-route-list.png)
