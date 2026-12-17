<x-app-layout>
    <x-slot name="header">
        Materi Kuliah - {{ $kelas->mataKuliah->nama_mk }}
    </x-slot>

    @if($isArchived)
    <!-- Archive Notice -->
    <div class="mb-4 p-3 bg-gray-100 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg">
        <div class="flex items-center gap-2 text-gray-600 dark:text-gray-300 text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
            <span>Ini adalah kelas dari semester sebelumnya ({{ $kelas->tahunAkademik->display_name ?? 'Arsip' }})</span>
        </div>
    </div>
    @endif

    <!-- Class Info Card -->
    <div class="card-saas p-4 mb-6 dark:bg-gray-800">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-gradient-to-br from-siakad-primary to-siakad-dark rounded-xl flex items-center justify-center text-white font-bold text-lg">
                {{ $kelas->nama_kelas }}
            </div>
            <div class="flex-1">
                <div class="flex items-center gap-2">
                    <h2 class="text-lg font-bold text-siakad-dark dark:text-white">{{ $kelas->mataKuliah->nama_mk }}</h2>
                    @if($isArchived)
                    <span class="px-2 py-0.5 text-xs font-medium bg-gray-100 dark:bg-gray-600 text-gray-600 dark:text-gray-300 rounded-full">Arsip</span>
                    @endif
                </div>
                <p class="text-sm text-siakad-secondary dark:text-gray-400">{{ $kelas->mataKuliah->kode_mk }} • {{ $kelas->mataKuliah->sks }} SKS • Dosen: {{ $kelas->dosen->user->name ?? '-' }}</p>
            </div>
        </div>
        <div class="mt-4 border-t border-siakad-light pt-4 dark:border-gray-700">
            @if($kelas->rps_file_path)
            <a href="{{ route('mahasiswa.materi.rps.download', $kelas) }}" class="btn-primary-saas inline-flex rounded-lg px-4 py-2 text-sm font-medium">Unduh RPS — {{ $kelas->rps_file_name }}</a>
            @else
            <p class="text-sm text-siakad-secondary dark:text-gray-400">RPS belum diunggah oleh dosen.</p>
            @endif
        </div>
    </div>

    @if(!$adaJadwal)
    <div class="mb-4 p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm">
        Kelas ini belum punya jadwal, jadi pertemuan ditampilkan tanpa tanggal. @if('m' === 'd') Materi khusus kelas bisa ditambahkan setelah BAAK mengatur jadwal. @endif
    </div>
    @endif

    <div class="card-saas dark:bg-gray-800 p-4 mb-4">
        <div class="flex items-center justify-between gap-3 mb-2">
            <h3 class="font-semibold text-siakad-dark dark:text-white text-sm">📘 Materi Lengkap</h3>
        </div>
        <div class="space-y-2">
            @forelse($materiLengkap as $k)
                @include('materi.partials.lms-konten', ['k' => $k, 'mk' => $kelas->mataKuliah])
            @empty
                <p class="text-xs text-siakad-secondary">Belum ada Materi Lengkap untuk mata kuliah ini.</p>
            @endforelse
        </div>
    </div>


    <!-- Pertemuan List with Materi -->
    <div class="space-y-4">
        @php
            // Buka otomatis pertemuan terdekat (hari ini atau berikutnya), selain itu pertemuan terakhir.
            $bukaKe = optional($pertemuanList->first(fn ($p) => $p->tanggal && $p->tanggal->gte(today())) ?? ($adaJadwal ? $pertemuanList->last() : $pertemuanList->first()))->pertemuan_ke;
        @endphp
        @forelse($pertemuanList as $pertemuan)
        <div class="card-saas dark:bg-gray-800 overflow-hidden" x-data="{ buka: {{ $pertemuan->pertemuan_ke === $bukaKe ? 'true' : 'false' }} }">
            @php
                $topikPertemuan = $lmsPerPertemuan->get((int) $pertemuan->pertemuan_ke, collect());
                $jumlahMateri = $pertemuan->materiList->count() + $topikPertemuan->sum(fn ($t) => $t->konten->count());
            @endphp
            <!-- Pertemuan Header -->
            <div class="px-5 py-4 border-siakad-light dark:border-gray-700 flex items-center justify-between" @click="buka = !buka" :class="buka ? 'border-b' : ''" style="cursor:pointer">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-siakad-primary/10 dark:bg-blue-500/20 rounded-full flex items-center justify-center">
                        <span class="text-sm font-bold text-siakad-primary dark:text-blue-400">{{ $pertemuan->pertemuan_ke }}</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-siakad-dark dark:text-white flex items-center gap-2">
                            Pertemuan {{ $pertemuan->pertemuan_ke }}
                            <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full {{ $jumlahMateri ? 'bg-siakad-primary/10 text-siakad-primary' : 'bg-gray-100 text-gray-500' }}">{{ $jumlahMateri }} materi</span>
                        </h3>
                        <p class="text-xs text-siakad-secondary dark:text-gray-400">
                            {{ $pertemuan->tanggal?->format('d M Y') ?? 'Belum dijadwalkan' }}
                            @if($pertemuan->materi)
                            <span class="mx-1">•</span>
                            {{ $pertemuan->materi }}
                            @endif
                        </p>
                    </div>
                </div>
                <svg class="w-5 h-5 text-siakad-secondary transition-transform" :class="buka ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </div>

            <!-- Materi List -->
            <div class="p-4" x-show="buka" x-cloak>
                @if($topikPertemuan->isNotEmpty())
                <p class="text-[11px] font-semibold uppercase tracking-wide text-siakad-secondary mb-2">Materi mata kuliah</p>
                @include('materi.partials.lms-topik', ['topikList' => $topikPertemuan, 'mk' => $kelas->mataKuliah])
                @endif
                @if($pertemuan->materiList->count() > 0)
                @if($topikPertemuan->isNotEmpty())
                <p class="text-[11px] font-semibold uppercase tracking-wide text-siakad-secondary mt-4 mb-2">Materi dari dosen kelas {{ $kelas->nama_kelas }}</p>
                @endif
                <div class="space-y-2">
                    @foreach($pertemuan->materiList as $materi)
                    <div class="flex items-start justify-between gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                        <div class="flex items-start gap-3 flex-1 min-w-0">
                            @if($materi->isFile())
                            <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            </div>
                            @else
                            <div class="w-10 h-10 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center">
                                <svg class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                            </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <h4 class="font-medium text-siakad-dark dark:text-white text-sm">{{ $materi->judul }}</h4>
                                @if($materi->deskripsi)
                                <p class="text-xs text-siakad-secondary dark:text-gray-400 line-clamp-1">{{ $materi->deskripsi }}</p>
                                @endif
                                @if($materi->isFile())
                                <p class="text-xs text-siakad-secondary dark:text-gray-500">{{ $materi->file_name }} • {{ $materi->formatted_file_size }}</p>
                                @endif
                                @if($materi->isExternalLink())
                                @include('partials.link-embed', ['url' => $materi->link_external])
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($materi->isFile())
                            <a href="{{ route('mahasiswa.materi.download', [$kelas->id, $materi->id]) }}" class="px-3 py-1.5 text-xs font-medium bg-siakad-primary text-white rounded-lg hover:bg-siakad-primary/90 transition flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                Download
                            </a>
                            @elseif($materi->isExternalLink())
                            <a href="{{ $materi->link_external }}" target="_blank" class="px-3 py-1.5 text-xs font-medium bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                Buka Link
                            </a>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @elseif($topikPertemuan->isEmpty())
                <div class="text-center py-8 text-siakad-secondary dark:text-gray-400">
                    <svg class="w-10 h-10 mx-auto mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <p class="text-sm">Belum ada materi untuk pertemuan ini</p>
                </div>
                @endif
            </div>
        </div>
        @empty
        <div class="card-saas p-8 text-center dark:bg-gray-800">
            <p class="text-siakad-secondary dark:text-gray-400">Jadwal kelas belum tersedia sehingga slot pertemuan belum dapat dibuat.</p>
        </div>
        @endforelse
    </div>

    @if($lmsLainnya->isNotEmpty())
    <div class="card-saas dark:bg-gray-800 p-4 mt-4">
        <h3 class="font-semibold text-siakad-dark dark:text-white text-sm mb-3">Topik lain mata kuliah</h3>
        @include('materi.partials.lms-topik', ['topikList' => $lmsLainnya, 'mk' => $kelas->mataKuliah])
    </div>
    @endif

    <!-- Back Link -->
    <div class="mt-6">
        <a href="{{ route('mahasiswa.lms.index') }}" class="text-sm text-siakad-secondary hover:text-siakad-primary transition">
            ← Kembali ke Materi & Tugas
        </a>
    </div>
</x-app-layout>
