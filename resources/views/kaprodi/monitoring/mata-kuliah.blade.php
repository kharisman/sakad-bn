<x-app-layout>
    <x-slot name="header">
        Monitoring Mata Kuliah
    </x-slot>

    <form method="GET" class="mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode atau nama..." class="input-saas px-4 py-2 text-sm w-full sm:w-64 dark:bg-gray-900 dark:border-gray-700 dark:text-white">
        <select name="semester" class="input-saas px-4 py-2 text-sm w-full sm:w-40 dark:bg-gray-900 dark:border-gray-700 dark:text-white">
            <option value="">Semester</option>
            @for($i = 1; $i <= 8; $i++)
            <option value="{{ $i }}" @selected(request('semester') == $i)>Semester {{ $i }}</option>
            @endfor
        </select>
        <select name="kurikulum_id" class="input-saas px-4 py-2 text-sm w-full sm:w-56 dark:bg-gray-900 dark:border-gray-700 dark:text-white">
            <option value="">Kurikulum</option>
            @foreach($kurikulumList as $kurikulum)
            <option value="{{ $kurikulum->id }}" @selected(request('kurikulum_id') == $kurikulum->id)>{{ $kurikulum->nama }}</option>
            @endforeach
        </select>
        <button class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium">Filter</button>
    </form>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Mata Kuliah</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Kurikulum</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">SKS</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Semester</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Jenis</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Kelas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($mataKuliah as $mk)
                    <tr>
                        <td class="py-4 px-5">
                            <p class="text-sm font-semibold text-siakad-dark dark:text-white">{{ $mk->nama_mk }}</p>
                            <p class="text-xs font-mono text-siakad-secondary dark:text-gray-400">{{ $mk->kode_mk }}</p>
                        </td>
                        <td class="py-4 px-5 text-sm text-siakad-secondary dark:text-gray-400">{{ $mk->kurikulum->nama ?? '-' }}</td>
                        <td class="py-4 px-5 text-sm text-center text-siakad-dark dark:text-white">{{ $mk->sks }}</td>
                        <td class="py-4 px-5 text-sm text-center text-siakad-dark dark:text-white">{{ $mk->semester }}</td>
                        <td class="py-4 px-5 text-sm text-center text-siakad-secondary dark:text-gray-400">{{ $mk->jenis_mk_label }}</td>
                        <td class="py-4 px-5 text-sm text-center text-siakad-dark dark:text-white">{{ $mk->kelas_count }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="py-12 text-center text-sm text-siakad-secondary dark:text-gray-400">Tidak ada data mata kuliah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-siakad-light dark:border-gray-700">{{ $mataKuliah->links() }}</div>
    </div>
</x-app-layout>
