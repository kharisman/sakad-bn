<x-app-layout>
    <x-slot name="header">
        Rekap DPNA / KHS
    </x-slot>

    <div class="mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">
            Rekap nilai semester dari DPNA dosen untuk dasar penerbitan KHS mahasiswa.
        </p>

        <form method="GET" class="flex flex-col sm:flex-row gap-3 w-full lg:w-auto">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / NIM..." class="input-saas px-4 py-2.5 text-sm w-full sm:w-56 dark:bg-gray-900 dark:border-gray-700 dark:text-white">
            <select name="tahun_akademik_id" class="input-saas px-4 py-2.5 text-sm w-full sm:w-56 dark:bg-gray-900 dark:border-gray-700 dark:text-white">
                @foreach($tahunAkademikList as $ta)
                    <option value="{{ $ta->id }}" {{ (int) $tahunAkademikId === $ta->id ? 'selected' : '' }}>
                        {{ $ta->tahun }} - {{ $ta->semester }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary-saas px-5 py-2.5 rounded-lg text-sm font-semibold">
                Terapkan
            </button>
        </form>
    </div>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Mahasiswa</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Program Studi</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">SKS Semester</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">IPS</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Total SKS</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">IPK</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($rekap as $row)
                        @php $mahasiswa = $row['mahasiswa']; @endphp
                        <tr class="hover:bg-siakad-light/20 dark:hover:bg-gray-700/40">
                            <td class="py-4 px-5">
                                <p class="text-sm font-semibold text-siakad-dark dark:text-white">{{ $mahasiswa->user->name ?? '-' }}</p>
                                <p class="text-xs font-mono text-siakad-secondary dark:text-gray-400">{{ $mahasiswa->nim }}</p>
                            </td>
                            <td class="py-4 px-5 text-sm text-siakad-secondary dark:text-gray-400">
                                {{ $mahasiswa->prodi->nama ?? '-' }}
                            </td>
                            <td class="py-4 px-5 text-center text-sm font-medium text-siakad-dark dark:text-white">{{ $row['sks_semester'] }}</td>
                            <td class="py-4 px-5 text-center">
                                <span class="inline-flex px-2.5 py-1 rounded-full bg-siakad-primary/10 text-siakad-primary dark:bg-blue-500/20 dark:text-blue-300 text-sm font-bold">
                                    {{ number_format($row['ips'], 2) }}
                                </span>
                            </td>
                            <td class="py-4 px-5 text-center text-sm font-medium text-siakad-dark dark:text-white">{{ $row['total_sks'] }}</td>
                            <td class="py-4 px-5 text-center text-sm font-bold text-siakad-primary dark:text-blue-300">{{ number_format($row['ipk'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-siakad-secondary dark:text-gray-400">
                                Belum ada nilai DPNA untuk tahun akademik ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($mahasiswaList->hasPages())
            <div class="px-5 py-4 border-t border-siakad-light dark:border-gray-700">
                {{ $mahasiswaList->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
