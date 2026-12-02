<?php

namespace App\Libraries;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Render view menjadi PDF dengan Dompdf. */
class Pdf
{
    public static function dariView(string $view, array $data, string $kertas = 'A4', string $arah = 'portrait'): string
    {
        $opsi = new Options();
        $opsi->set('defaultFont', 'DejaVu Sans');
        $opsi->set('isRemoteEnabled', false); // gambar hanya dari data URI, tidak mengambil URL luar
        $opsi->set('chroot', FCPATH);

        $pdf = new Dompdf($opsi);
        $pdf->loadHtml(view($view, $data));
        $pdf->setPaper($kertas, $arah);
        $pdf->render();

        return $pdf->output();
    }

    /** Berkas gambar lokal sebagai data URI, untuk poster di PDF. */
    public static function gambar(?string $path): ?string
    {
        if (! $path || ! is_file($path)) {
            return null;
        }

        return 'data:' . mime_content_type($path) . ';base64,' . base64_encode(file_get_contents($path));
    }
}
