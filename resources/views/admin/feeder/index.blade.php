<x-app-layout>
    <x-slot name="header">
        Mapping Feeder PDDikti
    </x-slot>

    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">{{ session('success') }}</div>
    @endif

    <div class="mb-6">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">
            Peta data lokal SIAKAD ke ID/kode Feeder. Export JSON dapat dipakai sebagai payload awal sebelum integrasi Neo Feeder.
        </p>
    </div>

    <div class="mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            @foreach($entities as $key => $label)
            <a href="{{ route('admin.feeder.index', ['entity' => $key]) }}"
               class="px-3 py-2 rounded-lg text-sm font-medium {{ $entity === $key ? 'bg-siakad-primary text-white' : 'bg-white dark:bg-gray-800 text-siakad-secondary dark:text-gray-300 border border-siakad-light dark:border-gray-700' }}">
                {{ $label }}
            </a>
            @endforeach
        </div>
        <a href="{{ route('admin.feeder.export', ['entity' => $entity]) }}" target="_blank"
           class="btn-ghost-saas px-4 py-2 rounded-lg text-sm font-medium border border-siakad-light dark:border-gray-700 bg-white dark:bg-gray-800 dark:text-white text-center">
            Export JSON
        </a>
    </div>

    <form action="{{ route('admin.feeder.update') }}" method="POST" class="card-saas overflow-hidden dark:bg-gray-800">
        @csrf @method('PUT')
        <input type="hidden" name="entity" value="{{ $entity }}">

        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900 border-b border-siakad-light dark:border-gray-700">
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase w-16">#</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase">Data Lokal</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase w-56">Feeder ID</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase w-48">Kode Feeder</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary dark:text-gray-400 uppercase w-64">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($rows as $index => $row)
                    @php $mapping = $mappings->get($row->id); @endphp
                    <tr>
                        <td class="py-4 px-5 text-sm text-siakad-secondary dark:text-gray-400">{{ $index + 1 }}</td>
                        <td class="py-4 px-5">
                            @include('admin.feeder.partials.local-row', ['entity' => $entity, 'row' => $row])
                        </td>
                        <td class="py-4 px-5">
                            <input type="text" name="mappings[{{ $row->id }}][feeder_id]" value="{{ old("mappings.{$row->id}.feeder_id", $mapping?->feeder_id) }}" class="input-saas w-full px-3 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white">
                        </td>
                        <td class="py-4 px-5">
                            <input type="text" name="mappings[{{ $row->id }}][feeder_code]" value="{{ old("mappings.{$row->id}.feeder_code", $mapping?->feeder_code) }}" class="input-saas w-full px-3 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white">
                        </td>
                        <td class="py-4 px-5">
                            <input type="text" name="mappings[{{ $row->id }}][notes]" value="{{ old("mappings.{$row->id}.notes", $mapping?->notes) }}" class="input-saas w-full px-3 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white">
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center text-siakad-secondary dark:text-gray-400">Tidak ada data lokal untuk entitas ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-siakad-light dark:border-gray-700 flex justify-end">
            <button type="submit" class="btn-primary-saas px-5 py-2.5 rounded-lg text-sm font-semibold">
                Simpan Mapping
            </button>
        </div>
    </form>
</x-app-layout>
