<x-app-layout>
    <x-slot name="header">Kehadiran Mengajar</x-slot>

    @php
        $totalKehadiran = array_sum($stats);
    @endphp

    @if($errors->any())
    <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card-saas p-6 lg:col-span-2 dark:bg-gray-800">
            @if($pendingCheckout)
            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">Sedang Check-in</span>
                    <h2 class="mt-3 text-xl font-bold text-siakad-dark dark:text-white">Lengkapi Absensi Keluar</h2>
                    <p class="mt-1 text-sm text-siakad-secondary dark:text-gray-400">Masuk {{ $pendingCheckout->tanggal->format('d M Y') }} pukul {{ substr($pendingCheckout->jam_masuk, 0, 5) }}. Detail kelas dicatat saat keluar.</p>
                </div>
            </div>

            <form action="{{ route('dosen.kehadiran.checkout', $pendingCheckout) }}" method="POST" class="space-y-5">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium text-siakad-dark dark:text-gray-300">Kelas yang Diajar *</label>
                    <select name="kelas_id" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                        <option value="">Pilih mata kuliah dan kelas</option>
                        @foreach($kelasList as $kelas)
                        <option value="{{ $kelas->id }}" @selected(old('kelas_id') == $kelas->id)>
                            {{ $kelas->mataKuliah->kode_mk }} — {{ $kelas->mataKuliah->nama_mk }} (Kelas {{ $kelas->nama_kelas }})
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-siakad-dark dark:text-gray-300">Jenis Pelaksanaan *</label>
                        <select name="is_kelas_pengganti" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                            <option value="0" @selected(old('is_kelas_pengganti', '0') === '0')>Kelas Reguler</option>
                            <option value="1" @selected(old('is_kelas_pengganti') === '1')>Kelas Pengganti</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-siakad-dark dark:text-gray-300">Pertemuan Ke *</label>
                        <select name="pertemuan_ke" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                            @for($nomor = 1; $nomor <= 16; $nomor++)
                            <option value="{{ $nomor }}" @selected((int) old('pertemuan_ke') === $nomor)>Pertemuan {{ $nomor }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-siakad-dark dark:text-gray-300">Ruang Kelas *</label>
                    <select name="ruangan_id" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                        <option value="">Pilih ruangan</option>
                        @foreach($ruanganList as $ruangan)
                        <option value="{{ $ruangan->id }}" @selected(old('ruangan_id') == $ruangan->id)>{{ $ruangan->kode_ruangan }} — {{ $ruangan->nama_ruangan }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-siakad-dark dark:text-gray-300">Keterangan *</label>
                    <textarea name="keterangan" rows="4" maxlength="1000" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" placeholder="Materi/kegiatan yang dilaksanakan dan catatan tambahan..." required>{{ old('keterangan') }}</textarea>
                </div>

                <div class="flex justify-end">
                    <button class="btn-primary-saas rounded-lg px-5 py-2.5 text-sm font-semibold">Absen Keluar Sekarang</button>
                </div>
            </form>
            @else
            <div class="flex min-h-[320px] flex-col items-center justify-center text-center">
                <div class="flex h-16 w-16 items-center justify-center rounded-full bg-siakad-primary/10 text-siakad-primary">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <h2 class="mt-4 text-xl font-bold text-siakad-dark dark:text-white">Absensi Masuk</h2>
                <p class="mt-2 max-w-md text-sm text-siakad-secondary dark:text-gray-400">Absensi masuk dapat dilakukan kapan saja. Mata kuliah, kelas pengganti, pertemuan, ruangan, dan keterangan diisi saat absensi keluar.</p>
                <form action="{{ route('dosen.kehadiran.store') }}" method="POST" class="mt-6 w-full max-w-sm space-y-4">
                    @csrf
                    <select name="status" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                        @foreach(\App\Models\KehadiranDosen::getStatusList() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <textarea name="keterangan" rows="2" maxlength="1000" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" placeholder="Catatan masuk (opsional)"></textarea>
                    <button class="btn-primary-saas w-full rounded-lg px-5 py-3 text-sm font-semibold">Absen Masuk Sekarang</button>
                </form>
            </div>
            @endif
        </section>

        <aside class="card-saas p-5 dark:bg-gray-800">
            <h3 class="font-semibold text-siakad-dark dark:text-white">Ringkasan Bulan Ini</h3>
            <div class="mt-5 space-y-3">
                @foreach(\App\Models\KehadiranDosen::getStatusList() as $value => $label)
                <div class="flex items-center justify-between rounded-lg bg-siakad-light/30 px-3 py-2.5 dark:bg-gray-700/40">
                    <span class="text-sm text-siakad-secondary dark:text-gray-300">{{ $label }}</span>
                    <span class="font-semibold text-siakad-dark dark:text-white">{{ $stats[$value] ?? 0 }}</span>
                </div>
                @endforeach
            </div>
            <div class="mt-5 flex items-center justify-between border-t border-siakad-light pt-4 dark:border-gray-700">
                <span class="text-sm font-medium text-siakad-dark dark:text-white">Total</span>
                <span class="text-xl font-bold text-siakad-primary">{{ $totalKehadiran }}</span>
            </div>
        </aside>
    </div>

    <section class="card-saas mt-6 overflow-hidden dark:bg-gray-800">
        <div class="flex flex-col gap-3 border-b border-siakad-light px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-700">
            <h3 class="font-semibold text-siakad-dark dark:text-white">Riwayat Kehadiran</h3>
            <form method="GET" class="flex gap-2">
                <select name="month" class="input-saas px-3 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white">
                    @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected($month == $m)>{{ \Carbon\Carbon::create()->month($m)->locale('id')->monthName }}</option>
                    @endfor
                </select>
                <select name="year" class="input-saas px-3 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white">
                    @for($y = now()->year; $y >= now()->year - 2; $y--)
                    <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
                    @endfor
                </select>
                <button class="btn-primary-saas rounded-lg px-4 py-2 text-sm font-medium">Tampilkan</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900">
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Tanggal</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Kelas</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-siakad-secondary">Pertemuan</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold uppercase text-siakad-secondary">Masuk–Keluar</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Ruangan / Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($riwayat as $item)
                    <tr>
                        <td class="px-5 py-4 text-sm text-siakad-dark dark:text-white">{{ $item->tanggal->format('d M Y') }}</td>
                        <td class="px-5 py-4">
                            <div class="text-sm font-medium text-siakad-dark dark:text-white">{{ $item->kelas?->mataKuliah?->nama_mk ?? 'Belum check-out' }}</div>
                            @if($item->kelas)<div class="text-xs text-siakad-secondary">Kelas {{ $item->kelas->nama_kelas }} • {{ $item->is_kelas_pengganti ? 'Pengganti' : 'Reguler' }}</div>@endif
                        </td>
                        <td class="px-5 py-4 text-center text-sm text-siakad-secondary">{{ $item->pertemuan_ke ?? $item->pertemuan?->pertemuan_ke ?? '-' }}</td>
                        <td class="px-5 py-4 text-center text-sm text-siakad-secondary">{{ $item->jam_masuk ? substr($item->jam_masuk, 0, 5) : '-' }}–{{ $item->jam_keluar ? substr($item->jam_keluar, 0, 5) : '-' }}</td>
                        <td class="px-5 py-4 text-sm text-siakad-secondary">
                            <div>{{ $item->ruangan?->kode_ruangan ?? '-' }}</div>
                            <div class="max-w-sm truncate text-xs">{{ $item->keterangan ?? '-' }}</div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-siakad-secondary">Belum ada data kehadiran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
