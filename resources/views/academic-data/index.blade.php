<x-app-layout>
    <x-slot name="header">Data Akademik</x-slot>

    @php
        $modules = [
            'mahasiswa' => 'Mahasiswa',
            'dosen' => 'Dosen',
            'kurikulum' => 'Kurikulum',
            'mata-kuliah' => 'Mata Kuliah',
            'kelas' => 'Kelas',
            'krs' => 'KRS',
        ];
    @endphp

    <div class="mb-6">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">
            Tampilan baca saja untuk data {{ auth()->user()->role === 'kaprodi' ? 'program studi' : 'akademik' }} Anda.
        </p>
    </div>

    <div class="mb-6 flex gap-2 overflow-x-auto pb-2">
        @foreach($modules as $key => $label)
            <a href="{{ route('academic-data.index', ['module' => $key]) }}"
               class="whitespace-nowrap rounded-lg px-4 py-2 text-sm font-medium {{ $module === $key ? 'bg-siakad-primary text-white' : 'bg-white text-siakad-secondary hover:bg-siakad-light/50 dark:bg-gray-800 dark:text-gray-300' }}">
                {{ $label }} <span class="ml-1 opacity-75">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" class="mb-6 flex flex-col gap-3 sm:flex-row">
        <input type="hidden" name="module" value="{{ $module }}">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari data {{ strtolower($modules[$module]) }}..." class="input-saas w-full px-4 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white sm:w-80">
        <button class="btn-primary-saas rounded-lg px-4 py-2 text-sm font-medium">Cari</button>
        @if($search !== '')
            <a href="{{ route('academic-data.index', ['module' => $module]) }}" class="btn-ghost-saas rounded-lg px-4 py-2 text-center text-sm font-medium">Reset</a>
        @endif
    </form>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="table-saas w-full">
                <thead>
                    <tr class="border-b border-siakad-light bg-siakad-light/30 dark:border-gray-700 dark:bg-gray-900">
                        @foreach(match($module) {
                            'mahasiswa' => ['Mahasiswa', 'NIM', 'Program Studi', 'Angkatan', 'Status'],
                            'dosen' => ['Dosen', 'NIDN', 'Program Studi', 'Status'],
                            'kurikulum' => ['Kode', 'Kurikulum', 'Program Studi', 'Periode', 'Status'],
                            'mata-kuliah' => ['Kode', 'Mata Kuliah', 'Program Studi', 'Kurikulum', 'SKS', 'Semester'],
                            'kelas' => ['Kelas', 'Mata Kuliah', 'Program Studi', 'Dosen', 'Ruangan', 'Tahun Akademik', 'Kapasitas'],
                            default => ['Mahasiswa', 'NIM', 'Program Studi', 'Tahun Akademik', 'Status'],
                        } as $heading)
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary dark:text-gray-400">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($rows as $row)
                        <tr>
                            @if($module === 'mahasiswa')
                                <td class="px-5 py-4 text-sm font-semibold dark:text-white">{{ $row->user->name ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm font-mono text-siakad-secondary">{{ $row->nim }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->prodi->nama ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->angkatan }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ ucfirst($row->status ?? '-') }}</td>
                            @elseif($module === 'dosen')
                                <td class="px-5 py-4 text-sm font-semibold dark:text-white">{{ $row->user->name ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm font-mono text-siakad-secondary">{{ $row->nidn }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->prodi->nama ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ ucfirst($row->status ?? 'Aktif') }}</td>
                            @elseif($module === 'kurikulum')
                                <td class="px-5 py-4 text-sm font-mono text-siakad-secondary">{{ $row->kode }}</td>
                                <td class="px-5 py-4 text-sm font-semibold dark:text-white">{{ $row->nama }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->prodi->nama ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->tahun_mulai }}–{{ $row->tahun_selesai ?: 'sekarang' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ ucfirst($row->status ?? '-') }}</td>
                            @elseif($module === 'mata-kuliah')
                                <td class="px-5 py-4 text-sm font-mono text-siakad-secondary">{{ $row->kode_mk }}</td>
                                <td class="px-5 py-4 text-sm font-semibold dark:text-white">{{ $row->nama_mk }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->prodi->nama ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->kurikulum->nama ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->sks }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->semester }}</td>
                            @elseif($module === 'kelas')
                                <td class="px-5 py-4 text-sm font-semibold dark:text-white">{{ $row->nama_kelas }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->mataKuliah->nama_mk ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->mataKuliah->prodi->nama ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->dosen->user->name ?? '-' }}</td>
                                @php($jadwal = $row->jadwal->first())
                                <td class="px-5 py-4 text-sm text-siakad-secondary">
                                    {{ $jadwal?->ruang ? $jadwal->ruang->kode_ruangan.' — '.$jadwal->ruang->nama_ruangan : ($jadwal?->ruangan ?? '-') }}
                                </td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->tahunAkademik->display_name ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->kapasitas }}</td>
                            @else
                                <td class="px-5 py-4 text-sm font-semibold dark:text-white">{{ $row->mahasiswa->user->name ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm font-mono text-siakad-secondary">{{ $row->mahasiswa->nim ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->mahasiswa->prodi->nama ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $row->tahunAkademik->display_name ?? '-' }}</td>
                                <td class="px-5 py-4 text-sm text-siakad-secondary">{{ ucfirst($row->status ?? '-') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-sm text-siakad-secondary dark:text-gray-400">Tidak ada data {{ strtolower($modules[$module]) }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-siakad-light px-6 py-4 dark:border-gray-700">{{ $rows->links() }}</div>
    </div>
</x-app-layout>
