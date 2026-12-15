<x-app-layout>
    <x-slot name="header">
        Pembayaran Semester
    </x-slot>

    @if(session('success'))<div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="card-saas p-6 dark:bg-gray-800">
            <h3 class="text-lg font-semibold text-siakad-dark dark:text-white mb-4">Wallet Mahasiswa</h3>
            <div class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <span class="text-siakad-secondary dark:text-gray-400">Saldo</span>
                    <span class="font-bold text-siakad-primary">Rp {{ number_format((float) $mahasiswa->saldo, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-siakad-secondary dark:text-gray-400">Biaya Semester</span>
                    <span class="font-semibold text-siakad-dark dark:text-white">Rp {{ number_format((float) $mahasiswa->biaya_semester, 0, ',', '.') }}</span>
                </div>
                <div class="pt-3 border-t border-siakad-light dark:border-gray-700">
                    @if($mahasiswa->hasSaldoMinimum())
                    <span class="inline-flex px-3 py-1 text-xs font-semibold bg-emerald-100 text-emerald-700 rounded-full">KRS terbuka</span>
                    @else
                    <span class="inline-flex px-3 py-1 text-xs font-semibold bg-amber-100 text-amber-700 rounded-full">KRS terkunci</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="card-saas p-6 dark:bg-gray-800 lg:col-span-2">
            <h3 class="text-lg font-semibold text-siakad-dark dark:text-white mb-4">Upload Bukti Transfer</h3>
            <form action="{{ route('mahasiswa.pembayaran.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-siakad-secondary mb-1">Nominal Transfer</label>
                    <input type="number" name="nominal" min="1" step="0.01" value="{{ old('nominal', $mahasiswa->biaya_semester) }}" required class="input-saas w-full dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-siakad-secondary mb-1">Bukti Transfer</label>
                    <input type="file" name="bukti_transfer" accept=".jpg,.jpeg,.png,.pdf" required class="input-saas w-full dark:bg-gray-900 dark:text-white">
                </div>
                <button type="submit" class="btn-primary-saas px-4 py-2.5 rounded-lg text-sm font-medium">Kirim Bukti</button>
            </form>
        </div>
    </div>

    <div class="card-saas overflow-hidden dark:bg-gray-800 mt-6">
        <div class="px-6 py-4 border-b border-siakad-light dark:border-gray-700">
            <h3 class="text-lg font-semibold text-siakad-dark dark:text-white">Riwayat Pembayaran</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900">
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Tanggal</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Semester</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Nominal</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Status</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($pembayaran as $row)
                    <tr>
                        <td class="py-4 px-5 text-sm text-siakad-secondary">{{ $row->created_at->format('d/m/Y H:i') }}</td>
                        <td class="py-4 px-5 text-sm text-siakad-secondary">{{ $row->tahunAkademik?->tahun ?? '-' }} {{ $row->tahunAkademik?->semester ?? '' }}</td>
                        <td class="py-4 px-5 text-sm font-semibold text-siakad-dark dark:text-white">Rp {{ number_format((float) $row->nominal, 0, ',', '.') }}</td>
                        <td class="py-4 px-5">
                            @php $colors = ['pending' => 'bg-amber-100 text-amber-700', 'approved' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-red-100 text-red-700']; @endphp
                            <span class="inline-flex px-2.5 py-1 text-xs font-semibold rounded-full {{ $colors[$row->status] ?? 'bg-gray-100 text-gray-700' }}">{{ ucfirst($row->status) }}</span>
                        </td>
                        <td class="py-4 px-5 text-sm text-siakad-secondary">{{ $row->catatan ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="py-12 text-center text-siakad-secondary">Belum ada pembayaran</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pembayaran->hasPages())<div class="px-6 py-4 border-t border-siakad-light dark:border-gray-700">{{ $pembayaran->links() }}</div>@endif
    </div>
</x-app-layout>
