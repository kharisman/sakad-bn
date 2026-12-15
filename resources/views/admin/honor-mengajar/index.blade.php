<x-app-layout>
    <x-slot name="header">Pembayaran Honor Mengajar</x-slot>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="card-saas p-4 dark:bg-gray-800">
            <p class="text-xs text-siakad-secondary dark:text-gray-400">Menunggu Pembayaran</p>
            <p class="mt-1 text-2xl font-bold text-amber-600">{{ $stats[\App\Models\KehadiranDosen::HONOR_PENDING]?->total ?? 0 }}</p>
        </div>
        <div class="card-saas p-4 dark:bg-gray-800">
            <p class="text-xs text-siakad-secondary dark:text-gray-400">Sudah Dibayar</p>
            <p class="mt-1 text-2xl font-bold text-emerald-600">{{ $stats[\App\Models\KehadiranDosen::HONOR_PAID]?->total ?? 0 }}</p>
        </div>
        <div class="card-saas p-4 dark:bg-gray-800">
            <p class="text-xs text-siakad-secondary dark:text-gray-400">Total Honor Dibayar</p>
            <p class="mt-1 text-xl font-bold text-siakad-primary">Rp {{ number_format((float) ($stats[\App\Models\KehadiranDosen::HONOR_PAID]?->nominal ?? 0), 0, ',', '.') }}</p>
        </div>
    </div>

    <form method="GET" class="mb-6 flex flex-col gap-3 sm:flex-row">
        <input name="search" value="{{ request('search') }}" placeholder="Cari dosen atau mata kuliah..." class="input-saas w-full max-w-md px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white">
        <select name="status" class="input-saas px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white">
            <option value="">Semua Status</option>
            <option value="pending" @selected(request('status') === 'pending')>Menunggu Pembayaran</option>
            <option value="paid" @selected(request('status') === 'paid')>Sudah Dibayar</option>
        </select>
        <button class="btn-primary-saas rounded-lg px-4 py-2.5 text-sm font-medium">Filter</button>
    </form>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900">
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Dosen / Kelas</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Pelaksanaan</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Deskripsi Mengajar</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Verifikasi BAAK</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Pembayaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($honorList as $item)
                    <tr>
                        <td class="px-5 py-4">
                            <div class="text-sm font-semibold text-siakad-dark dark:text-white">{{ $item->dosen->user->name ?? '-' }}</div>
                            <div class="text-xs text-siakad-secondary">{{ $item->kelas?->mataKuliah?->nama_mk ?? '-' }} • Kelas {{ $item->kelas?->nama_kelas ?? '-' }}</div>
                        </td>
                        <td class="px-5 py-4 text-sm text-siakad-secondary">
                            <div>{{ $item->tanggal->format('d M Y') }} • {{ substr($item->jam_masuk, 0, 5) }}–{{ substr($item->jam_keluar, 0, 5) }}</div>
                            <div class="text-xs">Pertemuan {{ $item->pertemuan_ke }} • {{ $item->is_kelas_pengganti ? 'Pengganti' : 'Reguler' }} • {{ $item->ruangan?->kode_ruangan }}</div>
                        </td>
                        <td class="max-w-sm px-5 py-4 text-sm text-siakad-secondary">{{ $item->keterangan }}</td>
                        <td class="px-5 py-4 text-xs text-siakad-secondary">{{ $item->approver->name ?? '-' }}<br>{{ $item->approved_at?->format('d M Y H:i') }}</td>
                        <td class="min-w-[280px] px-5 py-4">
                            @if($item->honor_status === \App\Models\KehadiranDosen::HONOR_PAID)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">Sudah Dibayar</span>
                            <div class="mt-2 text-sm font-semibold text-siakad-dark dark:text-white">Rp {{ number_format((float) $item->honor_amount, 0, ',', '.') }}</div>
                            <div class="text-xs text-siakad-secondary">{{ $item->payer->name ?? '-' }} • {{ $item->paid_at?->format('d M Y H:i') }}</div>
                            @else
                            <form action="{{ route('admin.honor-mengajar.pay', $item) }}" method="POST" class="space-y-2">
                                @csrf
                                <input type="number" name="honor_amount" min="1" step="1" placeholder="Nominal honor" class="input-saas w-full px-3 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                                <input type="text" name="payment_note" maxlength="1000" placeholder="Catatan pembayaran (opsional)" class="input-saas w-full px-3 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white">
                                <button class="btn-primary-saas w-full rounded-lg px-3 py-2 text-sm font-semibold">Catat Pembayaran</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-siakad-secondary">Belum ada honor mengajar yang disetujui BAAK.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($honorList->hasPages())<div class="border-t border-siakad-light px-5 py-4 dark:border-gray-700">{{ $honorList->links() }}</div>@endif
    </div>
</x-app-layout>
