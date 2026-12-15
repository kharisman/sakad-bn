<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\PmbGelombang;
use App\Models\PmbPendaftar;
use Illuminate\Support\Facades\Auth;

class DashboardPmbController extends Controller
{
    public function index()
    {
        $pendaftar = PmbPendaftar::with([
            'prodi1',
            'prodi2',
            'tahunAkademik',
            'gelombang',
            'berkas',
            'pembayaran',
            'seleksi',
        ])->where('user_id', Auth::id())->first();

        $gelombangAktif = PmbGelombang::activeRegistration();

        return view('pmb.dashboard', compact('pendaftar', 'gelombangAktif'));
    }
}
