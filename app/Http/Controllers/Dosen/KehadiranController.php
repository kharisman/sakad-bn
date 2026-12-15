<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\KehadiranDosen;
use App\Models\Kelas;
use App\Models\Pertemuan;
use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class KehadiranController extends Controller
{
    public function index(Request $request)
    {
        $dosen = Auth::user()->dosen;
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $pendingCheckout = KehadiranDosen::where('dosen_id', $dosen->id)
            ->whereNull('jam_keluar')
            ->latest('tanggal')
            ->latest('jam_masuk')
            ->first();

        // Stats bulan ini
        $stats = KehadiranDosen::where('dosen_id', $dosen->id)
            ->byMonth($year, $month)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // Riwayat
        $riwayat = KehadiranDosen::where('dosen_id', $dosen->id)
            ->byMonth($year, $month)
            ->with(['kelas.mataKuliah', 'pertemuan', 'ruangan'])
            ->orderBy('tanggal', 'desc')
            ->orderByDesc('jam_masuk')
            ->get();

        $kelasList = Kelas::with(['mataKuliah.prodi', 'tahunAkademik', 'jadwal'])
            ->where('dosen_id', $dosen->id)
            ->whereHas('tahunAkademik', fn ($query) => $query->where('is_active', true))
            ->orderBy('nama_kelas')
            ->get()
            ->sortBy(fn ($kelas) => ($kelas->mataKuliah->nama_mk ?? '').' '.$kelas->nama_kelas)
            ->values();

        $ruanganList = Ruangan::active()
            ->orderBy('kode_ruangan')
            ->get();

        return view('dosen.kehadiran.index', compact('dosen', 'pendingCheckout', 'stats', 'riwayat', 'month', 'year', 'ruanganList', 'kelasList'));
    }

    public function store(Request $request)
    {
        $dosen = Auth::user()->dosen;
        $today = now();

        $validated = $request->validate([
            'status' => 'required|in:'.implode(',', array_keys(KehadiranDosen::getStatusList())),
            'keterangan' => 'nullable|string|max:1000',
        ]);

        if (KehadiranDosen::where('dosen_id', $dosen->id)->whereNull('jam_keluar')->exists()) {
            throw ValidationException::withMessages([
                'checkin' => 'Selesaikan absensi keluar yang masih terbuka sebelum melakukan absensi masuk baru.',
            ]);
        }

        KehadiranDosen::create([
            'dosen_id' => $dosen->id,
            'tanggal' => $today->toDateString(),
            'jam_masuk' => $today->format('H:i:s'),
            'status' => $validated['status'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Kehadiran berhasil dicatat');
    }

    public function checkout(Request $request, KehadiranDosen $kehadiran)
    {
        $dosen = Auth::user()->dosen;
        if ($kehadiran->dosen_id !== $dosen->id) {
            abort(403);
        }

        if ($kehadiran->jam_keluar) {
            throw ValidationException::withMessages(['checkout' => 'Kehadiran ini sudah melakukan check-out.']);
        }

        $validated = $request->validate([
            'kelas_id' => 'required|exists:kelas,id',
            'is_kelas_pengganti' => 'required|boolean',
            'pertemuan_ke' => 'required|integer|min:1|max:16',
            'ruangan_id' => 'required|exists:ruangan,id',
            'keterangan' => 'required|string|max:1000',
        ]);

        $now = now();
        $kelas = Kelas::with(['mataKuliah.prodi', 'jadwal'])
            ->where('dosen_id', $dosen->id)
            ->findOrFail($validated['kelas_id']);

        $ruangan = Ruangan::active()->findOrFail($validated['ruangan_id']);

        $jadwal = $kelas->jadwal->sortBy('id')->first();
        $pertemuan = $jadwal
            ? Pertemuan::where('jadwal_kuliah_id', $jadwal->id)
                ->where('pertemuan_ke', $validated['pertemuan_ke'])
                ->first()
            : null;

        $kehadiran->update([
            'jam_keluar' => $now->format('H:i:s'),
            'kelas_id' => $kelas->id,
            'jadwal_kuliah_id' => $jadwal?->id,
            'pertemuan_id' => $pertemuan?->id,
            'pertemuan_ke' => (int) $validated['pertemuan_ke'],
            'is_kelas_pengganti' => (bool) $validated['is_kelas_pengganti'],
            'ruangan_id' => $ruangan->id,
            'keterangan' => $validated['keterangan'],
        ]);

        return redirect()->back()->with('success', 'Checkout berhasil');
    }
}
