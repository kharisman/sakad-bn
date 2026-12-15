<x-app-layout>
    <x-slot name="header">Materi E-Learning</x-slot>

    <a href="{{ route('elearning-monitoring.index') }}" class="mb-5 inline-flex text-sm text-siakad-secondary hover:text-siakad-primary">← Kembali ke Monitoring E-Learning</a>

    <div class="card-saas mb-6 p-5 dark:bg-gray-800">
        <h2 class="text-lg font-semibold text-siakad-dark dark:text-white">{{ $kelas->mataKuliah->nama_mk }} — {{ $kelas->nama_kelas }}</h2>
        <p class="mt-1 text-sm text-siakad-secondary dark:text-gray-400">{{ $kelas->mataKuliah->kode_mk }} • {{ $kelas->mataKuliah->prodi->nama ?? '-' }} • Dosen {{ $kelas->dosen->user->name ?? '-' }}</p>
        @if($kelas->rps_file_path)
        <a href="{{ route('elearning-monitoring.rps.download', $kelas) }}" class="btn-primary-saas mt-4 inline-flex rounded-lg px-3 py-2 text-xs font-medium">Unduh RPS — {{ $kelas->rps_file_name }}</a>
        @else
        <p class="mt-3 text-xs text-siakad-secondary dark:text-gray-400">RPS belum diunggah.</p>
        @endif
    </div>

    <div class="space-y-4">
        @forelse($pertemuanList as $pertemuan)
        <div class="card-saas overflow-hidden dark:bg-gray-800">
            <div class="border-b border-siakad-light px-5 py-4 dark:border-gray-700">
                <h3 class="font-semibold text-siakad-dark dark:text-white">Pertemuan {{ $pertemuan->pertemuan_ke }}</h3>
                <p class="text-xs text-siakad-secondary dark:text-gray-400">{{ $pertemuan->tanggal?->format('d M Y') ?? '-' }}{{ $pertemuan->materi ? ' • '.$pertemuan->materi : '' }}</p>
            </div>
            <div class="space-y-2 p-4">
                @forelse($pertemuan->materiList as $materi)
                <div class="flex items-center justify-between gap-4 rounded-lg bg-gray-50 p-3 dark:bg-gray-700/50">
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="text-sm font-medium text-siakad-dark dark:text-white">{{ $materi->judul }}</h4>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $materi->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">{{ $materi->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        @if($materi->deskripsi)<p class="mt-1 text-xs text-siakad-secondary dark:text-gray-400">{{ $materi->deskripsi }}</p>@endif
                        @if($materi->isFile())<p class="mt-1 text-xs text-siakad-secondary dark:text-gray-500">{{ $materi->file_name }} • {{ $materi->formatted_file_size }}</p>@endif
                    </div>
                    @if($materi->isFile())
                    <a href="{{ route('elearning-monitoring.materi.download', [$kelas, $materi]) }}" class="btn-primary-saas rounded-lg px-3 py-2 text-xs font-medium">Unduh</a>
                    @elseif($materi->isExternalLink())
                    <a href="{{ $materi->link_external }}" target="_blank" rel="noopener noreferrer" class="btn-primary-saas rounded-lg px-3 py-2 text-xs font-medium">Buka Link</a>
                    @endif
                </div>
                @empty
                <p class="py-3 text-center text-sm text-siakad-secondary dark:text-gray-400">Belum ada materi.</p>
                @endforelse
            </div>
        </div>
        @empty
        <div class="card-saas p-10 text-center text-sm text-siakad-secondary dark:bg-gray-800 dark:text-gray-400">Belum ada pertemuan dan materi.</div>
        @endforelse
    </div>
</x-app-layout>
