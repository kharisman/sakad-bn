<x-app-layout>
    <x-slot name="header">
        PMB
    </x-slot>

    @php
        $statusOptions = [
            'draft' => 'Draft',
            'submit' => 'Submit',
            'verifikasi' => 'Verifikasi',
            'lulus' => 'Lulus',
            'tidak_lulus' => 'Tidak Lulus',
            'registrasi_ulang' => 'Registrasi Ulang',
        ];
        $statusClasses = [
            'draft' => 'bg-slate-100 text-slate-700 dark:bg-gray-700 dark:text-gray-200',
            'submit' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-200',
            'verifikasi' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-200',
            'lulus' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-200',
            'tidak_lulus' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-200',
            'registrasi_ulang' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-200',
        ];
    @endphp

    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">Kelola pendaftar, verifikasi pembayaran, berkas, dan hasil seleksi PMB.</p>
        <div class="flex flex-col lg:flex-row gap-3">
            <a href="{{ route('admin.tahun-akademik.index') }}" class="btn-ghost-saas px-4 py-2 rounded-lg text-sm font-medium text-center">Atur Periode PMB</a>
            <form method="GET" class="flex flex-col sm:flex-row gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, nomor, email..." class="input-saas px-4 py-2 text-sm w-full sm:w-64">
                <select name="status" class="input-saas px-4 py-2 text-sm w-full sm:w-48">
                    <option value="">Semua Status</option>
                    @foreach($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium">Filter</button>
                @if(request()->anyFilled(['search', 'status']))
                    <a href="{{ route('admin.pmb.index') }}" class="btn-ghost-saas px-4 py-2 rounded-lg text-sm font-medium text-center">Reset</a>
                @endif
            </form>
        </div>
    </div>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Pendaftar</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Pilihan</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Pembayaran</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Seleksi</th>
                        <th class="text-right py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($pendaftar as $item)
                        <tr>
                            <td class="py-4 px-5">
                                <div class="font-semibold text-siakad-dark dark:text-white">{{ $item->nama_lengkap }}</div>
                                <div class="text-xs text-siakad-secondary dark:text-gray-400 font-mono">{{ $item->no_pendaftaran }}</div>
                                <div class="text-xs text-siakad-secondary dark:text-gray-400">{{ $item->email }}</div>
                                <span class="inline-flex mt-2 px-2 py-0.5 text-[10px] font-semibold rounded-full {{ $statusClasses[$item->status] ?? $statusClasses['draft'] }}">
                                    {{ $statusOptions[$item->status] ?? ucfirst($item->status) }}
                                </span>
                            </td>
                            <td class="py-4 px-5 text-sm text-siakad-secondary dark:text-gray-400">
                                <div>{{ $item->prodi1?->nama ?? '-' }}</div>
                                <div class="text-xs">{{ $item->gelombang?->nama_gelombang ?? 'Tanpa gelombang' }}</div>
                                <div class="text-xs">{{ $item->tahunAkademik?->display_name ?? 'Tanpa tahun akademik' }}</div>
                            </td>
                            <td class="py-4 px-5">
                                @php $paymentStatus = $item->pembayaran?->status ?? 'belum'; @endphp
                                <span class="inline-flex px-2 py-0.5 text-[10px] font-semibold rounded-full {{ $paymentStatus === 'valid' ? 'bg-emerald-100 text-emerald-700' : ($paymentStatus === 'ditolak' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ ucfirst(str_replace('_', ' ', $paymentStatus)) }}
                                </span>
                            </td>
                            <td class="py-4 px-5 text-sm text-siakad-secondary dark:text-gray-400">
                                {{ $item->seleksi?->hasil ? ucfirst(str_replace('_', ' ', $item->seleksi->hasil)) : '-' }}
                            </td>
                            <td class="py-4 px-5 text-right">
                                <a href="{{ route('admin.pmb.show', $item) }}" class="inline-flex items-center justify-center px-3 py-2 rounded-lg text-sm font-medium btn-ghost-saas">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-sm text-siakad-secondary dark:text-gray-400">Belum ada data pendaftar PMB.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $pendaftar->links() }}
    </div>
</x-app-layout>
