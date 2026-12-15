<?php

namespace App\Http\Controllers\Admin\Pmb;

use App\Http\Controllers\Controller;
use App\Models\PmbBerkas;
use App\Models\PmbPembayaran;
use App\Models\PmbPendaftar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminPmbController extends Controller
{
    public function index(Request $request)
    {
        $query = PmbPendaftar::with(['tahunAkademik', 'gelombang', 'prodi1', 'pembayaran', 'seleksi'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where(function ($builder) use ($request) {
                $builder->where('nama_lengkap', 'like', "%{$request->search}%")
                    ->orWhere('no_pendaftaran', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $pendaftar = $query->paginate(15)->withQueryString();

        return view('admin.pmb.index', compact('pendaftar'));
    }

    public function show(PmbPendaftar $pendaftar)
    {
        $pendaftar->load([
            'user',
            'prodi1',
            'prodi2',
            'tahunAkademik',
            'gelombang',
            'berkas',
            'pembayaran',
            'seleksi',
        ]);

        return view('admin.pmb.show', compact('pendaftar'));
    }

    public function updateStatus(Request $request, PmbPendaftar $pendaftar)
    {
        abort_if($pendaftar->status === 'registrasi_ulang', 422, 'Peserta sudah diaktifkan menjadi mahasiswa oleh Admin Keuangan.');

        $data = $request->validate([
            'status' => 'required|in:draft,submit,verifikasi,lulus,tidak_lulus',
        ]);

        DB::transaction(function () use ($data, $pendaftar) {
            $pendaftar->update($data);
        });

        return back()->with('success', 'Status pendaftar berhasil diperbarui.');
    }

    public function updateBerkas(Request $request, PmbBerkas $berkas)
    {
        $data = $request->validate([
            'status_verifikasi' => 'required|in:pending,valid,ditolak',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $berkas->update($data);

        return back()->with('success', 'Status berkas berhasil diperbarui.');
    }

    public function showBerkas(PmbBerkas $berkas)
    {
        abort_unless(Storage::disk('public')->exists($berkas->file_path), 404);

        return Storage::disk('public')->response($berkas->file_path);
    }

    public function updatePembayaran(Request $request, PmbPembayaran $pembayaran)
    {
        $data = $request->validate([
            'status' => 'required|in:pending,valid,ditolak',
        ]);

        $pembayaran->update($data + ['verified_by' => Auth::id()]);

        return back()->with('success', 'Status pembayaran berhasil diperbarui.');
    }

    public function showBuktiPembayaran(PmbPembayaran $pembayaran)
    {
        abort_unless($pembayaran->bukti_bayar, 404);
        abort_unless(Storage::disk('public')->exists($pembayaran->bukti_bayar), 404);

        return Storage::disk('public')->response($pembayaran->bukti_bayar);
    }

    public function storeSeleksi(Request $request, PmbPendaftar $pendaftar)
    {
        abort_if($pendaftar->status === 'registrasi_ulang', 422, 'Peserta sudah diaktifkan menjadi mahasiswa oleh Admin Keuangan.');

        $data = $request->validate([
            'nilai_ujian' => 'nullable|numeric|min:0|max:100',
            'hasil' => 'required|in:lulus,cadangan,tidak_lulus',
            'catatan' => 'nullable|string|max:1000',
            'tanggal_pengumuman' => 'required|date',
        ]);

        DB::transaction(function () use ($data, $pendaftar) {
            $pendaftar->seleksi()->updateOrCreate(
                ['pendaftar_id' => $pendaftar->id],
                $data
            );

            $status = $data['hasil'] === 'lulus' ? 'lulus' : 'tidak_lulus';

            $pendaftar->update([
                'status' => $status,
            ]);
        });

        return back()->with('success', 'Hasil seleksi berhasil disimpan.');
    }
}
