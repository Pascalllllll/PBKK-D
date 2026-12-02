<?php

namespace App\Database\Seeds;

use App\Models\AcaraModel;
use App\Models\KategoriAcaraModel;
use App\Models\PembayaranModel;
use App\Models\PengaturanModel;
use App\Models\TiketModel;
use App\Models\UserModel;
use App\Services\CheckinService;
use App\Services\PembayaranService;
use App\Services\PemesananService;
use CodeIgniter\Database\Seeder;

/**
 * Data contoh. Pesanan dibuat lewat service yang sama dengan aplikasi, jadi stok,
 * pembayaran, e-ticket, log webhook, dan check-in konsisten. Tanggal acara dihitung
 * relatif terhadap hari ini supaya katalog selalu berisi acara mendatang.
 */
class TicketinSeeder extends Seeder
{
    private const FONT = ROOTPATH . 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf';

    public function run()
    {
        helper('app');
        model(PengaturanModel::class)->simpan(PengaturanModel::BAWAAN);

        $users = model(UserModel::class)->skipValidation(true);
        $buatUser = static fn ($nama, $email, $role, $telp = null) => $users->insert(['nama' => $nama, 'email' => $email, 'telepon' => $telp, 'password' => 'demo1234', 'role' => $role]);
        $buatUser('Admin Ticketin', 'admin@ticketin.test', 'admin');
        $hima    = $buatUser('HIMA Informatika', 'himaskom@ticketin.test', 'penyelenggara', '081211112222');
        $kreasi  = $buatUser('Kreasi Musik Surabaya', 'kreasi@ticketin.test', 'penyelenggara', '081233334444');
        $rizky   = $buatUser('Rizky Pratama', 'petugas@ticketin.test', 'petugas', '081255556666');
        $nadia   = $buatUser('Nadia Putri', 'petugas2@ticketin.test', 'petugas');
        $budi    = $buatUser('Budi Santoso', 'budi@mail.test', 'pelanggan', '081234567890');
        $sari    = $buatUser('Sari Wulandari', 'sari@mail.test', 'pelanggan', '082233445566');
        $andi    = $buatUser('Andi Pratama', 'andi@mail.test', 'pelanggan', '085711223344');

        $kat = [];
        foreach ([
            'Seminar & Workshop' => 'mic', 'Konser & Musik' => 'music-note-beamed', 'Pendidikan' => 'mortarboard',
            'Festival & Pameran' => 'balloon', 'Komunitas' => 'people', 'Olahraga' => 'trophy',
        ] as $nama => $ikon) {
            $kat[$nama] = model(KategoriAcaraModel::class)->insert(['nama' => $nama, 'slug' => url_title($nama, '-', true), 'ikon' => $ikon]);
        }

        $hari = static fn (int $n) => date('Y-m-d', strtotime("{$n} days"));
        $acara = [];
        // [kunci, penyelenggara, kategori, nama, hari dari sekarang, jam mulai, jam selesai, tempat, kota, status, warna poster, tiket[]]
        foreach ([
            ['akustik', $kreasi, 'Konser & Musik', 'Malam Akustik Kampus', 10, '19:00', '22:00', 'Amphitheater ITS', 'Surabaya', 'terbit', [49, 46, 129],
                [['Festival', 'Berdiri, area depan panggung', 75000, 200, 5], ['VIP', 'Kursi baris depan + merchandise', 150000, 40, 4]]],
            ['ci4', $hima, 'Seminar & Workshop', 'Workshop CodeIgniter 4 dari Nol', 6, '09:00', '15:00', 'Lab Pemrograman Teknik Informatika', 'Surabaya', 'terbit', [15, 118, 110],
                [['Umum', 'Termasuk makan siang dan sertifikat', 50000, 60, 3], ['Mahasiswa', 'Wajib menunjukkan KTM saat masuk', 35000, 40, 1]]],
            ['jazz', $kreasi, 'Konser & Musik', 'Jazz di Taman Kota', 20, '18:30', '22:30', 'Taman Merbabu', 'Malang', 'terbit', [120, 53, 15],
                [['Early Bird', 'Harga khusus, terbatas', 120000, 50, 4], ['Reguler', null, 180000, 150, 4]]],
            ['karier', $hima, 'Pendidikan', 'Seminar Karier IT 2027', 25, '13:00', '16:00', 'Auditorium Kampus Salemba', 'Jakarta', 'terbit', [30, 64, 175],
                [['Gratis', 'Kuota terbatas, daftar dulu', 0, 300, 2]]],
            ['kuliner', $kreasi, 'Festival & Pameran', 'Festival Kuliner Nusantara', 14, '10:00', '21:00', 'Lapangan Grand City', 'Surabaya', 'terbit', [190, 24, 93],
                [['Tiket Masuk', 'Berlaku satu hari', 25000, 500, 10]]],
            ['seni', $hima, 'Festival & Pameran', 'Pameran Seni Digital', 35, '10:00', '20:00', 'Galeri Soemardja', 'Bandung', 'terbit', [109, 40, 217],
                [['Reguler', null, 40000, 120, 5]]],
            ['funrun', $hima, 'Olahraga', 'Fun Run 5K Kampus', 40, '06:00', '09:00', 'Gerbang Utama ITS', 'Surabaya', 'terbit', [180, 83, 9],
                [['Peserta', 'Termasuk jersey dan medali', 85000, 12, 2]]],
            ['pantai', $kreasi, 'Komunitas', 'Bersih Pantai Kenjeran', 8, '07:00', '11:00', 'Pantai Kenjeran Lama', 'Surabaya', 'terbit', [3, 105, 161],
                [['Relawan', 'Gratis, sarung tangan disediakan', 0, 80, 3]]],
            ['debat', $hima, 'Pendidikan', 'Kompetisi Debat Mahasiswa', 30, '08:00', '17:00', 'Gedung Research Center', 'Surabaya', 'review', [87, 83, 78],
                [['Penonton', null, 20000, 100, 4]]],
            ['uiux', $hima, 'Seminar & Workshop', 'Workshop UI/UX untuk Pemula', 45, '09:00', '12:00', 'Coworking Space Ciputra', 'Surabaya', 'draf', [219, 39, 119], []],
            ['amal', $kreasi, 'Konser & Musik', 'Konser Amal Akhir Tahun', 3, '19:00', '22:00', 'Balai Pemuda', 'Surabaya', 'terbit', [153, 27, 27],
                [['Reguler', null, 60000, 150, 5]]],
        ] as [$k, $org, $kategori, $nama, $offset, $mulai, $selesai, $tempat, $kota, $status, $warna, $tiket]) {
            $id = model(AcaraModel::class)->skipValidation(true)->insert([
                'penyelenggara_id' => $org, 'kategori_id' => $kat[$kategori], 'nama' => $nama, 'slug' => url_title($nama, '-', true),
                'deskripsi' => $this->deskripsi($nama, $kategori), 'syarat' => "Tiket yang sudah dibeli tidak dapat dikembalikan.\nSatu e-ticket berlaku untuk satu orang dan hanya bisa dipindai sekali.\nDatang paling lambat 30 menit sebelum acara dimulai.",
                'poster' => $this->poster($nama, $kategori, $hari($offset), $kota, $warna),
                'tanggal' => $hari($offset), 'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'tempat' => $tempat, 'kota' => $kota, 'status' => $status,
            ]);
            $acara[$k] = ['id' => $id];
            foreach ($tiket as [$tn, $td, $harga, $kuota, $maks]) {
                $acara[$k]['tiket'][$tn] = model(TiketModel::class)->insert([
                    'acara_id' => $id, 'nama' => $tn, 'deskripsi' => $td, 'harga' => $harga, 'kuota' => $kuota, 'maks_per_pesanan' => $maks,
                    'mulai_jual' => date('Y-m-d H:i:s', strtotime('-30 days')),
                ]);
            }
        }
        // Tiket mahasiswa workshop baru dibuka 2 hari lagi (contoh status "belum dibuka")
        $this->db->table('tiket')->where('id', $acara['ci4']['tiket']['Mahasiswa'])->update(['mulai_jual' => date('Y-m-d 08:00:00', strtotime('+2 days'))]);

        foreach ([$acara['akustik']['id'], $acara['amal']['id'], $acara['ci4']['id']] as $a) {
            $this->db->table('petugas_acara')->insert(['acara_id' => $a, 'petugas_id' => $rizky]);
        }
        $this->db->table('petugas_acara')->insert(['acara_id' => $acara['kuliner']['id'], 'petugas_id' => $nadia]);

        // ---------- Pesanan ----------
        $layanan = new PemesananService();
        $bayar   = new PembayaranService();
        $pelanggan = [$budi => ['Budi Santoso', 'budi@mail.test', '081234567890'], $sari => ['Sari Wulandari', 'sari@mail.test', '082233445566'], $andi => ['Andi Pratama', 'andi@mail.test', '085711223344']];
        $teman = ['Dimas Ardiansyah', 'Rina Kusuma', 'Fajar Nugroho', 'Ayu Lestari', 'Bagas Wicaksono', 'Citra Maharani', 'Yoga Saputra', 'Maya Anggraini', 'Hendra Gunawan', 'Lia Rahmawati'];
        $pesan = function (int $user, string $acaraKey, array $jumlah, string $metode, int $hariLalu, string $jam, string $akhir = 'lunas') use ($layanan, $bayar, $acara, $pelanggan, $teman) {
            $a       = model(AcaraModel::class)->find($acara[$acaraKey]['id']);
            $j       = [];
            foreach ($jumlah as $tn => $q) {
                $j[$acara[$acaraKey]['tiket'][$tn]] = $q;
            }
            [$nama, $email, $telp] = $pelanggan[$user];
            $peserta = array_merge([$nama], array_slice($teman, random_int(0, 4), array_sum($j) - 1));
            $p       = $layanan->buat($user, $a, $j, ['nama' => $nama, 'email' => $email, 'telepon' => $telp], $peserta, $metode);
            $waktu   = date('Y-m-d', strtotime("-{$hariLalu} days")) . " {$jam}";

            $b = model(PembayaranModel::class)->where('pemesanan_id', $p['id'])->first();
            if ($akhir === 'lunas' && $b['status'] === 'menunggu') { // pesanan gratis sudah lunas saat dibuat
                $bayar->terimaNotifikasi(PembayaranService::payloadSandbox($b), '103.10.66.12');
            } elseif ($akhir === 'kedaluwarsa') {
                $this->db->table('pemesanan')->where('id', $p['id'])->update(['kedaluwarsa_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);
                $layanan->kedaluwarsakan();
            }
            if ($akhir !== 'menunggu') {
                // Waktu dibuat dan dilunasi disesuaikan supaya grafik dan laporan tersebar beberapa hari
                $lunas = date('Y-m-d H:i:s', strtotime($waktu) + 600);
                $this->db->table('pemesanan')->where('id', $p['id'])->update(['created_at' => $waktu, 'updated_at' => $lunas, 'kedaluwarsa_at' => date('Y-m-d H:i:s', strtotime($waktu) + 900)]
                    + ($akhir === 'lunas' ? ['lunas_at' => $lunas] : []));
                $this->db->query('UPDATE pembayaran SET created_at = ?, lunas_at = IF(status = "lunas", ?, NULL) WHERE pemesanan_id = ?', [$waktu, $lunas, $p['id']]);
                $this->db->query('UPDATE log_pembayaran l JOIN pembayaran b ON b.id = l.pembayaran_id SET l.created_at = ? WHERE b.pemesanan_id = ?', [$lunas, $p['id']]);
            }

            return $p;
        };

        $pesan($budi, 'akustik', ['VIP' => 2], 'va_bca', 9, '20:15:00');
        $pesan($sari, 'akustik', ['Festival' => 3], 'qris', 7, '12:40:00');
        $pesan($andi, 'akustik', ['Festival' => 1], 'va_mandiri', 2, '09:05:00');
        $pesan($budi, 'ci4', ['Umum' => 1], 'va_bni', 12, '10:30:00');
        $pesan($andi, 'ci4', ['Umum' => 2], 'qris', 4, '16:20:00');
        $pesan($sari, 'jazz', ['Early Bird' => 2], 'va_bca', 11, '19:00:00');
        $pesan($budi, 'jazz', ['Reguler' => 1], 'qris', 1, '21:45:00');
        $pesan($andi, 'karier', ['Gratis' => 2], 'gratis', 5, '08:10:00');
        $pesan($sari, 'kuliner', ['Tiket Masuk' => 4], 'va_mandiri', 3, '11:30:00');
        $pesan($budi, 'funrun', ['Peserta' => 2], 'va_bca', 6, '07:15:00');
        $pesan($sari, 'funrun', ['Peserta' => 2], 'va_bni', 6, '08:00:00');
        $pesan($andi, 'funrun', ['Peserta' => 2], 'qris', 5, '13:00:00');
        $pesan($budi, 'funrun', ['Peserta' => 2], 'va_bca', 2, '18:30:00');
        $pesan($sari, 'funrun', ['Peserta' => 2], 'qris', 1, '10:10:00');
        $pesan($budi, 'pantai', ['Relawan' => 1], 'gratis', 3, '14:00:00');
        $pesan($budi, 'amal', ['Reguler' => 2], 'va_bca', 13, '19:30:00');
        $pesan($sari, 'amal', ['Reguler' => 3], 'qris', 10, '15:00:00');
        $pesan($andi, 'amal', ['Reguler' => 1], 'va_bni', 8, '12:00:00');
        $pesan($andi, 'kuliner', ['Tiket Masuk' => 2], 'va_bca', 1, '22:00:00', 'kedaluwarsa');
        $pesan($sari, 'seni', ['Reguler' => 2], 'qris', 0, '08:00:00', 'menunggu');

        // Early Bird jazz sudah tidak dijual (contoh status "penjualan berakhir")
        $this->db->table('tiket')->where('id', $acara['jazz']['tiket']['Early Bird'])->update(['akhir_jual' => date('Y-m-d 23:59:59', strtotime('-3 days'))]);

        // Konser amal sudah berlangsung: sebagian penonton check-in
        $this->db->table('acara')->where('id', $acara['amal']['id'])->update(['tanggal' => date('Y-m-d', strtotime('-2 days'))]);
        $checkin = new CheckinService();
        $tiketAmal = $this->db->query('SELECT e.token_qr FROM e_tiket e JOIN pemesanan_item i ON i.id = e.pemesanan_item_id JOIN pemesanan p ON p.id = i.pemesanan_id WHERE p.acara_id = ? ORDER BY e.id', [$acara['amal']['id']])->getResultArray();
        foreach (array_slice($tiketAmal, 0, 5) as $t) {
            $checkin->pindai((int) $acara['amal']['id'], $rizky, $t['token_qr']);
        }
        $checkin->pindai((int) $acara['amal']['id'], $rizky, $tiketAmal[0]['token_qr']); // dipindai ulang
        $checkin->pindai((int) $acara['amal']['id'], $rizky, 'ETK-PALS-U123');
        $this->db->query('UPDATE check_in SET created_at = DATE_SUB(DATE_ADD(?, INTERVAL 19 HOUR), INTERVAL (100 - id) MINUTE) WHERE acara_id = ?', [date('Y-m-d', strtotime('-2 days')), $acara['amal']['id']]);
        $this->db->query('UPDATE e_tiket e JOIN check_in c ON c.e_tiket_id = e.id AND c.hasil = "berhasil" SET e.dipakai_at = c.created_at');

        $this->db->table('log_aktivitas')->truncate();
    }

    private function deskripsi(string $nama, string $kategori): string
    {
        return match ($kategori) {
            'Konser & Musik'     => "{$nama} menghadirkan musisi lokal dalam suasana yang hangat dan dekat dengan penonton. Ada sesi request lagu di akhir acara.\n\nPintu dibuka satu jam sebelum acara. Tersedia area makanan dan minuman.",
            'Seminar & Workshop' => "{$nama} adalah sesi praktik langsung dengan pemateri yang berpengalaman di industri. Peserta membawa laptop sendiri dan mengerjakan proyek kecil sampai selesai.\n\nMateri dan rekaman dibagikan setelah acara.",
            'Pendidikan'         => "{$nama} mempertemukan mahasiswa dengan praktisi dan perekrut dari berbagai perusahaan teknologi. Ada sesi tanya jawab dan review CV.",
            'Festival & Pameran' => "{$nama} berlangsung sepanjang hari dengan puluhan stan, pertunjukan, dan area foto. Cocok dikunjungi bersama keluarga dan teman.",
            'Komunitas'          => "{$nama} adalah kegiatan sukarela bersama komunitas setempat. Peserta mendapat kaos dan konsumsi ringan.",
            default              => "{$nama} terbuka untuk umum. Peserta mendapat perlengkapan acara dan medali bagi yang menyelesaikan rute.",
        };
    }

    /** Poster 16:9 digambar dengan GD: gradasi warna, lingkaran dekorasi, judul, tanggal, kota. */
    private function poster(string $judul, string $kategori, string $tanggal, string $kota, array $rgb): string
    {
        [$w, $h] = [1280, 720];
        $img = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            imageline($img, 0, $y, $w, $y, imagecolorallocate($img, (int) ($rgb[0] * (1 - .45 * $t)), (int) ($rgb[1] * (1 - .45 * $t)), (int) ($rgb[2] * (1 - .45 * $t))));
        }
        $terang = imagecolorallocatealpha($img, 255, 255, 255, 105);
        imagefilledellipse($img, 1080, 140, 560, 560, $terang);
        imagefilledellipse($img, 1180, 560, 300, 300, $terang);
        $putih = imagecolorallocate($img, 255, 255, 255);
        $kuning = imagecolorallocate($img, 253, 224, 71);

        imagettftext($img, 26, 0, 80, 130, $kuning, self::FONT, mb_strtoupper($kategori));
        $baris = explode("\n", wordwrap($judul, 18, "\n"));
        foreach ($baris as $i => $b) {
            imagettftext($img, 68, 0, 76, 250 + $i * 90, $putih, self::FONT, $b);
        }
        imagettftext($img, 30, 0, 80, 640, $putih, self::FONT, tanggal($tanggal, false) . '  ·  ' . $kota);

        $file = bin2hex(random_bytes(16)) . '.jpg';
        imagejpeg($img, FCPATH . 'uploads/poster/' . $file, 85);
        imagedestroy($img);

        return $file;
    }
}
