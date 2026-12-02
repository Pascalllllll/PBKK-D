<?php

namespace App\Controllers\Portal;

use App\Libraries\Pdf;
use App\Services\LaporanService;

class Laporan extends PortalController
{
    public function index(): string
    {
        [$jenis, $f] = $this->filter();
        $svc = new LaporanService();

        return view('portal/laporan', [
            'title'   => 'Laporan',
            'lap'     => $svc->susun($jenis, $f, $this->lingkup()),
            'ringkas' => $svc->susun('pendapatan', $f, $this->lingkup()),
            'jenis'   => $jenis,
            'acara'   => $this->pilihanAcara(),
        ]);
    }

    /** ?format=csv atau ?format=pdf, dengan filter yang sama seperti halaman. */
    public function unduh()
    {
        [$jenis, $f] = $this->filter();
        $lap  = (new LaporanService())->susun($jenis, $f, $this->lingkup());
        $nama = "laporan-{$jenis}-{$f['dari']}-{$f['sampai']}";

        if ($this->request->getGet('format') === 'pdf') {
            $lap['rows'] = array_slice($lap['rows'], 0, 1000); // batas aman memori Dompdf; data lengkap ada di CSV
            $pdf = Pdf::dariView('pdf/laporan', ['lap' => $lap, 'acaraNama' => $this->pilihanAcara()[$f['acara']] ?? 'Semua acara'], 'A4', 'landscape');

            return $this->response->setContentType('application/pdf')->setHeader('Content-Disposition', "attachment; filename=\"{$nama}.pdf\"")->setBody($pdf);
        }

        return $this->response->download("{$nama}.csv", (new LaporanService())->csv($lap))->setContentType('text/csv; charset=utf-8');
    }

    private function filter(): array
    {
        $jenis = (string) $this->request->getGet('jenis');
        $jenis = isset(LaporanService::JENIS[$jenis]) ? $jenis : 'pendapatan';
        $valid = static fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null;
        $f     = [
            'dari'   => $valid($this->request->getGet('dari')) ?? date('Y-m-d', strtotime('-29 days')),
            'sampai' => $valid($this->request->getGet('sampai')) ?? date('Y-m-d'),
            'acara'  => (int) $this->request->getGet('acara'),
        ];

        return [$jenis, $f];
    }
}
