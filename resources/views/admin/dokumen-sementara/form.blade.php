<x-app-layout>
    <x-slot name="header">{{ $document->exists ? 'Edit Draft Dokumen' : 'Buat Dokumen Akademik Sementara' }}</x-slot>

    <div class="mx-auto max-w-4xl">
        <a href="{{ route('admin.dokumen-sementara.index') }}" class="mb-5 inline-flex text-sm font-semibold text-siakad-primary">← Kembali ke daftar</a>

        @if($errors->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ $document->exists ? route('admin.dokumen-sementara.update', $document) : route('admin.dokumen-sementara.store') }}" class="card-saas p-6 dark:bg-gray-800">
            @csrf
            @if($document->exists) @method('PUT') @endif

            <div class="grid gap-5 md:grid-cols-2">
                <label class="block">
                    <span class="mb-2 block text-sm font-semibold text-siakad-dark dark:text-white">Jenis Dokumen *</span>
                    <select name="jenis" required class="input-saas w-full px-3 py-2.5 dark:bg-gray-900 dark:text-white">
                        <option value="transkrip_sementara" @selected(old('jenis', $document->jenis) === 'transkrip_sementara')>Transkrip Sementara</option>
                        <option value="ijazah_sementara" @selected(old('jenis', $document->jenis) === 'ijazah_sementara')>Ijazah Sementara</option>
                    </select>
                </label>
                <label class="block">
                    <span class="mb-2 block text-sm font-semibold text-siakad-dark dark:text-white">Nomor Dokumen *</span>
                    <input name="nomor_dokumen" value="{{ old('nomor_dokumen', $document->nomor_dokumen) }}" required maxlength="100" placeholder="Contoh: 001/BAAK/TS/VII/2026" class="input-saas w-full px-3 py-2.5 dark:bg-gray-900 dark:text-white">
                </label>
                <label class="block md:col-span-2">
                    <span class="mb-2 block text-sm font-semibold text-siakad-dark dark:text-white">Mahasiswa *</span>
                    <select name="mahasiswa_id" required class="input-saas w-full px-3 py-2.5 dark:bg-gray-900 dark:text-white">
                        <option value="">Pilih mahasiswa</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" @selected((string) old('mahasiswa_id', $document->mahasiswa_id) === (string) $student->id)>
                                {{ $student->nim }} — {{ $student->user->name }} ({{ $student->prodi->nama_prodi ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                    <span class="mt-1 block text-xs text-siakad-secondary">Nilai mahasiswa akan disalin sebagai snapshot saat draft disimpan.</span>
                </label>
                <label class="block">
                    <span class="mb-2 block text-sm font-semibold text-siakad-dark dark:text-white">Tanggal Terbit</span>
                    <input type="date" name="tanggal_terbit" value="{{ old('tanggal_terbit', $document->tanggal_terbit?->format('Y-m-d')) }}" class="input-saas w-full px-3 py-2.5 dark:bg-gray-900 dark:text-white">
                </label>
                <label class="block">
                    <span class="mb-2 block text-sm font-semibold text-siakad-dark dark:text-white">Tanggal Lulus</span>
                    <input type="date" name="tanggal_lulus" value="{{ old('tanggal_lulus', $document->tanggal_lulus?->format('Y-m-d')) }}" class="input-saas w-full px-3 py-2.5 dark:bg-gray-900 dark:text-white">
                </label>
                <label class="block">
                    <span class="mb-2 block text-sm font-semibold text-siakad-dark dark:text-white">Nomor SK Yudisium</span>
                    <input name="nomor_sk_yudisium" value="{{ old('nomor_sk_yudisium', $document->nomor_sk_yudisium) }}" maxlength="150" class="input-saas w-full px-3 py-2.5 dark:bg-gray-900 dark:text-white">
                </label>
                <label class="block">
                    <span class="mb-2 block text-sm font-semibold text-siakad-dark dark:text-white">Gelar</span>
                    <input name="gelar" value="{{ old('gelar', $document->gelar) }}" maxlength="100" placeholder="Contoh: Sarjana Komputer (S.Kom.)" class="input-saas w-full px-3 py-2.5 dark:bg-gray-900 dark:text-white">
                </label>
                <label class="block md:col-span-2">
                    <span class="mb-2 block text-sm font-semibold text-siakad-dark dark:text-white">Judul Tugas Akhir</span>
                    <input name="judul_tugas_akhir" value="{{ old('judul_tugas_akhir', $document->judul_tugas_akhir) }}" maxlength="255" class="input-saas w-full px-3 py-2.5 dark:bg-gray-900 dark:text-white">
                </label>
                <label class="block md:col-span-2">
                    <span class="mb-2 block text-sm font-semibold text-siakad-dark dark:text-white">Catatan</span>
                    <textarea name="catatan" rows="3" maxlength="2000" class="input-saas w-full px-3 py-2.5 dark:bg-gray-900 dark:text-white">{{ old('catatan', $document->catatan) }}</textarea>
                </label>
            </div>

            <div class="mt-6 flex justify-end gap-3 border-t border-siakad-light pt-5 dark:border-gray-700">
                <a href="{{ route('admin.dokumen-sementara.index') }}" class="rounded-lg border border-siakad-light px-5 py-2.5 text-sm font-semibold text-siakad-secondary">Batal</a>
                <button class="btn-primary-saas rounded-lg px-5 py-2.5 text-sm font-semibold">Simpan Draft</button>
            </div>
        </form>
    </div>
</x-app-layout>
