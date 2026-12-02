<?php

if (! function_exists('user')) {
    /** Data user yang login (id, nama, email, role), atau satu kolomnya. */
    function user(?string $key = null): mixed
    {
        $u = session('user') ?? [];

        return $key === null ? $u : ($u[$key] ?? null);
    }
}

if (! function_exists('punya_role')) {
    function punya_role(string ...$role): bool
    {
        return in_array(user('role'), $role, true);
    }
}

if (! function_exists('halaman_awal')) {
    function halaman_awal(?string $role): string
    {
        return match ($role) {
            'admin', 'penyelenggara' => url_to('portal'),
            'petugas'                => url_to('portal.checkin'),
            default                  => url_to('beranda'),
        };
    }
}

if (! function_exists('pengaturan')) {
    function pengaturan(string $kunci): string
    {
        return model(\App\Models\PengaturanModel::class)->nilai($kunci);
    }
}

if (! function_exists('rupiah')) {
    function rupiah(int|string|null $n, bool $gratis = false): string
    {
        return $gratis && (int) $n === 0 ? 'Gratis' : 'Rp' . number_format((int) $n, 0, ',', '.');
    }
}

if (! function_exists('tanggal')) {
    /** 2026-12-12 -> Sab, 12 Des 2026. $jam menambahkan jam bila nilainya datetime. */
    function tanggal(?string $waktu, bool $hari = true, bool $jam = false): string
    {
        if (! $waktu) {
            return '-';
        }
        $t     = strtotime($waktu);
        $nHari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return ($hari ? $nHari[(int) date('w', $t)] . ', ' : '') . date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t)
            . ($jam ? ', ' . date('H.i', $t) : '');
    }
}

if (! function_exists('jam')) {
    function jam(?string $mulai, ?string $selesai = null): string
    {
        $f = static fn ($j) => str_replace(':', '.', substr((string) $j, 0, 5));

        return $f($mulai) . ($selesai ? '–' . $f($selesai) : '') . ' WIB';
    }
}

if (! function_exists('poster_url')) {
    function poster_url(?string $poster): string
    {
        return $poster ? base_url('uploads/poster/' . $poster) : base_url('img/poster-kosong.svg');
    }
}

if (! function_exists('badge')) {
    /** Badge status untuk acara, pesanan, pembayaran, dan e-ticket. */
    function badge(string $status): string
    {
        [$label, $warna] = [
            'draf' => ['Draf', 'secondary'], 'review' => ['Menunggu review', 'warning'], 'terbit' => ['Terbit', 'success'], 'arsip' => ['Arsip', 'dark'],
            'menunggu' => ['Menunggu pembayaran', 'warning'], 'lunas' => ['Lunas', 'success'], 'kedaluwarsa' => ['Kedaluwarsa', 'secondary'], 'batal' => ['Dibatalkan', 'danger'],
            'valid' => ['Valid', 'success'], 'terpakai' => ['Sudah dipakai', 'secondary'],
            'buka' => ['Dijual', 'success'], 'belum' => ['Belum dibuka', 'info'], 'berakhir' => ['Penjualan berakhir', 'secondary'], 'habis' => ['Habis', 'danger'], 'nonaktif' => ['Dihentikan', 'secondary'],
        ][$status] ?? [ucfirst($status), 'light'];

        return '<span class="badge text-bg-' . $warna . '">' . esc($label) . '</span>';
    }
}

if (! function_exists('invalid')) {
    function invalid(string $field): string
    {
        return isset(session('errors')[$field]) ? ' is-invalid' : '';
    }
}

if (! function_exists('field_error')) {
    function field_error(string $field): string
    {
        $e = session('errors')[$field] ?? null;

        return $e ? '<div class="invalid-feedback">' . esc($e) . '</div>' : '';
    }
}

if (! function_exists('menu_aktif')) {
    function menu_aktif(string $awalan, bool $persis = false): string
    {
        $path = '/' . trim(service('request')->getUri()->getPath(), '/');

        return ($persis ? $path === $awalan : str_starts_with($path, $awalan)) ? ' active' : '';
    }
}

if (! function_exists('catat_aktivitas')) {
    /** Audit aktivitas penting: login, perubahan acara, verifikasi pembayaran, ... */
    function catat_aktivitas(string $aktivitas, string $keterangan, ?int $userId = null): void
    {
        model(\App\Models\LogAktivitasModel::class)->insert([
            'user_id'    => $userId ?? user('id'),
            'aktivitas'  => $aktivitas,
            'keterangan' => mb_substr($keterangan, 0, 255),
            'ip'         => is_cli() ? null : service('request')->getIPAddress(),
        ]);
    }
}
