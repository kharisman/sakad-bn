<x-app-layout>
    <x-slot name="header">Dokumen Akademik Sementara</x-slot>

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-siakad-secondary dark:text-gray-400">Kelola penerbitan transkrip sementara dan ijazah sementara mahasiswa.</p>
            <div class="mt-2 flex gap-2 text-xs">
                <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-700">Draft {{ $counts['draft'] ?? 0 }}</span>
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-700">Terbit {{ $counts['terbit'] ?? 0 }}</span>
                <span class="rounded-full bg-red-100 px-3 py-1 text-red-700">Dibatalkan {{ $counts['dibatalkan'] ?? 0 }}</span>
            </div>
        </div>
        <a href="{{ route('admin.dokumen-sementara.create') }}" class="btn-primary-saas inline-flex items-center justify-center rounded-lg px-5 py-2.5 text-sm font-semibold">Buat Dokumen</a>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <form method="GET" class="card-saas mb-5 grid gap-3 p-4 md:grid-cols-4 dark:bg-gray-800">
        <input name="q" value="{{ request('q') }}" placeholder="Cari nomor, NIM, atau nama..." class="input-saas px-3 py-2 text-sm md:col-span-2 dark:bg-gray-900 dark:text-white">
        <select name="jenis" class="input-saas px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">
            <option value="">Semua jenis</option>
            <option value="transkrip_sementara" @selected(request('jenis') === 'transkrip_sementara')>Transkrip Sementara</option>
            <option value="ijazah_sementara" @selected(request('jenis') === 'ijazah_sementara')>Ijazah Sementara</option>
        </select>
        <div class="flex gap-2">
            <select name="status" class="input-saas min-w-0 flex-1 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">
                <option value="">Semua status</option>
                @foreach(['draft' => 'Draft', 'terbit' => 'Terbit', 'dibatalkan' => 'Dibatalkan'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-siakad-dark px-4 py-2 text-sm font-semibold text-white">Cari</button>
        </div>
    </form>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="table-saas w-full">
                <thead>
                    <tr class="border-b border-siakad-light bg-siakad-light/30 dark:border-gray-700 dark:bg-gray-900">
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Dokumen</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Mahasiswa</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Tanggal</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-siakad-secondary">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($documents as $document)
                        <tr>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-siakad-dark dark:text-white">{{ $document->nomor_dokumen }}</div>
                                <div class="mt-1 text-xs text-siakad-secondary">{{ $document->jenis === 'transkrip_sementara' ? 'Transkrip Sementara' : 'Ijazah Sementara' }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-medium text-siakad-dark dark:text-white">{{ $document->mahasiswa->user->name }}</div>
                                <div class="text-xs text-siakad-secondary">{{ $document->mahasiswa->nim }} · {{ $document->mahasiswa->prodi->nama_prodi ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-4 text-sm text-siakad-secondary">{{ $document->tanggal_terbit?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-5 py-4">
                                @php $colors = ['draft' => 'bg-gray-100 text-gray-700', 'terbit' => 'bg-emerald-100 text-emerald-700', 'dibatalkan' => 'bg-red-100 text-red-700']; @endphp
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $colors[$document->status] ?? '' }}">{{ ucfirst($document->status) }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <a target="_blank" href="{{ route('admin.dokumen-sementara.print', $document) }}" class="rounded-lg border border-siakad-light px-3 py-2 text-xs font-semibold text-siakad-primary">Cetak</a>
                                    @if($document->status === 'draft')
                                        <a href="{{ route('admin.dokumen-sementara.edit', $document) }}" class="rounded-lg border border-siakad-light px-3 py-2 text-xs font-semibold text-siakad-dark dark:text-white">Edit</a>
                                        <form method="POST" action="{{ route('admin.dokumen-sementara.status', $document) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="terbit">
                                            <button onclick="return confirm('Terbitkan dokumen ini? Data tidak dapat diubah setelah diterbitkan.')" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">Terbitkan</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.dokumen-sementara.destroy', $document) }}">
                                            @csrf @method('DELETE')
                                            <button onclick="return confirm('Hapus draft ini?')" class="rounded-lg px-3 py-2 text-xs font-semibold text-red-600">Hapus</button>
                                        </form>
                                    @elseif($document->status === 'terbit')
                                        <form method="POST" action="{{ route('admin.dokumen-sementara.status', $document) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="dibatalkan">
                                            <button onclick="return confirm('Batalkan dokumen ini?')" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600">Batalkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-sm text-siakad-secondary">Belum ada dokumen yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($documents->hasPages())
            <div class="border-t border-siakad-light px-5 py-4 dark:border-gray-700">{{ $documents->links() }}</div>
        @endif
    </div>
</x-app-layout>
