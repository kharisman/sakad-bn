<x-app-layout>
    <x-slot name="header">E-Learning</x-slot>

    @php
        $input = 'w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-sm';
        $btn = 'px-4 py-2 rounded-lg bg-siakad-primary text-white text-sm font-medium hover:opacity-90';
        $ikon = ['pdf' => '📕', 'file' => '📎', 'link' => '🔗', 'teks' => '📝'];
    @endphp

    <div class="mb-4">
        <a href="{{ route('elearning.index') }}" class="text-sm text-siakad-secondary hover:underline">&larr; Semua mata kuliah</a>
    </div>

    <div class="mb-6 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <p class="text-xs font-mono text-siakad-secondary dark:text-gray-400">{{ $mataKuliah->kode_mk }}</p>
        <h2 class="text-xl font-bold text-siakad-dark dark:text-white">{{ $mataKuliah->nama_mk }}</h2>
        <p class="text-sm text-siakad-secondary dark:text-gray-400">
            {{ $mataKuliah->prodi->nama ?? '-' }} · Semester {{ $mataKuliah->semester }} · {{ $mataKuliah->sks }} SKS
        </p>
    </div>

    @if($errors->any())
        <div class="mb-4 p-4 rounded-lg bg-red-50 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Satu item materi --}}
    @php
        $renderKonten = function ($k) use ($mataKuliah, $ikon, $canEdit, $input, $btn, $topik) {
            return view('elearning.partials.konten', compact('k', 'mataKuliah', 'ikon', 'canEdit', 'input', 'btn', 'topik'))->render();
        };
    @endphp

    {{-- Materi lengkap (tanpa pertemuan) --}}
    <section class="mb-8">
        <h3 class="mb-3 text-lg font-semibold text-siakad-dark dark:text-white">Materi Lengkap</h3>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
            @forelse($materiLengkap as $k)
                {!! $renderKonten($k) !!}
            @empty
                <p class="p-4 text-sm text-siakad-secondary dark:text-gray-400">Belum ada materi lengkap (mis. modul/buku ajar PDF utuh).</p>
            @endforelse
        </div>
    </section>

    {{-- Pertemuan / topik --}}
    <section class="mb-8">
        <h3 class="mb-3 text-lg font-semibold text-siakad-dark dark:text-white">Pertemuan &amp; Topik</h3>

        <div class="space-y-4">
            @forelse($topik as $t)
                <div x-data="{ open: true, edit: false }" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                    <div class="flex items-start gap-3 p-4">
                        <button type="button" @click="open = !open" class="flex-1 text-left min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-siakad-primary">
                                {{ $t->pertemuan_ke ? 'Pertemuan '.$t->pertemuan_ke : 'Topik' }}
                            </p>
                            <p class="font-semibold text-siakad-dark dark:text-white">{{ $t->judul }}</p>
                            @if($t->deskripsi)
                                <p class="mt-1 text-sm text-siakad-secondary dark:text-gray-400 whitespace-pre-line">{{ $t->deskripsi }}</p>
                            @endif
                        </button>
                        @if($canEdit($t))
                            <div class="flex gap-2 text-xs">
                                <button type="button" @click="edit = !edit" class="text-siakad-primary hover:underline">Ubah</button>
                                <form method="POST" action="{{ route('elearning.topik.destroy', [$mataKuliah, $t]) }}"
                                      onsubmit="return confirm('Hapus pertemuan/topik ini beserta semua materinya?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        @endif
                    </div>

                    @if($canEdit($t))
                        <form x-show="edit" x-cloak method="POST" action="{{ route('elearning.topik.update', [$mataKuliah, $t]) }}"
                              class="px-4 pb-4 grid grid-cols-1 md:grid-cols-6 gap-3">
                            @csrf @method('PUT')
                            <input type="number" name="pertemuan_ke" min="1" max="32" value="{{ $t->pertemuan_ke }}" placeholder="Pertemuan ke" class="{{ $input }}">
                            <input type="text" name="judul" value="{{ $t->judul }}" required class="{{ $input }} md:col-span-5">
                            <textarea name="deskripsi" rows="2" placeholder="Deskripsi (opsional)" class="{{ $input }} md:col-span-6">{{ $t->deskripsi }}</textarea>
                            <div class="md:col-span-6"><button type="submit" class="{{ $btn }}">Simpan</button></div>
                        </form>
                    @endif

                    <div x-show="open" class="border-t border-gray-100 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($t->konten as $k)
                            {!! $renderKonten($k) !!}
                        @empty
                            <p class="p-4 text-sm text-siakad-secondary dark:text-gray-400">Belum ada materi pada pertemuan ini.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="p-6 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 text-sm text-siakad-secondary dark:text-gray-400">
                    Belum ada pertemuan atau topik.
                </div>
            @endforelse
        </div>
    </section>

    @if($bisaMengisi)
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Tambah pertemuan/topik --}}
            <form method="POST" action="{{ route('elearning.topik.store', $mataKuliah) }}"
                  class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 space-y-3">
                @csrf
                <h3 class="font-semibold text-siakad-dark dark:text-white">Tambah Pertemuan / Topik</h3>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs text-siakad-secondary mb-1">Pertemuan ke</label>
                        <input type="number" name="pertemuan_ke" min="1" max="32" value="{{ $nextPertemuan <= 32 ? $nextPertemuan : '' }}" class="{{ $input }}">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs text-siakad-secondary mb-1">Judul / topik</label>
                        <input type="text" name="judul" required maxlength="255" placeholder="mis. Pengantar Anatomi" class="{{ $input }}">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-siakad-secondary mb-1">Deskripsi (opsional)</label>
                    <textarea name="deskripsi" rows="3" class="{{ $input }}"></textarea>
                </div>
                <p class="text-xs text-siakad-secondary">Kosongkan "Pertemuan ke" untuk topik umum (bukan pertemuan).</p>
                <button type="submit" class="{{ $btn }}">Tambah</button>
            </form>

            {{-- Tambah materi --}}
            <form method="POST" action="{{ route('elearning.konten.store', $mataKuliah) }}" enctype="multipart/form-data"
                  x-data="{ tipe: '{{ old('tipe', 'pdf') }}' }"
                  class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 space-y-3">
                @csrf
                <h3 class="font-semibold text-siakad-dark dark:text-white">Tambah Materi</h3>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-siakad-secondary mb-1">Letakkan di</label>
                        <select name="topik_id" class="{{ $input }}">
                            <option value="">Materi Lengkap (tanpa pertemuan)</option>
                            @foreach($topik as $t)
                                <option value="{{ $t->id }}" @selected(old('topik_id') == $t->id)>
                                    {{ $t->pertemuan_ke ? 'P'.$t->pertemuan_ke.' – ' : '' }}{{ \Illuminate\Support\Str::limit($t->judul, 40) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-siakad-secondary mb-1">Jenis</label>
                        <select name="tipe" x-model="tipe" class="{{ $input }}">
                            <option value="pdf">PDF</option>
                            <option value="file">File lain (Word, PPT, Excel, gambar, video)</option>
                            <option value="link">Link (YouTube, Google Drive, dll.)</option>
                            <option value="teks">Teks / catatan</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-siakad-secondary mb-1">Judul materi</label>
                    <input type="text" name="judul" required maxlength="255" value="{{ old('judul') }}" class="{{ $input }}">
                </div>
                <div x-show="tipe === 'pdf' || tipe === 'file'">
                    <label class="block text-xs text-siakad-secondary mb-1">File (maks. {{ $maxUploadMb }} MB)</label>
                    <input type="file" name="berkas" :accept="tipe === 'pdf' ? '.pdf' : ''" class="block w-full text-sm">
                </div>
                <div x-show="tipe === 'link'" x-cloak>
                    <label class="block text-xs text-siakad-secondary mb-1">Link</label>
                    <input type="url" name="url" value="{{ old('url') }}" placeholder="https://" class="{{ $input }}">
                </div>
                <div>
                    <label class="block text-xs text-siakad-secondary mb-1" x-text="tipe === 'teks' ? 'Isi' : 'Keterangan (opsional)'"></label>
                    <textarea name="isi" rows="3" class="{{ $input }}">{{ old('isi') }}</textarea>
                </div>
                <button type="submit" class="{{ $btn }}">Unggah / Simpan</button>
            </form>
        </section>
    @endif
</x-app-layout>
