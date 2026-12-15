<x-app-layout>
    <x-slot name="header">
        Monitoring Mahasiswa
    </x-slot>

    <div class="mb-6">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">{{ $prodi->nama }}</p>
        <p class="mt-1 text-sm text-siakad-secondary dark:text-gray-400">Pilih dan simpan Dosen Pembimbing Akademik untuk setiap mahasiswa.</p>
    </div>

    @if($errors->any())
    <div class="mb-6 px-4 py-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm font-medium">
        {{ $errors->first() }}
    </div>
    @endif

    <form method="GET" class="mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NIM..." class="input-saas px-4 py-2 text-sm w-full sm:w-64 dark:bg-gray-900 dark:border-gray-700 dark:text-white">
        <select name="angkatan" class="input-saas px-4 py-2 text-sm w-full sm:w-40 dark:bg-gray-900 dark:border-gray-700 dark:text-white">
            <option value="">Angkatan</option>
            @foreach($angkatanList as $angkatan)
            <option value="{{ $angkatan }}" @selected(request('angkatan') == $angkatan)>{{ $angkatan }}</option>
            @endforeach
        </select>
        <select name="status" class="input-saas px-4 py-2 text-sm w-full sm:w-40 dark:bg-gray-900 dark:border-gray-700 dark:text-white">
            <option value="">Status</option>
            @foreach(['aktif' => 'Aktif', 'cuti' => 'Cuti', 'lulus' => 'Lulus', 'do' => 'DO'] as $value => $label)
            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium">Filter</button>
        @if(request()->anyFilled(['search', 'angkatan', 'status']))
        <a href="{{ route('kaprodi.monitoring.mahasiswa') }}" class="btn-ghost-saas px-4 py-2 rounded-lg text-sm font-medium text-center">Reset</a>
        @endif
    </form>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Mahasiswa</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">NIM</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Angkatan</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Pengaturan Dosen PA</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($mahasiswa as $m)
                    <tr>
                        <td class="py-4 px-5 text-sm font-semibold text-siakad-dark dark:text-white">{{ $m->user->name ?? '-' }}</td>
                        <td class="py-4 px-5 text-sm font-mono text-siakad-secondary dark:text-gray-400">{{ $m->nim }}</td>
                        <td class="py-4 px-5 text-sm text-siakad-secondary dark:text-gray-400">{{ $m->angkatan }}</td>
                        <td class="py-4 px-5">
                            <form method="POST" action="{{ route('kaprodi.monitoring.mahasiswa.dosen-pa', $m) }}" class="flex min-w-[320px] items-center gap-2">
                                @csrf
                                @method('PUT')
                                <select name="dosen_pa_id" class="input-saas min-w-0 flex-1 px-3 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" aria-label="Dosen PA untuk {{ $m->user->name ?? $m->nim }}">
                                    <option value="">Belum ditentukan</option>
                                    @foreach($dosenList as $dosen)
                                    <option value="{{ $dosen->id }}" @selected((int) $m->dosen_pa_id === (int) $dosen->id)>
                                        {{ $dosen->user->name ?? '-' }} ({{ $dosen->nidn }})
                                    </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn-primary-saas px-3 py-2 rounded-lg text-xs font-medium whitespace-nowrap">Simpan</button>
                            </form>
                        </td>
                        <td class="py-4 px-5"><span class="inline-flex px-2 py-0.5 text-xs font-semibold bg-siakad-secondary/10 text-siakad-secondary dark:bg-gray-700 dark:text-gray-300 rounded-full">{{ ucfirst($m->status ?? '-') }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="py-12 text-center text-sm text-siakad-secondary dark:text-gray-400">Tidak ada data mahasiswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-siakad-light dark:border-gray-700">{{ $mahasiswa->links() }}</div>
    </div>
</x-app-layout>
