<x-app-layout>
    <x-slot name="header">
        Generate Kelas Otomatis
    </x-slot>

    @php
        $totalBaru = collect($plan)->sum(fn ($p) => collect($p['groups'])->sum(fn ($g) => $g['mk_baru']->count()));
    @endphp

    <div class="mb-6">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">
            Membuat 1 kelas untuk setiap mata kuliah yang dicentang (dibuka) per angkatan. Mata kuliah yang tidak dicentang tidak dibuka dan tidak masuk KRS. Berlaku
            untuk tahun akademik aktif <strong>{{ $ta->tahun }} {{ ucfirst($ta->semester) }}</strong>.
            Mata kuliah yang sudah punya kelas dilewati. Setelah dibuat, dosen dan kapasitas bisa diubah per kelas di halaman Data Kelas.
        </p>
    </div>

    @if($errors->any())
    <div class="mb-4 p-4 rounded-lg bg-red-50 text-red-700 text-sm">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.kelas.generate.store') }}"
          onsubmit="return confirm('Buat kelas untuk ' + this.querySelectorAll('input.mk:checked').length + ' mata kuliah yang dicentang ({{ $ta->tahun }} {{ $ta->semester }})? Prodi tanpa dosen default dilewati.')">
        @csrf

        @foreach($plan as $p)
        <div class="card-saas dark:bg-gray-800 mb-6 overflow-hidden">
            <div class="px-5 py-4 border-b border-siakad-light dark:border-gray-700 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <h3 class="font-semibold text-siakad-dark dark:text-white">{{ $p['prodi']->nama }}</h3>
                <label class="flex items-center gap-2 text-sm text-siakad-secondary dark:text-gray-400">
                    Dosen default
                    <select name="dosen[{{ $p['prodi']->id }}]" class="input-saas px-3 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300">
                        <option value="">— lewati prodi ini —</option>
                        @foreach($dosen as $d)
                        <option value="{{ $d->id }}" @selected((string) old('dosen.'.$p['prodi']->id) === (string) $d->id)>
                            {{ $d->user?->name ?? 'Dosen #'.$d->id }}{{ $d->prodi_id == $p['prodi']->id ? '' : ' (prodi lain)' }}
                        </option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full table-saas">
                    <thead>
                        <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                            <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Semester / Angkatan</th>
                            <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Mahasiswa aktif</th>
                            <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Kapasitas kelas</th>
                            <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Mata kuliah dibuka</th>
                            <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Sudah ada</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($p['groups'] as $g)
                        <tr class="border-b border-siakad-light dark:border-gray-700 align-top">
                            <td class="py-3 px-5 text-sm dark:text-gray-300">
                                <span class="font-semibold">Semester {{ $g['semester'] }}</span>
                                <span class="block text-xs text-siakad-secondary">Angkatan {{ implode(', ', $g['angkatan']) }}</span>
                            </td>
                            <td class="py-3 px-5 text-sm dark:text-gray-300">{{ $g['jumlah_mahasiswa'] }}</td>
                            <td class="py-3 px-5 text-sm dark:text-gray-300">{{ $g['kapasitas'] }}</td>
                            <td class="py-3 px-5 text-sm dark:text-gray-300" x-data="{ buka: false }">
                                @if($g['mk_baru']->isEmpty())
                                    <span class="text-siakad-secondary">Semua sudah punya kelas</span>
                                @else
                                <div class="flex items-center gap-3">
                                    <button type="button" @click="buka = !buka" class="text-siakad-primary font-medium hover:underline">
                                        <span x-text="buka ? '▼' : '▶'"></span>
                                        <span x-ref="jml">{{ $g['mk_baru']->count() }}</span> dari {{ $g['mk_baru']->count() }} mata kuliah
                                    </button>
                                </div>
                                <div x-show="buka" x-cloak class="mt-2 space-y-1"
                                     x-init="$nextTick(() => { const hitung = () => $refs.jml.textContent = $el.querySelectorAll('input.mk:checked').length; $el.addEventListener('change', hitung); hitung(); })">
                                    <div class="flex gap-3 text-xs mb-1">
                                        <button type="button" class="text-siakad-primary hover:underline" @click="$el.closest('div[x-show]').querySelectorAll('input.mk').forEach(c => c.checked = true); $el.closest('div[x-show]').dispatchEvent(new Event('change'))">Pilih semua</button>
                                        <button type="button" class="text-siakad-primary hover:underline" @click="$el.closest('div[x-show]').querySelectorAll('input.mk').forEach(c => c.checked = false); $el.closest('div[x-show]').dispatchEvent(new Event('change'))">Kosongkan</button>
                                    </div>
                                    @foreach($g['mk_baru'] as $mk)
                                    <label class="flex items-start gap-2 text-xs text-siakad-dark dark:text-gray-300">
                                        <input type="checkbox" name="mk[]" value="{{ $mk->id }}" class="mk mt-0.5 rounded"
                                               @checked(!old('_token') || in_array($mk->id, old('mk', [])))>
                                        <span>{{ $mk->kode_mk }} — {{ $mk->nama_mk }} ({{ $mk->sks }} SKS)</span>
                                    </label>
                                    @endforeach
                                </div>
                                @endif
                            </td>
                            <td class="py-3 px-5 text-sm dark:text-gray-300">{{ $g['mk_ada']->count() }}</td>
                        </tr>
                        @endforeach
                        @foreach($p['tanpa_mk'] as $semester => $jumlah)
                        <tr class="border-b border-siakad-light dark:border-gray-700">
                            <td class="py-3 px-5 text-sm dark:text-gray-300">{{ $semester }}</td>
                            <td class="py-3 px-5 text-sm dark:text-gray-300">{{ $jumlah }}</td>
                            <td colspan="3" class="py-3 px-5 text-sm text-red-600">Tidak ada mata kuliah semester {{ $semester }} di prodi ini; mahasiswa ini tidak akan mendapat KRS otomatis.</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endforeach

        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
            <label class="flex items-center gap-2 text-sm text-siakad-secondary dark:text-gray-400">
                Nama kelas
                <input type="text" name="nama_kelas" value="{{ old('nama_kelas', 'A') }}" maxlength="10" class="input-saas px-3 py-2 text-sm w-20 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300">
            </label>
            <button type="submit" class="btn-primary-saas px-4 py-2.5 rounded-lg text-sm font-medium" @disabled($totalBaru === 0)>
                Buat Kelas untuk MK Dicentang
            </button>
            <a href="{{ route('admin.kelas.index') }}" class="btn-ghost-saas px-4 py-2.5 rounded-lg text-sm font-medium border border-siakad-light dark:border-gray-700 dark:text-white">Batal</a>
        </div>
    </form>
</x-app-layout>
