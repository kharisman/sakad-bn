<x-app-layout>
    <x-slot name="header">
        Pengaturan Minimal Soal CBT
    </x-slot>

    <div class="mb-6">
        <h2 class="text-xl font-bold text-siakad-dark dark:text-white">{{ $prodi->nama }}</h2>
        <p class="text-sm text-siakad-secondary dark:text-gray-400">Tunjuk dosen penyusun bank soal, atur minimal soal aktif, dan bobot CBT terhadap nilai praktik/manual.</p>
    </div>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Mata Kuliah</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase w-64">Dosen Penyusun</th>
                        @foreach($komponenLabels as $label)
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase w-64">{{ $label }}</th>
                        @endforeach
                        <th class="sticky right-0 bg-siakad-light/90 dark:bg-gray-900 text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($mataKuliah as $mk)
                    <tr>
                        <td class="py-4 px-5">
                            <div class="font-semibold text-siakad-dark dark:text-white">{{ $mk->nama_mk }}</div>
                            <div class="text-xs text-siakad-secondary dark:text-gray-400">{{ $mk->kode_mk }} • Semester {{ $mk->semester }} • {{ $mk->jenis_mk_label }}</div>
                        </td>
                        <td class="py-4 px-5">
                            @php $assignedIds = $mk->cbtQuestionAssignments->pluck('dosen_id')->map(fn($id) => (int) $id)->all(); @endphp
                            <div class="space-y-2 max-h-36 overflow-y-auto pr-2">
                                @forelse($dosenList as $dosen)
                                <label class="flex items-center gap-2 text-xs text-siakad-secondary dark:text-gray-300">
                                    <input type="checkbox" form="setting-cbt-{{ $mk->id }}" name="assigned_dosen[{{ $mk->id }}][]" value="{{ $dosen->id }}" {{ in_array($dosen->id, $assignedIds, true) ? 'checked' : '' }} class="rounded border-gray-300">
                                    <span>{{ $dosen->user->name ?? '-' }}</span>
                                </label>
                                @empty
                                <span class="text-xs text-siakad-secondary dark:text-gray-400">Belum ada dosen pada prodi ini.</span>
                                @endforelse
                            </div>
                        </td>
                        @foreach($komponenLabels as $komponen => $label)
                        @php
                            $setting = $mk->cbtMinimalSettings->firstWhere('komponen', $komponen);
                        @endphp
                        <td class="py-4 px-5">
                            <div class="space-y-2">
                                <label class="block text-[10px] uppercase tracking-wide text-siakad-secondary dark:text-gray-400">Minimal Soal</label>
                                <input type="number" form="setting-cbt-{{ $mk->id }}" name="minimal[{{ $mk->id }}][{{ $komponen }}]" value="{{ old("minimal.{$mk->id}.{$komponen}", $setting?->minimal_soal ?? 0) }}" min="0" max="500" class="input-saas w-full px-3 py-2 text-sm text-center dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] uppercase tracking-wide text-siakad-secondary dark:text-gray-400">CBT %</label>
                                        <input type="number" form="setting-cbt-{{ $mk->id }}" name="bobot_cbt[{{ $mk->id }}][{{ $komponen }}]" value="{{ old("bobot_cbt.{$mk->id}.{$komponen}", $setting?->bobot_cbt ?? 100) }}" min="0" max="100" step="0.01" class="input-saas w-full px-2 py-2 text-sm text-center dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] uppercase tracking-wide text-siakad-secondary dark:text-gray-400">Praktik %</label>
                                        <input type="number" form="setting-cbt-{{ $mk->id }}" name="bobot_praktik[{{ $mk->id }}][{{ $komponen }}]" value="{{ old("bobot_praktik.{$mk->id}.{$komponen}", $setting?->bobot_praktik ?? 0) }}" min="0" max="100" step="0.01" class="input-saas w-full px-2 py-2 text-sm text-center dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                                    </div>
                                </div>
                            </div>
                        </td>
                        @endforeach
                        <td class="sticky right-0 bg-white dark:bg-gray-800 py-4 px-5 text-center">
                            <form id="setting-cbt-{{ $mk->id }}" action="{{ route('kaprodi.cbt-settings.update') }}" method="POST">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="btn-primary-saas px-4 py-2.5 rounded-lg text-sm font-semibold whitespace-nowrap">
                                    Simpan
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ count($komponenLabels) + 3 }}" class="py-12 text-center text-siakad-secondary dark:text-gray-400">
                            Belum ada mata kuliah di program studi ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
</x-app-layout>
