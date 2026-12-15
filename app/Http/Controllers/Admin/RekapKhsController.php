<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\TahunAkademik;
use App\Services\AkademikCalculationService;
use Illuminate\Http\Request;

class RekapKhsController extends Controller
{
    public function __construct(private readonly AkademikCalculationService $calculationService)
    {
    }

    public function index(Request $request)
    {
        $tahunAkademikList = TahunAkademik::orderByDesc('tahun')
            ->orderByDesc('semester')
            ->get();

        $activeTahunAkademik = $tahunAkademikList->firstWhere('is_active', true) ?? $tahunAkademikList->first();
        $tahunAkademikId = (int) $request->get('tahun_akademik_id', $activeTahunAkademik?->id);

        $query = Mahasiswa::with(['user', 'prodi'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->get('search');
                $q->where(function ($inner) use ($search) {
                    $inner->where('nim', 'like', "%{$search}%")
                        ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->whereHas('nilai', function ($q) use ($tahunAkademikId) {
                $q->whereHas('kelas.krsDetail.krs', fn($krs) => $krs->where('tahun_akademik_id', $tahunAkademikId));
            })
            ->orderBy('nim');

        $mahasiswaList = $query->paginate(config('siakad.pagination', 15))->withQueryString();

        $rekap = $mahasiswaList->getCollection()->map(function (Mahasiswa $mahasiswa) use ($tahunAkademikId) {
            $ips = $this->calculationService->calculateIPS($mahasiswa, $tahunAkademikId);
            $ipk = $this->calculationService->calculateIPK($mahasiswa);

            return [
                'mahasiswa' => $mahasiswa,
                'ips' => $ips['ips'] ?? 0,
                'sks_semester' => $ips['total_sks'] ?? 0,
                'ipk' => $ipk['ips'] ?? 0,
                'total_sks' => $ipk['total_sks'] ?? 0,
            ];
        });

        return view('admin.rekap-khs.index', compact(
            'tahunAkademikList',
            'tahunAkademikId',
            'mahasiswaList',
            'rekap'
        ));
    }
}
