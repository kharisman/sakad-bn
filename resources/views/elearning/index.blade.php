<x-app-layout>
    <x-slot name="header">E-Learning</x-slot>

    <div class="mb-6">
        <h2 class="text-xl font-bold text-siakad-dark dark:text-white">Materi Kuliah</h2>
        <p class="text-sm text-siakad-secondary dark:text-gray-400">
            Semua materi mata kuliah dapat dibuka oleh seluruh mahasiswa dan dosen, tanpa terikat kelas atau KRS.
        </p>
    </div>

    <form method="GET" action="{{ route('elearning.index') }}" class="mb-6 grid grid-cols-1 md:grid-cols-5 gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / kode mata kuliah"
               class="md:col-span-2 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white text-sm">
        <select name="prodi_id" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white text-sm">
            <option value="">Semua prodi</option>
            @foreach($prodiList as $p)
                <option value="{{ $p->id }}" @selected(request('prodi_id') == $p->id)>{{ $p->nama }}</option>
            @endforeach
        </select>
        <select name="semester" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white text-sm">
            <option value="">Semua semester</option>
            @foreach($semesterList as $s)
                <option value="{{ $s }}" @selected(request('semester') == $s)>Semester {{ $s }}</option>
            @endforeach
        </select>
        <div class="flex items-center gap-3">
            <label class="flex items-center gap-2 text-sm text-siakad-secondary dark:text-gray-400">
                <input type="checkbox" name="ada_materi" value="1" @checked(request()->boolean('ada_materi')) class="rounded border-gray-300">
                Ada materi
            </label>
            <button type="submit" class="ml-auto px-4 py-2 rounded-lg bg-siakad-primary text-white text-sm font-medium hover:opacity-90">Cari</button>
        </div>
    </form>

    @if($mataKuliah->isEmpty())
        <div class="card-saas p-8 text-center text-siakad-secondary dark:text-gray-400 bg-white dark:bg-gray-800 rounded-xl">
            Mata kuliah tidak ditemukan.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach($mataKuliah as $mk)
                <a href="{{ route('elearning.show', $mk) }}"
                   class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 hover:border-siakad-primary hover:shadow-md transition">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-mono text-siakad-secondary dark:text-gray-400">{{ $mk->kode_mk }}</p>
                            <h3 class="font-semibold text-siakad-dark dark:text-white truncate" title="{{ $mk->nama_mk }}">{{ $mk->nama_mk }}</h3>
                            <p class="mt-1 text-xs text-siakad-secondary dark:text-gray-400">
                                {{ $mk->prodi->nama ?? '-' }} · Semester {{ $mk->semester }} · {{ $mk->sks }} SKS
                            </p>
                        </div>
                    </div>
                    <div class="mt-4 flex gap-4 text-xs">
                        <span class="text-siakad-secondary dark:text-gray-400"><b class="text-siakad-dark dark:text-white">{{ $mk->lms_topik_count }}</b> pertemuan/topik</span>
                        <span class="text-siakad-secondary dark:text-gray-400"><b class="text-siakad-dark dark:text-white">{{ $mk->lms_konten_count }}</b> materi</span>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-6">{{ $mataKuliah->links() }}</div>
    @endif
</x-app-layout>
