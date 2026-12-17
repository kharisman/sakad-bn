<x-app-layout>
    <x-slot name="header">
        Materi Kuliah - {{ $kelas->mataKuliah->nama_mk }}
    </x-slot>

    <!-- Class Info Card -->
    <div class="card-saas p-4 mb-6 dark:bg-gray-800">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div class="w-12 h-12 bg-gradient-to-br from-siakad-primary to-siakad-dark rounded-xl flex items-center justify-center text-white font-bold text-lg">
                {{ $kelas->nama_kelas }}
            </div>
            <div>
                <h2 class="text-lg font-bold text-siakad-dark dark:text-white">{{ $kelas->mataKuliah->nama_mk }}</h2>
                <p class="text-sm text-siakad-secondary dark:text-gray-400">{{ $kelas->mataKuliah->kode_mk }} • {{ $kelas->mataKuliah->sks }} SKS</p>
            </div>
            <button type="button" onclick="toggleUploadModal()" class="btn-primary-saas sm:ml-auto px-4 py-2 rounded-lg text-sm font-medium">Upload Materi</button>
        </div>
    </div>

    <div class="card-saas p-5 mb-6 dark:bg-gray-800">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h3 class="font-semibold text-siakad-dark dark:text-white">Rencana Pembelajaran Semester (RPS)</h3>
                <p class="mt-1 text-sm text-siakad-secondary dark:text-gray-400">
                    {{ $kelas->rps_file_path ? $kelas->rps_file_name : 'Belum ada RPS yang diunggah.' }}
                </p>
                @error('rps_file')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap gap-2">
                @if($kelas->rps_file_path)
                <a href="{{ route('dosen.materi.rps.download', $kelas) }}" class="btn-ghost-saas rounded-lg px-4 py-2 text-sm font-medium">Unduh RPS</a>
                @endif
                <form action="{{ route('dosen.materi.rps.store', $kelas) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap gap-2">
                    @csrf
                    <input type="file" name="rps_file" accept=".pdf,.doc,.docx" class="input-saas max-w-xs px-3 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                    <button class="btn-primary-saas rounded-lg px-4 py-2 text-sm font-medium">{{ $kelas->rps_file_path ? 'Ganti RPS' : 'Upload RPS' }}</button>
                </form>
            </div>
        </div>
    </div>

    @if(!$adaJadwal)
    <div class="mb-4 p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm">
        Kelas ini belum punya jadwal, jadi pertemuan ditampilkan tanpa tanggal. @if('d' === 'd') Materi khusus kelas bisa ditambahkan setelah BAAK mengatur jadwal. @endif
    </div>
    @endif

    <div class="card-saas dark:bg-gray-800 p-4 mb-4">
        <div class="flex items-center justify-between gap-3 mb-2">
            <h3 class="font-semibold text-siakad-dark dark:text-white text-sm">📘 Materi Lengkap</h3>
            @if(in_array(auth()->user()->effectiveRole(), ['dosen', 'kaprodi', 'baak', 'superadmin'], true))
            <a href="{{ route('elearning.show', $kelas->mataKuliah) }}" class="text-xs text-siakad-primary hover:underline">Ubah materi mata kuliah →</a>
            @endif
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
                @if($pertemuan->id)
                <button @click.stop onclick="toggleUploadModal({{ $pertemuan->id }})" class="btn-primary-saas px-3 py-1.5 rounded-lg text-xs font-medium flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Tambah Materi
                </button>
                @endif
                <svg class="w-5 h-5 text-siakad-secondary ml-2 transition-transform" :class="buka ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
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
                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg group hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                        <div class="flex items-center gap-3">
                            @if($materi->isFile())
                            <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            </div>
                            @else
                            <div class="w-10 h-10 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center">
                                <svg class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                            </div>
                            @endif
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="font-medium text-siakad-dark dark:text-white text-sm">{{ $materi->judul }}</h4>
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full {{ $materi->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-600 dark:text-gray-300' }}">
                                        {{ $materi->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                @if($materi->deskripsi)
                                <p class="text-xs text-siakad-secondary dark:text-gray-400 line-clamp-1">{{ $materi->deskripsi }}</p>
                                @endif
                                @if($materi->isFile())
                                <p class="text-xs text-siakad-secondary dark:text-gray-500">{{ $materi->file_name }} • {{ $materi->formatted_file_size }}</p>
                                @endif
                                @if($materi->isExternalLink())
                                <a href="{{ $materi->link_external }}" target="_blank" rel="noopener noreferrer" class="text-xs text-siakad-primary hover:underline break-all">{{ $materi->link_external }}</a>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2 opacity-0 group-hover:opacity-100 transition">
                            @if($materi->isFile())
                            <a href="{{ route('dosen.materi.download', [$kelas->id, $materi->id]) }}" class="p-2 text-siakad-secondary hover:text-siakad-primary hover:bg-siakad-primary/10 rounded-lg transition" title="Download">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                            </a>
                            @elseif($materi->isExternalLink())
                            <a href="{{ $materi->link_external }}" target="_blank" class="p-2 text-siakad-secondary hover:text-siakad-primary hover:bg-siakad-primary/10 rounded-lg transition" title="Buka Link">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                            </a>
                            @endif
                            <form action="{{ route('dosen.materi.toggle-active', [$kelas->id, $materi->id]) }}" method="POST">
                                @csrf @method('PATCH')
                                <button type="submit" class="p-2 text-siakad-secondary hover:text-siakad-primary hover:bg-siakad-primary/10 rounded-lg transition" title="{{ $materi->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                    @if($materi->is_active)
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-5 0-9-4-9-7s4-7 9-7c1.08 0 2.116.186 3.078.528M19.071 4.929L4.929 19.071M15 12a3 3 0 00-3-3m0 0a3 3 0 00-3 3m3-3l-3 3m6 0a3 3 0 01-3 3m0 0l3-3"></path></svg>
                                    @else
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    @endif
                                </button>
                            </form>
                            <form action="{{ route('dosen.materi.destroy', [$kelas->id, $materi->id]) }}" method="POST" onsubmit="return confirm('Hapus materi ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-2 text-siakad-secondary hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </form>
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
            <p class="text-siakad-secondary dark:text-gray-400">Belum ada pertemuan terjadwal.</p>
        </div>
        @endforelse
    </div>

    @if($lmsLainnya->isNotEmpty())
    <div class="card-saas dark:bg-gray-800 p-4 mt-4">
        <h3 class="font-semibold text-siakad-dark dark:text-white text-sm mb-3">Topik lain mata kuliah</h3>
        @include('materi.partials.lms-topik', ['topikList' => $lmsLainnya, 'mk' => $kelas->mataKuliah])
    </div>
    @endif

    <!-- Upload Modal -->
    <div id="uploadModal" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl w-full max-w-md animate-fade-in">
            <div class="px-6 py-4 border-b border-siakad-light dark:border-gray-700">
                <h3 class="text-lg font-semibold text-siakad-dark dark:text-white">Tambah Materi</h3>
            </div>
            <form action="{{ route('dosen.materi.store', $kelas->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Materi untuk Pertemuan</label>
                        <select name="pertemuan_id" id="uploadPertemuanId" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                            @foreach($pertemuanList->filter(fn ($p) => $p->id) as $pertemuan)
                            <option value="{{ $pertemuan->id }}">Pertemuan {{ $pertemuan->pertemuan_ke }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Judul Materi</label>
                        <input type="text" name="judul" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" placeholder="Contoh: Slide Minggu 1" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Deskripsi (Opsional)</label>
                        <textarea name="deskripsi" rows="2" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" placeholder="Deskripsi singkat..."></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Upload File</label>
                        <input type="file" name="file" class="input-saas w-full px-4 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-sm file:bg-siakad-primary/10 file:text-siakad-primary">
                        <p class="text-xs text-siakad-secondary dark:text-gray-400 mt-1">Maksimal 20MB. PDF, DOC, PPT, dll.</p>
                    </div>
                    <div class="relative">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-siakad-light dark:border-gray-700"></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span class="px-2 bg-white dark:bg-gray-800 text-siakad-secondary">atau</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Link (Google Drive, YouTube, dll.)</label>
                        <input type="url" name="link_external" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" placeholder="https://youtube.com/... atau https://drive.google.com/...">
                    </div>
                    <label class="flex items-center gap-2 text-sm text-siakad-dark dark:text-gray-300">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-siakad-light text-siakad-primary focus:ring-siakad-primary">
                        Aktifkan untuk mahasiswa
                    </label>
                </div>
                <div class="px-6 py-4 border-t border-siakad-light dark:border-gray-700 flex items-center justify-end gap-3">
                    <button type="button" onclick="closeUploadModal()" class="btn-ghost-saas px-4 py-2 rounded-lg text-sm font-medium dark:text-white">Batal</button>
                    <button type="submit" class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium">Upload</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleUploadModal(pertemuanId = null) {
            if (pertemuanId) {
                document.getElementById('uploadPertemuanId').value = pertemuanId;
            }
            document.getElementById('uploadModal').classList.remove('hidden');
        }
        
        function closeUploadModal() {
            document.getElementById('uploadModal').classList.add('hidden');
        }
    </script>
</x-app-layout>
