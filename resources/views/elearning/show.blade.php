<x-app-layout>
    <x-slot name="header">E-Learning</x-slot>

    @php
        $input = 'w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-sm';
        $btn = 'px-4 py-2 rounded-lg bg-siakad-primary text-white text-sm font-medium hover:opacity-90';
        $card = 'bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700';
        $ikon = ['pdf' => '📕', 'file' => '📎', 'link' => '🔗', 'teks' => '📝'];
        $renderKonten = function ($k) use ($mataKuliah, $ikon, $canEdit, $input, $btn, $topik) {
            return view('elearning.partials.konten', compact('k', 'mataKuliah', 'ikon', 'canEdit', 'input', 'btn', 'topik'))->render();
        };
        $labelTopik = fn ($t) => ($t->pertemuan_ke ? 'P'.$t->pertemuan_ke.' – ' : '').\Illuminate\Support\Str::limit($t->judul, 45);
    @endphp

    <div class="mb-4">
        <a href="{{ route('elearning.index') }}" class="text-sm text-siakad-secondary hover:underline">&larr; Semua mata kuliah</a>
    </div>

    <div class="mb-6 {{ $card }} p-5">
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

    {{-- ================= Materi lengkap ================= --}}
    <section class="mb-8">
        <h3 class="mb-3 text-lg font-semibold text-siakad-dark dark:text-white">Materi Lengkap</h3>
        <div class="{{ $card }} divide-y divide-gray-100 dark:divide-gray-700">
            @forelse($materiLengkap as $k)
                {!! $renderKonten($k) !!}
            @empty
                <p class="p-4 text-sm text-siakad-secondary dark:text-gray-400">Belum ada materi lengkap (modul/buku ajar PDF utuh atau tulisan).</p>
            @endforelse
        </div>
    </section>

    {{-- ================= Pertemuan & topik ================= --}}
    <section class="mb-8">
        <h3 class="mb-3 text-lg font-semibold text-siakad-dark dark:text-white">Pertemuan &amp; Topik</h3>

        <div class="space-y-6">
            @forelse($pertemuan as $no => $daftarTopik)
                <div x-data="{ open: true }" class="{{ $card }}">
                    <div class="flex items-center gap-3 px-5 py-3 border-b border-gray-100 dark:border-gray-700">
                        <button type="button" @click="open = !open" class="flex-1 text-left">
                            <span class="text-base font-bold text-siakad-primary">{{ $no ? 'Pertemuan '.$no : 'Topik Umum' }}</span>
                            <span class="ml-2 text-xs text-siakad-secondary">{{ $daftarTopik->count() }} topik</span>
                        </button>
                        @if($bisaMengisi)
                            <button type="button" class="text-xs text-siakad-primary hover:underline"
                                    @click="$dispatch('tambah-topik', { pertemuan: {{ $no ?: 'null' }} })">+ Topik</button>
                        @endif
                    </div>

                    <div x-show="open" class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($daftarTopik as $t)
                            <article x-data="{ edit: false }" class="p-5">
                                <div class="flex items-start gap-3">
                                    <h4 class="flex-1 font-semibold text-siakad-dark dark:text-white">{{ $t->judul }}</h4>
                                    @if($canEdit($t))
                                        <div class="flex gap-2 text-xs">
                                            <button type="button" @click="edit = !edit" class="text-siakad-primary hover:underline">Ubah</button>
                                            <form method="POST" action="{{ route('elearning.topik.destroy', [$mataKuliah, $t]) }}"
                                                  onsubmit="return confirm('Hapus topik ini beserta semua materinya?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        </div>
                                    @endif
                                </div>

                                @if($t->isi)
                                    <div x-show="!edit" class="mt-2 rich-content text-siakad-dark dark:text-gray-200">{{ \App\Support\RichText::render($t->isi) }}</div>
                                @endif

                                @if($canEdit($t))
                                    <form x-show="edit" x-cloak method="POST" action="{{ route('elearning.topik.update', [$mataKuliah, $t]) }}" class="mt-3 space-y-3">
                                        @csrf @method('PUT')
                                        <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
                                            <input type="number" name="pertemuan_ke" min="1" max="32" value="{{ $t->pertemuan_ke }}" placeholder="Pertemuan ke" class="{{ $input }}">
                                            <input type="text" name="judul" value="{{ $t->judul }}" required maxlength="255" class="{{ $input }} md:col-span-5">
                                        </div>
                                        <x-rich-editor name="isi" :value="$t->isi" />
                                        <div class="flex gap-2">
                                            <button type="submit" class="{{ $btn }}">Simpan</button>
                                            <button type="button" @click="edit = false" class="px-4 py-2 text-sm text-siakad-secondary">Batal</button>
                                        </div>
                                    </form>
                                @endif

                                @if($t->konten->isNotEmpty())
                                    <div class="mt-3 rounded-lg border border-gray-100 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
                                        @foreach($t->konten as $k)
                                            {!! $renderKonten($k) !!}
                                        @endforeach
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="p-6 {{ $card }} text-sm text-siakad-secondary dark:text-gray-400">Belum ada pertemuan atau topik.</div>
            @endforelse
        </div>
    </section>

    {{-- ================= Form isian ================= --}}
    @if($bisaMengisi)
        <section class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            {{-- Tambah topik --}}
            <form id="form-topik" method="POST" action="{{ route('elearning.topik.store', $mataKuliah) }}"
                  x-data="{ pertemuan: @js(old('pertemuan_ke', $nextPertemuan <= 32 ? $nextPertemuan : null)) }"
                  @tambah-topik.window="pertemuan = $event.detail.pertemuan; $el.scrollIntoView({ behavior: 'smooth' }); $nextTick(() => $refs.judul.focus())"
                  class="{{ $card }} p-5 space-y-3">
                @csrf
                <h3 class="font-semibold text-siakad-dark dark:text-white">Tambah Topik</h3>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs text-siakad-secondary mb-1">Pertemuan ke</label>
                        <input type="number" name="pertemuan_ke" min="1" max="32" x-model="pertemuan" class="{{ $input }}">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs text-siakad-secondary mb-1">Judul topik</label>
                        <input type="text" name="judul" x-ref="judul" required maxlength="255" value="{{ old('judul') }}" placeholder="mis. Pengantar Anatomi" class="{{ $input }}">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-siakad-secondary mb-1">Isi</label>
                    <x-rich-editor name="isi" :value="old('isi')" placeholder="Uraian topik, tujuan pembelajaran, tugas, dll." />
                </div>
                <p class="text-xs text-siakad-secondary">
                    Satu pertemuan bisa berisi beberapa topik: isi nomor pertemuan yang sama.
                    Kosongkan nomor untuk topik umum.
                </p>
                <button type="submit" class="{{ $btn }}">Tambah Topik</button>
            </form>

            {{-- Tambah materi --}}
            <form method="POST" action="{{ route('elearning.konten.store', $mataKuliah) }}" enctype="multipart/form-data"
                  x-data="{ tipe: @js(old('tipe', 'teks')) }"
                  class="{{ $card }} p-5 space-y-3">
                @csrf
                <h3 class="font-semibold text-siakad-dark dark:text-white">Tambah Materi</h3>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-siakad-secondary mb-1">Letakkan di</label>
                        <select name="topik_id" class="{{ $input }}">
                            <option value="">Materi Lengkap</option>
                            @foreach($topik as $t)
                                <option value="{{ $t->id }}" @selected(old('topik_id') == $t->id)>{{ $labelTopik($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-siakad-secondary mb-1">Jenis</label>
                        <select name="tipe" x-model="tipe" class="{{ $input }}">
                            <option value="teks">Tulisan (editor teks)</option>
                            <option value="pdf">PDF</option>
                            <option value="file">File lain (Word, PPT, Excel, gambar, video)</option>
                            <option value="link">Link (YouTube, Google Drive, dll.)</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-siakad-secondary mb-1">Judul materi</label>
                    <input type="text" name="judul" required maxlength="255" value="{{ old('judul') }}" class="{{ $input }}">
                </div>
                <div x-show="tipe === 'pdf' || tipe === 'file'" x-cloak>
                    <label class="block text-xs text-siakad-secondary mb-1">File (maks. {{ $maxUploadMb }} MB)</label>
                    <input type="file" name="berkas" :accept="tipe === 'pdf' ? '.pdf' : ''" class="block w-full text-sm">
                </div>
                <div x-show="tipe === 'link'" x-cloak>
                    <label class="block text-xs text-siakad-secondary mb-1">Link</label>
                    <input type="url" name="url" value="{{ old('url') }}" placeholder="https://" class="{{ $input }}">
                </div>
                <div>
                    <label class="block text-xs text-siakad-secondary mb-1" x-text="tipe === 'teks' ? 'Isi' : 'Keterangan (opsional)'"></label>
                    <x-rich-editor name="isi" :value="old('isi')" height="14rem" />
                </div>
                <button type="submit" class="{{ $btn }}">Simpan Materi</button>
            </form>
        </section>
    @endif
</x-app-layout>
