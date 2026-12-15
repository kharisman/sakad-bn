<x-app-layout>
    <x-slot name="header">Pengaturan Huruf Nilai</x-slot>

    <div class="mb-6">
        <p class="text-sm text-siakad-secondary dark:text-gray-400">Atur rentang nilai A sampai E. Sistem hanya menggunakan A, B, C, D, dan E tanpa tanda plus atau minus.</p>
    </div>

    @if($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.grade-scales.update') }}" class="card-saas overflow-hidden dark:bg-gray-800">
        @csrf
        @method('PUT')
        <div class="overflow-x-auto">
            <table class="table-saas w-full">
                <thead>
                    <tr class="border-b border-siakad-light bg-siakad-light/30 dark:border-gray-700 dark:bg-gray-900">
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Huruf</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Nilai Minimum</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Nilai Maksimum</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-siakad-secondary">Bobot</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @foreach($scales as $scale)
                        <tr>
                            <td class="px-5 py-4"><span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-siakad-primary font-bold text-white">{{ $scale->letter }}</span></td>
                            <td class="px-5 py-4"><input type="number" name="scales[{{ $scale->letter }}][min_score]" value="{{ old("scales.{$scale->letter}.min_score", $scale->min_score) }}" min="0" max="100" step="0.01" required class="input-saas w-32 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white"></td>
                            <td class="px-5 py-4"><input type="number" name="scales[{{ $scale->letter }}][max_score]" value="{{ old("scales.{$scale->letter}.max_score", $scale->max_score) }}" min="0" max="100" step="0.01" required class="input-saas w-32 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white"></td>
                            <td class="px-5 py-4"><input type="number" name="scales[{{ $scale->letter }}][weight]" value="{{ old("scales.{$scale->letter}.weight", $scale->weight) }}" min="0" max="4" step="0.01" required class="input-saas w-32 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between border-t border-siakad-light px-6 py-4 dark:border-gray-700">
            <p class="text-xs text-siakad-secondary">Perubahan akan mengonversi ulang seluruh nilai angka mahasiswa.</p>
            <button type="submit" class="btn-primary-saas rounded-lg px-5 py-2.5 text-sm font-semibold">Simpan Pengaturan</button>
        </div>
    </form>
</x-app-layout>
