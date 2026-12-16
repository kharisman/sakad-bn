<x-app-layout>
    <x-slot name="header">
        Tambah Kelas
    </x-slot>

    @php
        $input = 'input-saas px-4 py-2.5 text-sm w-full dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300';
        $label = 'block text-xs font-semibold text-siakad-secondary dark:text-gray-400 mb-1';
    @endphp

    <div class="mb-4 flex items-center justify-between gap-3">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">
            Tahun akademik aktif: <strong>{{ $ta->tahun }} {{ ucfirst($ta->semester) }}</strong>
        </p>
        <a href="{{ route('admin.kelas.index') }}" class="btn-ghost-saas px-4 py-2.5 rounded-lg text-sm font-medium border border-siakad-light dark:border-gray-700 dark:text-white">&larr; Data Kelas</a>
    </div>

    @if($errors->any())
    <div class="mb-4 p-4 rounded-lg bg-red-50 text-red-700 text-sm">{{ $errors->first() }}</div>
    @endif

    {{-- Langkah 1: pilih prodi, angkatan, semester --}}
    <form method="GET" class="card-saas dark:bg-gray-800 p-5 mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="{{ $label }}">1. Prodi</label>
            <select name="prodi_id" onchange="this.form.angkatan.value=''; this.form.semester.value=''; this.form.submit()" class="{{ $input }}">
                <option value="">— pilih prodi —</option>
                @foreach($prodiList as $p)
                <option value="{{ $p->id }}" @selected($prodiId === $p->id)>{{ $p->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $label }}">2. Angkatan</label>
            <select name="angkatan" onchange="this.form.semester.value=''; this.form.submit()" class="{{ $input }}" @disabled(!$prodiId)>
                <option value="">— pilih angkatan —</option>
                @foreach($angkatanList as $a)
                <option value="{{ $a->angkatan }}" @selected($angkatan === (int) $a->angkatan)>{{ $a->angkatan }} ({{ $a->jumlah }} mahasiswa)</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $label }}">3. Semester mata kuliah</label>
            <select name="semester" onchange="this.form.submit()" class="{{ $input }}" @disabled(!$angkatan)>
                @for($s = 1; $s <= 8; $s++)
                <option value="{{ $s }}" @selected($semester === $s)>Semester {{ $s }}{{ $semesterOtomatis === $s ? ' (semester berjalan)' : '' }}</option>
                @endfor
            </select>
        </div>
    </form>

    {{-- Langkah 2: centang mata kuliah, isi dosen/kelas/kapasitas --}}
    @if($prodiId && $angkatan)
    <form method="POST" action="{{ route('admin.kelas.generate.store') }}" x-data
          onsubmit="return confirm('Buat kelas untuk ' + this.querySelectorAll('input.mk:checked').length + ' mata kuliah?')">
        @csrf
        <input type="hidden" name="prodi_id" value="{{ $prodiId }}">

        <div class="card-saas dark:bg-gray-800 overflow-x-auto mb-6">
            <div class="px-5 py-3 border-b border-siakad-light dark:border-gray-700 flex items-center justify-between gap-3">
                <h3 class="font-semibold text-siakad-dark dark:text-white">4. Centang mata kuliah yang dibuka, isi kelas, dosen & kapasitas — Semester {{ $semester }}</h3>
                @if($mataKuliah->isNotEmpty())
                <label class="flex items-center gap-2 text-sm text-siakad-secondary">
                    <input type="checkbox" class="rounded" @change="$root.querySelectorAll('input.mk').forEach(c => c.checked = $event.target.checked)">
                    Pilih semua
                </label>
                @endif
            </div>
            @if($mataKuliah->isEmpty())
                <p class="p-5 text-sm text-red-600">Tidak ada mata kuliah semester {{ $semester }} di prodi ini. Pilih semester lain.</p>
            @else
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                        <th class="w-12 py-3 px-5"></th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Kode</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Mata Kuliah</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">SKS</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Kelas yang sudah ada</th>
                        <th class="text-left py-3 px-3 text-xs font-semibold text-siakad-secondary uppercase w-24">Nama kelas</th>
                        <th class="text-left py-3 px-3 text-xs font-semibold text-siakad-secondary uppercase">Dosen pengampu</th>
                        <th class="text-left py-3 px-3 text-xs font-semibold text-siakad-secondary uppercase w-28">Kapasitas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($mataKuliah as $mk)
                    <tr class="border-b border-siakad-light dark:border-gray-700">
                        <td class="py-2 px-5"><input type="checkbox" name="mk[]" value="{{ $mk->id }}" class="mk rounded" @checked(in_array($mk->id, old('mk', [])))></td>
                        <td class="py-2 px-5 text-sm font-mono dark:text-gray-300">{{ $mk->kode_mk }}</td>
                        <td class="py-2 px-5 text-sm dark:text-gray-300">{{ $mk->nama_mk }}</td>
                        <td class="py-2 px-5 text-sm dark:text-gray-300">{{ $mk->sks }}</td>
                        <td class="py-2 px-5 text-sm text-siakad-secondary">{{ $sudahAda[$mk->id] ?? '-' }}</td>
                        <td class="py-2 px-3">
                            <input type="text" name="nama_kelas[{{ $mk->id }}]" value="{{ old("nama_kelas.$mk->id", 'A') }}" maxlength="10" class="input-saas px-3 py-2 text-sm w-20 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300">
                        </td>
                        <td class="py-2 px-3">
                            <select name="dosen[{{ $mk->id }}]" class="input-saas px-3 py-2 text-sm w-full min-w-[12rem] dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300">
                                <option value="">— pilih dosen —</option>
                                @foreach($dosen as $d)
                                <option value="{{ $d->id }}" @selected(old("dosen.$mk->id") == $d->id)>{{ $d->user->name }}{{ $d->prodi_id == $prodiId ? '' : ' (prodi lain)' }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="py-2 px-3">
                            <input type="number" name="kapasitas[{{ $mk->id }}]" value="{{ old("kapasitas.$mk->id", max(40, $jumlahMhs)) }}" min="1" max="1000" class="input-saas px-3 py-2 text-sm w-24 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300">
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>

        @if($mataKuliah->isNotEmpty())
        <div class="card-saas dark:bg-gray-800 p-5 flex flex-wrap items-end gap-4">
            <button type="submit" class="btn-primary-saas px-5 py-2.5 rounded-lg text-sm font-medium">Buat Kelas</button>
            <span class="text-xs text-siakad-secondary">Hanya baris yang dicentang yang dibuat. Jadwal & ruangan diatur di Data Kelas.</span>
        </div>
        @endif
    </form>
    @endif
</x-app-layout>
