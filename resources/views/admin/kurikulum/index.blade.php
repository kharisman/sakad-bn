<x-app-layout>
    <x-slot name="header">
        Master Kurikulum
    </x-slot>

    <div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <form action="{{ route('admin.kurikulum.index') }}" method="GET" class="flex flex-col md:flex-row gap-3 w-full lg:w-auto">
            <div class="relative w-full md:w-64">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode / nama / prodi..." class="input-saas w-full pl-10 pr-4 py-2.5">
                <svg class="w-5 h-5 text-siakad-secondary absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>

            <div class="relative min-w-[220px]">
                <select name="prodi_id" onchange="this.form.submit()" class="input-saas w-full pl-4 pr-10 py-2.5 appearance-none cursor-pointer">
                    <option value="">Semua Prodi</option>
                    @foreach($prodiList as $prodi)
                    <option value="{{ $prodi->id }}" {{ (string) request('prodi_id') === (string) $prodi->id ? 'selected' : '' }}>{{ $prodi->nama }}</option>
                    @endforeach
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none text-siakad-secondary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </div>
            </div>

            <div class="relative min-w-[160px]">
                <select name="status" onchange="this.form.submit()" class="input-saas w-full pl-4 pr-10 py-2.5 appearance-none cursor-pointer">
                    <option value="">Semua Status</option>
                    <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none text-siakad-secondary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </div>
            </div>
        </form>

        <button onclick="document.getElementById('createModal').classList.remove('hidden')" class="btn-primary-saas px-4 py-2.5 rounded-lg text-sm font-medium flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
            Tambah Kurikulum
        </button>
    </div>

    <div class="hidden md:block card-saas overflow-hidden dark:bg-gray-800 mb-6">
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider w-16">#</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Kurikulum</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider w-56">Program Studi</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider w-36">Periode</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider w-28">MK</th>
                        <th class="text-center py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider w-28">Status</th>
                        <th class="text-right py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($kurikulum as $idx => $item)
                    <tr class="hover:bg-siakad-light/10 dark:hover:bg-gray-700/30 transition">
                        <td class="py-4 px-5 text-sm text-siakad-secondary dark:text-gray-400">{{ $kurikulum->firstItem() + $idx }}</td>
                        <td class="py-4 px-5">
                            <div class="text-sm font-semibold text-siakad-dark dark:text-white">{{ $item->nama }}</div>
                            <div class="mt-1 flex items-center gap-2">
                                <span class="text-xs font-mono text-siakad-primary dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20 px-2 py-0.5 rounded">{{ $item->kode }}</span>
                                @if($item->keterangan)
                                <span class="text-xs text-siakad-secondary dark:text-gray-400 truncate max-w-xs">{{ $item->keterangan }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-4 px-5">
                            <div class="text-sm font-medium text-siakad-dark dark:text-white">{{ $item->prodi?->nama ?? '-' }}</div>
                        </td>
                        <td class="py-4 px-5 text-center text-sm text-siakad-secondary dark:text-gray-400">
                            {{ $item->tahun_mulai ?? '-' }} - {{ $item->tahun_selesai ?? 'Sekarang' }}
                        </td>
                        <td class="py-4 px-5 text-center">
                            <span class="inline-flex px-2.5 py-1 text-xs font-medium bg-siakad-primary/10 text-siakad-primary dark:bg-blue-500/10 dark:text-blue-400 rounded-full">{{ $item->mata_kuliah_count }}</span>
                        </td>
                        <td class="py-4 px-5 text-center">
                            <span class="inline-flex px-2.5 py-1 text-xs font-medium rounded-full {{ $item->status === 'aktif' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">{{ ucfirst($item->status) }}</span>
                        </td>
                        <td class="py-4 px-5 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button onclick="editKurikulum({{ Illuminate\Support\Js::from([
                                    "id" => $item->id,
                                    "prodi_id" => $item->prodi_id,
                                    "kode" => $item->kode,
                                    "nama" => $item->nama,
                                    "tahun_mulai" => $item->tahun_mulai,
                                    "tahun_selesai" => $item->tahun_selesai,
                                    "status" => $item->status,
                                    "keterangan" => $item->keterangan,
                                ]) }})" class="p-2 text-siakad-secondary hover:text-siakad-primary hover:bg-siakad-primary/10 rounded-lg transition" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <form action="{{ route('admin.kurikulum.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus kurikulum ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 text-siakad-secondary hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Delete">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-siakad-secondary">
                            <p class="mb-2">Belum ada data kurikulum</p>
                            <button onclick="document.getElementById('createModal').classList.remove('hidden')" class="text-sm text-siakad-primary hover:underline">Tambah Kurikulum</button>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-siakad-light dark:border-gray-700 bg-white dark:bg-gray-800">
            {{ $kurikulum->links() }}
        </div>
    </div>

    <div class="md:hidden space-y-4 mb-6">
        @forelse($kurikulum as $item)
        <div class="card-saas p-4 dark:bg-gray-800">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="inline-flex px-2.5 py-1 text-xs font-semibold bg-blue-50 text-siakad-primary dark:bg-blue-900/20 dark:text-blue-400 rounded-md font-mono mb-2">{{ $item->kode }}</span>
                    <h4 class="font-bold text-siakad-dark dark:text-white">{{ $item->nama }}</h4>
                    <p class="text-xs text-siakad-secondary dark:text-gray-400 mt-1">{{ $item->prodi?->nama ?? '-' }}</p>
                </div>
                <span class="inline-flex px-2.5 py-1 text-xs font-medium rounded-full {{ $item->status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ ucfirst($item->status) }}</span>
            </div>
            <div class="grid grid-cols-2 gap-3 my-4">
                <div class="bg-gray-50 dark:bg-gray-700/50 p-2 rounded-lg text-center">
                    <span class="block text-[10px] text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Periode</span>
                    <span class="font-bold text-siakad-dark dark:text-white">{{ $item->tahun_mulai ?? '-' }}</span>
                </div>
                <div class="bg-gray-50 dark:bg-gray-700/50 p-2 rounded-lg text-center">
                    <span class="block text-[10px] text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Mata Kuliah</span>
                    <span class="font-bold text-siakad-primary dark:text-blue-400">{{ $item->mata_kuliah_count }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2 pt-3 border-t border-siakad-light dark:border-gray-700">
                <button onclick="editKurikulum({{ Illuminate\Support\Js::from([
                    "id" => $item->id,
                    "prodi_id" => $item->prodi_id,
                    "kode" => $item->kode,
                    "nama" => $item->nama,
                    "tahun_mulai" => $item->tahun_mulai,
                    "tahun_selesai" => $item->tahun_selesai,
                    "status" => $item->status,
                    "keterangan" => $item->keterangan,
                ]) }})" class="flex-1 py-2 text-sm font-medium text-siakad-secondary bg-siakad-light/50 dark:bg-gray-700 dark:text-gray-300 rounded-lg hover:bg-siakad-light hover:text-siakad-primary transition text-center">
                    Edit
                </button>
                <form action="{{ route('admin.kurikulum.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus kurikulum ini?')" class="flex-1">
                    @csrf @method('DELETE')
                    <button type="submit" class="w-full py-2 text-sm font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition">Hapus</button>
                </form>
            </div>
        </div>
        @empty
        <div class="card-saas p-8 text-center">
            <p class="text-siakad-secondary dark:text-gray-400 mb-2">Belum ada data kurikulum</p>
            <button onclick="document.getElementById('createModal').classList.remove('hidden')" class="text-sm text-siakad-primary hover:underline">Tambah Kurikulum</button>
        </div>
        @endforelse
    </div>

    @if($kurikulum->hasPages())
    <div class="md:hidden card-saas px-5 py-4 border-t border-siakad-light dark:border-gray-700 dark:bg-gray-800 mb-6">
        {{ $kurikulum->links() }}
    </div>
    @endif

    @include('admin.kurikulum.partials.form-modal', ['mode' => 'create'])
    @include('admin.kurikulum.partials.form-modal', ['mode' => 'edit'])

    <script>
        function editKurikulum(data) {
            document.getElementById('editForm').action = `/admin/kurikulum/${data.id}`;
            document.getElementById('editKode').value = data.kode || '';
            document.getElementById('editNama').value = data.nama || '';
            document.getElementById('editTahunMulai').value = data.tahun_mulai || '';
            document.getElementById('editTahunSelesai').value = data.tahun_selesai || '';
            document.getElementById('editStatus').value = data.status || 'aktif';
            document.getElementById('editKeterangan').value = data.keterangan || '';
            document.getElementById('editProdiSelect').value = data.prodi_id || '';
            document.getElementById('editModal').classList.remove('hidden');
        }
    </script>
</x-app-layout>
