<x-app-layout>
    <x-slot name="header">
        Monitoring Kelas
    </x-slot>

    <form method="GET" class="mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kelas, MK, atau dosen..." class="input-saas px-4 py-2 text-sm w-full sm:w-72 dark:bg-gray-900 dark:border-gray-700 dark:text-white">
        <select name="tahun_akademik_id" class="input-saas px-4 py-2 text-sm w-full sm:w-56 dark:bg-gray-900 dark:border-gray-700 dark:text-white">
            <option value="">Tahun Akademik</option>
            @foreach($tahunAkademikList as $tahun)
            <option value="{{ $tahun->id }}" @selected(request('tahun_akademik_id') == $tahun->id)>{{ $tahun->display_name }}</option>
            @endforeach
        </select>
        <button class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium">Filter</button>
    </form>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Kelas</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Dosen</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Tahun Akademik</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Peserta</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($kelas as $item)
                    <tr>
                        <td class="py-4 px-5">
                            <p class="text-sm font-semibold text-siakad-dark dark:text-white">{{ $item->mataKuliah->nama_mk ?? '-' }} {{ $item->nama_kelas }}</p>
                            <p class="text-xs font-mono text-siakad-secondary dark:text-gray-400">{{ $item->mataKuliah->kode_mk ?? '-' }}</p>
                        </td>
                        <td class="py-4 px-5 text-sm text-siakad-secondary dark:text-gray-400">{{ $item->dosen->user->name ?? '-' }}</td>
                        <td class="py-4 px-5 text-sm text-siakad-secondary dark:text-gray-400">{{ $item->tahunAkademik->display_name ?? '-' }}</td>
                        <td class="py-4 px-5 text-sm text-center text-siakad-dark dark:text-white">{{ $item->krs_detail_count }}/{{ $item->kapasitas }}</td>
                        <td class="py-4 px-5 text-center">
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full {{ $item->is_closed ? 'bg-slate-100 text-slate-600' : 'bg-emerald-100 text-emerald-700' }}">{{ $item->is_closed ? 'Ditutup' : 'Aktif' }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="py-12 text-center text-sm text-siakad-secondary dark:text-gray-400">Tidak ada data kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-siakad-light dark:border-gray-700">{{ $kelas->links() }}</div>
    </div>
</x-app-layout>
