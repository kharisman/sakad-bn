<x-app-layout>
    <x-slot name="header">Monitoring E-Learning</x-slot>

    <div class="mb-6">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">Akses baca-saja untuk materi dan bank soal yang diunggah dosen.</p>
    </div>

    <form method="GET" class="mb-6 flex gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari mata kuliah, kelas, atau dosen..." class="input-saas w-full max-w-md px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white">
        <button class="btn-primary-saas px-4 py-2.5 rounded-lg text-sm font-medium">Cari</button>
        @if(request()->filled('search'))
        <a href="{{ route('elearning-monitoring.index') }}" class="btn-ghost-saas px-4 py-2.5 rounded-lg text-sm font-medium">Reset</a>
        @endif
    </form>

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse($kelas as $item)
        <div class="card-saas p-5 dark:bg-gray-800">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-mono text-siakad-secondary dark:text-gray-400">{{ $item->mataKuliah->kode_mk ?? '-' }}</p>
                    <h3 class="mt-1 font-semibold text-siakad-dark dark:text-white">{{ $item->mataKuliah->nama_mk ?? '-' }} — {{ $item->nama_kelas }}</h3>
                    <p class="mt-1 text-xs text-siakad-secondary dark:text-gray-400">{{ $item->mataKuliah->prodi->nama ?? '-' }}</p>
                </div>
            </div>
            <div class="mt-4 space-y-1 text-sm text-siakad-secondary dark:text-gray-400">
                <p>Dosen: {{ $item->dosen->user->name ?? '-' }}</p>
                <p>{{ $item->tahunAkademik->tahun ?? '-' }} {{ $item->tahunAkademik->semester ?? '' }}</p>
            </div>
            <div class="mt-4 flex gap-2 text-xs text-siakad-secondary dark:text-gray-400">
                <span class="rounded-full bg-siakad-light px-2.5 py-1 dark:bg-gray-700">{{ $item->materi_count }} materi</span>
                <span class="rounded-full bg-siakad-light px-2.5 py-1 dark:bg-gray-700">{{ $item->cbt_questions_count }} soal</span>
            </div>
            <div class="mt-5 grid grid-cols-2 gap-2">
                <a href="{{ route('elearning-monitoring.materi', $item) }}" class="btn-ghost-saas rounded-lg px-3 py-2 text-center text-sm font-medium">Materi</a>
                <a href="{{ route('elearning-monitoring.soal', $item) }}" class="btn-primary-saas rounded-lg px-3 py-2 text-center text-sm font-medium">Bank Soal</a>
            </div>
        </div>
        @empty
        <div class="card-saas col-span-full p-10 text-center text-sm text-siakad-secondary dark:bg-gray-800 dark:text-gray-400">Belum ada kelas E-Learning dalam lingkup Anda.</div>
        @endforelse
    </div>

    <div class="mt-6">{{ $kelas->links() }}</div>
</x-app-layout>
