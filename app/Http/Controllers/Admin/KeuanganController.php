<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\PembayaranSemester;
use App\Models\PmbSppPayment;
use App\Models\TahunAkademik;
use App\Services\PmbAdmissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KeuanganController extends Controller
{
    public function index(Request $request)
    {
        $query = PembayaranSemester::with(['mahasiswa.user', 'mahasiswa.prodi', 'tahunAkademik', 'verifier']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('mahasiswa', function ($q) use ($search) {
                $q->where('nim', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%"));
            });
        }

        $pembayaran = $query->latest()->paginate(config('siakad.pagination', 15))->withQueryString();
        $mahasiswa = Mahasiswa::with(['user', 'prodi'])->orderBy('nim')->get();
        $tahunAkademik = TahunAkademik::orderBy('tahun', 'desc')
            ->orderBy('semester', 'desc')
            ->get();
        $pembayaranSppPmb = PmbSppPayment::with(['pendaftar.user', 'pendaftar.prodi1', 'verifier'])
            ->latest()
            ->paginate(config('siakad.pagination', 15), ['*'], 'spp_page');

        return view('admin.keuangan.index', compact('pembayaran', 'pembayaranSppPmb', 'mahasiswa', 'tahunAkademik'));
    }

    public function storeSaldo(Request $request)
    {
        $validated = $request->validate([
            'mahasiswa_id' => 'required|exists:mahasiswa,id',
            'tahun_akademik_id' => 'nullable|exists:tahun_akademik,id',
            'nominal' => 'required|numeric|min:1',
            'bukti_transfer' => 'required|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $path = $request->file('bukti_transfer')->store('bukti-transfer-semester/admin', 'public');

        DB::transaction(function () use ($validated, $path) {
            $mahasiswa = Mahasiswa::whereKey($validated['mahasiswa_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $pembayaran = PembayaranSemester::create([
                'mahasiswa_id' => $mahasiswa->id,
                'tahun_akademik_id' => $validated['tahun_akademik_id'] ?? null,
                'nominal' => $validated['nominal'],
                'bukti_transfer' => $path,
                'status' => 'approved',
                'catatan' => $validated['catatan'] ?? 'Input saldo oleh admin keuangan.',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            $mahasiswa->increment('saldo', (float) $pembayaran->nominal);
        });

        return back()->with('success', 'Saldo mahasiswa berhasil ditambahkan dan bukti transfer tersimpan.');
    }

    public function approve(PembayaranSemester $pembayaran)
    {
        if (! $pembayaran->isPending()) {
            return back()->with('error', 'Pembayaran ini sudah diproses.');
        }

        DB::transaction(function () use ($pembayaran) {
            $mahasiswa = $pembayaran->mahasiswa()->lockForUpdate()->firstOrFail();
            $mahasiswa->increment('saldo', (float) $pembayaran->nominal);

            $pembayaran->update([
                'status' => 'approved',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'catatan' => null,
            ]);
        });

        return back()->with('success', 'Pembayaran disetujui dan saldo mahasiswa berhasil ditambahkan.');
    }

    public function reject(Request $request, PembayaranSemester $pembayaran)
    {
        if (! $pembayaran->isPending()) {
            return back()->with('error', 'Pembayaran ini sudah diproses.');
        }

        $validated = $request->validate([
            'catatan' => 'required|string|max:1000',
        ]);

        $pembayaran->update([
            'status' => 'rejected',
            'catatan' => $validated['catatan'],
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        return back()->with('success', 'Pembayaran ditolak.');
    }

    public function updateBiayaSemester(Request $request, Mahasiswa $mahasiswa)
    {
        $validated = $request->validate([
            'biaya_semester' => 'required|numeric|min:0',
        ]);

        $mahasiswa->update([
            'biaya_semester' => $validated['biaya_semester'],
        ]);

        return back()->with('success', 'Biaya semester mahasiswa berhasil diperbarui.');
    }

    public function showBukti(PembayaranSemester $pembayaran)
    {
        abort_unless($pembayaran->bukti_transfer, 404);
        abort_unless(Storage::disk('public')->exists($pembayaran->bukti_transfer), 404);

        return response()->file(Storage::disk('public')->path($pembayaran->bukti_transfer));
    }

    public function showBuktiSppPmb(PmbSppPayment $pembayaran)
    {
        abort_unless(Storage::disk('public')->exists($pembayaran->bukti_transfer), 404);

        return response()->file(Storage::disk('public')->path($pembayaran->bukti_transfer));
    }

    public function approveSppPmb(PmbSppPayment $pembayaran, PmbAdmissionService $admissionService)
    {
        abort_unless($pembayaran->status === 'pending', 422, 'Pembayaran sudah diproses.');

        DB::transaction(function () use ($pembayaran, $admissionService) {
            $payment = PmbSppPayment::whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();
            abort_unless($payment->status === 'pending', 422, 'Pembayaran sudah diproses.');

            $pendaftar = $payment->pendaftar()->lockForUpdate()->firstOrFail();
            abort_unless($pendaftar->status === 'lulus', 422, 'Peserta belum dinyatakan lulus atau sudah menjadi mahasiswa.');
            abort_unless((float) $payment->nominal === (float) $pendaftar->biaya_spp_semester, 422, 'Nominal pembayaran tidak sesuai tarif SPP.');

            $admissionService->admit($pendaftar);
            $payment->update([
                'status' => 'approved',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'catatan' => null,
            ]);
        });

        return back()->with('success', 'SPP semester 1 disetujui. Calon mahasiswa telah diaktifkan menjadi mahasiswa.');
    }

    public function rejectSppPmb(Request $request, PmbSppPayment $pembayaran)
    {
        abort_unless($pembayaran->status === 'pending', 422, 'Pembayaran sudah diproses.');
        $validated = $request->validate(['catatan' => 'required|string|max:1000']);
        $pembayaran->update([
            'status' => 'rejected',
            'catatan' => $validated['catatan'],
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        return back()->with('success', 'Bukti SPP semester 1 ditolak dan peserta dapat mengunggah ulang.');
    }
}
