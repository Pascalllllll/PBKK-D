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
