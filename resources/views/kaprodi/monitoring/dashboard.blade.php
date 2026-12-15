<x-app-layout>
    <x-slot name="header">
        Dashboard Monitoring Prodi
    </x-slot>

    <div class="mb-6">
        <h2 class="text-xl font-bold text-siakad-dark dark:text-white">{{ $prodi->nama }}</h2>
        <p class="text-sm text-siakad-secondary dark:text-gray-400">Ringkasan data akademik untuk monitoring program studi.</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-8">
        @foreach([
            ['label' => 'Mahasiswa', 'value' => $stats['mahasiswa']],
            ['label' => 'Aktif', 'value' => $stats['mahasiswa_aktif']],
            ['label' => 'Dosen', 'value' => $stats['dosen']],
            ['label' => 'Mata Kuliah', 'value' => $stats['mata_kuliah']],
            ['label' => 'Kurikulum', 'value' => $stats['kurikulum']],
            ['label' => 'Kelas Aktif', 'value' => $stats['kelas']],
        ] as $stat)
        <div class="card-saas p-5 dark:bg-gray-800">
            <p class="text-2xl font-bold text-siakad-dark dark:text-white">{{ $stat['value'] }}</p>
            <p class="text-xs text-siakad-secondary dark:text-gray-400 mt-1">{{ $stat['label'] }}</p>
        </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <div class="card-saas p-6 dark:bg-gray-800">
            <h3 class="font-semibold text-siakad-dark dark:text-white mb-4">Mahasiswa per Angkatan</h3>
            <div class="space-y-3">
                @forelse($mahasiswaByAngkatan as $row)
                <div class="flex items-center justify-between">
                    <span class="text-sm text-siakad-secondary dark:text-gray-400">{{ $row->angkatan }}</span>
                    <span class="text-sm font-semibold text-siakad-dark dark:text-white">{{ $row->total }}</span>
                </div>
                @empty
                <p class="text-sm text-siakad-secondary dark:text-gray-400">Belum ada data mahasiswa.</p>
                @endforelse
            </div>
        </div>

        <div class="card-saas p-6 dark:bg-gray-800">
            <h3 class="font-semibold text-siakad-dark dark:text-white mb-4">Kurikulum Aktif</h3>
            @if($kurikulumAktif)
            <p class="text-lg font-bold text-siakad-dark dark:text-white">{{ $kurikulumAktif->nama }}</p>
            <p class="text-sm text-siakad-secondary dark:text-gray-400">{{ $kurikulumAktif->kode }} • {{ $kurikulumAktif->tahun_mulai }}{{ $kurikulumAktif->tahun_selesai ? ' - '.$kurikulumAktif->tahun_selesai : '' }}</p>
            <p class="text-sm text-siakad-secondary dark:text-gray-400 mt-3">{{ $kurikulumAktif->mata_kuliah_count }} mata kuliah terhubung</p>
            @else
            <p class="text-sm text-siakad-secondary dark:text-gray-400">Belum ada kurikulum aktif.</p>
            @endif
        </div>

        <div class="card-saas p-6 dark:bg-gray-800">
            <h3 class="font-semibold text-siakad-dark dark:text-white mb-4">Tahun Akademik</h3>
            <p class="text-lg font-bold text-siakad-dark dark:text-white">{{ $activeYear?->display_name ?? '-' }}</p>
            <p class="text-sm text-siakad-secondary dark:text-gray-400">Digunakan untuk menghitung kelas aktif pada ringkasan.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <div class="card-saas overflow-hidden dark:bg-gray-800">
            <div class="px-6 py-4 border-b border-siakad-light dark:border-gray-700 flex items-center justify-between">
                <h3 class="font-semibold text-siakad-dark dark:text-white">Dosen Prodi</h3>
                <a href="{{ route('kaprodi.monitoring.dosen') }}" class="text-sm font-medium text-siakad-primary dark:text-blue-400">Lihat semua</a>
            </div>
            <div class="divide-y divide-siakad-light dark:divide-gray-700">
                @forelse($dosenList->take(8) as $dosen)
                <div class="px-6 py-4 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-semibold text-siakad-dark dark:text-white">{{ $dosen->user->name ?? '-' }}</p>
                        <p class="text-xs text-siakad-secondary dark:text-gray-400">{{ $dosen->nidn ?? '-' }}</p>
                    </div>
                    <div class="text-right text-xs text-siakad-secondary dark:text-gray-400">
                        <p>{{ $dosen->kelas_count }} kelas</p>
                        <p>{{ $dosen->mahasiswa_bimbingan_count }} PA</p>
                    </div>
                </div>
                @empty
                <p class="px-6 py-8 text-sm text-siakad-secondary dark:text-gray-400">Belum ada dosen.</p>
                @endforelse
            </div>
        </div>

        <div class="card-saas overflow-hidden dark:bg-gray-800">
            <div class="px-6 py-4 border-b border-siakad-light dark:border-gray-700 flex items-center justify-between">
                <h3 class="font-semibold text-siakad-dark dark:text-white">Kelas Terbaru</h3>
                <a href="{{ route('kaprodi.monitoring.kelas') }}" class="text-sm font-medium text-siakad-primary dark:text-blue-400">Lihat semua</a>
            </div>
            <div class="divide-y divide-siakad-light dark:divide-gray-700">
                @forelse($recentKelas as $kelas)
                <div class="px-6 py-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-siakad-dark dark:text-white">{{ $kelas->mataKuliah->nama_mk ?? '-' }} {{ $kelas->nama_kelas }}</p>
                            <p class="text-xs text-siakad-secondary dark:text-gray-400">{{ $kelas->dosen->user->name ?? '-' }} • {{ $kelas->tahunAkademik->display_name ?? '-' }}</p>
                        </div>
                        <span class="text-xs font-semibold text-siakad-primary dark:text-blue-400">{{ $kelas->krs_detail_count }}/{{ $kelas->kapasitas }}</span>
                    </div>
                </div>
                @empty
                <p class="px-6 py-8 text-sm text-siakad-secondary dark:text-gray-400">Belum ada kelas.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
