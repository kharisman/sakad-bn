<x-app-layout>
    <x-slot name="header">
        Monitoring Kurikulum
    </x-slot>

    <div class="mb-6">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">{{ $prodi->nama }}</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @forelse($kurikulum as $item)
        <div class="card-saas p-6 dark:bg-gray-800">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="font-bold text-siakad-dark dark:text-white">{{ $item->nama }}</h3>
                    <p class="text-sm text-siakad-secondary dark:text-gray-400">{{ $item->kode }} • {{ $item->tahun_mulai }}{{ $item->tahun_selesai ? ' - '.$item->tahun_selesai : '' }}</p>
                </div>
                <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full {{ $item->status === 'aktif' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ ucfirst($item->status) }}</span>
            </div>
            <div class="mt-5 flex items-center justify-between">
                <span class="text-sm text-siakad-secondary dark:text-gray-400">Mata kuliah</span>
                <span class="text-lg font-bold text-siakad-dark dark:text-white">{{ $item->mata_kuliah_count }}</span>
            </div>
            @if($item->keterangan)
            <p class="mt-4 text-sm text-siakad-secondary dark:text-gray-400">{{ $item->keterangan }}</p>
            @endif
        </div>
        @empty
        <div class="card-saas p-8 text-sm text-siakad-secondary dark:text-gray-400 dark:bg-gray-800">Belum ada data kurikulum.</div>
        @endforelse
    </div>
</x-app-layout>
