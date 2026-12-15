<x-app-layout>
    <x-slot name="header">
        Monitoring Dosen
    </x-slot>

    <div class="mb-6 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">{{ $prodi->nama }}</p>
        <form method="GET" class="flex gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NIDN..." class="input-saas px-4 py-2 text-sm w-full sm:w-64 dark:bg-gray-900 dark:border-gray-700 dark:text-white">
            <button class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium">Cari</button>
        </form>
    </div>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Dosen</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">NIDN</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Email</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Kelas</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Mahasiswa PA</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Penugasan CBT</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($dosen as $item)
                    <tr>
                        <td class="py-4 px-5 text-sm font-semibold text-siakad-dark dark:text-white">{{ $item->user->name ?? '-' }}</td>
                        <td class="py-4 px-5 text-sm font-mono text-siakad-secondary dark:text-gray-400">{{ $item->nidn ?? '-' }}</td>
                        <td class="py-4 px-5 text-sm text-siakad-secondary dark:text-gray-400">{{ $item->user->email ?? '-' }}</td>
                        <td class="py-4 px-5 text-sm text-center text-siakad-dark dark:text-white">{{ $item->kelas_count }}</td>
                        <td class="py-4 px-5 text-sm text-center text-siakad-dark dark:text-white">{{ $item->mahasiswa_bimbingan_count }}</td>
                        <td class="py-4 px-5 text-sm text-center text-siakad-dark dark:text-white">{{ $item->cbt_question_assignments_count }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="py-12 text-center text-sm text-siakad-secondary dark:text-gray-400">Tidak ada data dosen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
