<x-app-layout>
    @php $bolehUbah = in_array(auth()->user()->effectiveRole(), ['superadmin', 'admin'], true); @endphp
    <x-slot name="header">
        Gelombang PMB
    </x-slot>

    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="mb-6 flex items-center justify-between gap-4">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">{{ $bolehUbah ? 'Atur waktu pembukaan, tahun akademik tujuan, biaya, dan status PMB.' : 'Daftar periode/gelombang PMB (hanya lihat).' }}</p>
        <a href="{{ route('admin.pmb.index') }}" class="btn-ghost-saas px-4 py-2 rounded-lg text-sm font-medium">Pendaftar</a>
    </div>

    <div class="{{ $bolehUbah ? 'grid grid-cols-1 xl:grid-cols-3 gap-6' : '' }}">
        @if($bolehUbah)
        <div class="card-saas p-5 dark:bg-gray-800">
            <h3 class="font-semibold text-siakad-dark dark:text-white mb-4">Tambah Gelombang</h3>
            <form method="POST" action="{{ route('admin.pmb.gelombang.store') }}" class="space-y-3">
                @csrf
                @include('admin.pmb.gelombang.partials.form', ['gelombangItem' => null])
                <button class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium w-full">Simpan</button>
            </form>
        </div>
        @endif

        <div class="{{ $bolehUbah ? 'xl:col-span-2' : '' }} card-saas overflow-hidden dark:bg-gray-800">
            <div class="overflow-x-auto">
                <table class="w-full table-saas">
                    <thead>
                        <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                            <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Gelombang</th>
                            <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Periode</th>
                            <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Biaya</th>
                            @if($bolehUbah)<th class="text-right py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase tracking-wider">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                        @forelse($gelombang as $item)
                            <tr>
                                <td class="py-4 px-5">
                                    <div class="font-semibold text-siakad-dark dark:text-white">{{ $item->nama_gelombang }}</div>
                                    <div class="text-xs text-siakad-secondary dark:text-gray-400">{{ $item->tahunAkademik?->display_name ?? $item->tahun_ajaran }}</div>
                                    <span class="inline-flex mt-2 px-2 py-0.5 text-[10px] font-semibold rounded-full {{ $item->status === 'aktif' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                    @if($item->isOpen())
                                        <span class="inline-flex mt-2 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-blue-100 text-blue-700">
                                            Sedang dibuka
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-5 text-sm text-siakad-secondary dark:text-gray-400">
                                    {{ optional($item->tanggal_mulai)->format('d M Y') }} - {{ optional($item->tanggal_selesai)->format('d M Y') }}
                                </td>
                                <td class="py-4 px-5 text-sm">
                                    <div>Pendaftaran: Rp {{ number_format($item->biaya_pendaftaran, 0, ',', '.') }}</div>
                                    <div class="mt-1 text-xs text-siakad-secondary dark:text-gray-400">SPP/semester: Rp {{ number_format($item->biaya_spp_semester, 0, ',', '.') }}</div>
                                </td>
                                @if($bolehUbah)
                                <td class="py-4 px-5">
                                    <details class="group">
                                        <summary class="cursor-pointer text-right text-sm text-blue-600 hover:underline list-none">Edit</summary>
                                        <div class="mt-3 p-4 rounded-lg border border-siakad-light dark:border-gray-700 bg-white dark:bg-gray-900 text-left">
                                            <form method="POST" action="{{ route('admin.pmb.gelombang.update', $item) }}" class="space-y-3">
                                                @csrf
                                                @method('PUT')
                                                @include('admin.pmb.gelombang.partials.form', ['gelombangItem' => $item])
                                                <div class="flex gap-2">
                                                    <button class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium">Update</button>
                                                </div>
                                            </form>
                                            <form method="POST" action="{{ route('admin.pmb.gelombang.destroy', $item) }}" class="mt-3" onsubmit="return confirm('Hapus gelombang ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="text-sm text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        </div>
                                    </details>
                                </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bolehUbah ? 4 : 3 }}" class="py-12 text-center text-sm text-siakad-secondary dark:text-gray-400">Belum ada gelombang PMB.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-4">
        {{ $gelombang->links() }}
    </div>
</x-app-layout>
