<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use App\Models\PmbGelombang;
use App\Models\PmbPendaftar;
use App\Models\Prodi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PendaftaranController extends Controller
{
    public function create()
    {
        if (PmbPendaftar::where('user_id', Auth::id())->exists()) {
            return redirect()->route('pmb.dashboard')
                ->with('error', 'Anda sudah mengirim pendaftaran PMB.');
        }

        $gelombang = PmbGelombang::activeRegistration();
        if (! $gelombang) {
            return redirect()->route('pmb.dashboard')
                ->with('error', 'Pendaftaran PMB belum dibuka atau periode pendaftaran sudah ditutup.');
        }

        $prodi = Prodi::all();

        return view('pmb.pendaftaran.create', compact(
            'prodi',
            'gelombang'
        ));
    }

    public function store(Request $request)
    {
        if (PmbPendaftar::where('user_id', Auth::id())->exists()) {
            return redirect()->route('pmb.dashboard')
                ->with('error', 'Anda sudah mengirim pendaftaran PMB.');
        }

        $gelombang = PmbGelombang::activeRegistration();
        if (! $gelombang) {
            return redirect()->route('pmb.dashboard')
                ->with('error', 'Pendaftaran PMB belum dibuka atau periode pendaftaran sudah ditutup.');
        }

        $data = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'nik' => 'nullable|string|max:32',
            'nisn' => 'nullable|string|max:32',
            'tempat_lahir' => 'nullable|string|max:120',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:L,P',
            'alamat' => 'nullable|string|max:1000',
            'no_hp' => 'nullable|string|max:32',
            'email' => 'required|email|max:255',
            'sekolah_asal' => 'nullable|string|max:255',
            'jurusan_sekolah' => 'nullable|string|max:255',
            'tahun_lulus' => 'nullable|digits:4',
            'prodi_pilihan_1' => 'required|exists:prodi,id',
            'prodi_pilihan_2' => 'nullable|different:prodi_pilihan_1|exists:prodi,id',
        ]);

        PmbPendaftar::create($data + [
            'user_id' => Auth::id(),
            'gelombang_id' => $gelombang->id,
            'tahun_akademik_id' => $gelombang->tahun_akademik_id,
            'biaya_spp_semester' => $gelombang->biaya_spp_semester,
            'no_pendaftaran' => 'PMB'.date('YmdHis'),
            'status' => 'submit',
        ]);

        return redirect()->route('pmb.dashboard')
            ->with('success', 'Pendaftaran Berhasil');
    }
}
