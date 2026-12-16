<x-app-layout>
    <x-slot name="header">E-Learning</x-slot>

    @php
        $input = 'w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white text-sm';
        $btn = 'px-4 py-2 rounded-lg bg-siakad-primary text-white text-sm font-medium hover:opacity-90';
        $card = 'bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700';
        $ikon = ['pdf' => '📕', 'file' => '📎', 'link' => '🔗', 'teks' => '📝'];
        $adaLengkap = $materiLengkap->isNotEmpty();
        $renderKonten = function ($k) use ($mataKuliah, $ikon, $canEdit, $input, $btn, $topik, $adaLengkap) {
            return view('elearning.partials.konten', compact('k', 'mataKuliah', 'ikon', 'canEdit', 'input', 'btn', 'topik', 'adaLengkap'))->render();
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

    @php
        $bukaAwal = old('_form') ? null : (session()->has('buka') ? session('buka') : ($pertemuan->filter(fn ($d) => $d->isNotEmpty())->keys()->first() ?? $pertemuan->keys()->first()));
    @endphp

    <div x-data="{
            buka: @js($bukaAwal),
            modal: @js(old('_form')),
            pertemuanKe: @js(old('pertemuan_ke')),
            topikId: @js(old('topik_id', '')),
            baru: false,
            tambahTopik(no, baru = false) { this.pertemuanKe = no || null; this.baru = baru; this.modal = 'topik'; },
            tambahMateri(id) { this.topikId = id || ''; this.modal = 'materi'; },
         }"
         @keydown.escape.window="modal = null">

    {{-- ================= Materi lengkap ================= --}}
    <section class="mb-8">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h3 class="text-lg font-semibold text-siakad-dark dark:text-white">Materi Lengkap</h3>
            @if($bisaMengisi && $materiLengkap->isEmpty())
                <button type="button" @click="tambahMateri('')" class="text-sm text-siakad-primary font-medium hover:underline">+ Materi Lengkap</button>
            @endif
        </div>
        <div class="{{ $card }} divide-y divide-gray-100 dark:divide-gray-700">
            @forelse($materiLengkap as $k)
                {!! $renderKonten($k) !!}
            @empty
                <p class="p-4 text-sm text-siakad-secondary dark:text-gray-400">Belum ada materi lengkap (modul/buku ajar PDF utuh atau tulisan).</p>
            @endforelse
        </div>
    </section>

    {{-- ================= Pertemuan (accordion) ================= --}}
    <section class="mb-8">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h3 class="text-lg font-semibold text-siakad-dark dark:text-white">Pertemuan</h3>
            @if($bisaMengisi && $nextPertemuan <= 32)
                <button type="button" @click="tambahTopik({{ $nextPertemuan }}, true)" class="{{ $btn }}">+ Tambah Pertemuan</button>
            @endif
        </div>

        <div class="space-y-3">
            @forelse($pertemuan as $no => $daftarTopik)
                <div class="{{ $card }} overflow-hidden">
                    <button type="button" @click="buka = (buka === {{ $no }} ? null : {{ $no }})"
                            class="w-full flex items-center gap-3 px-5 py-4 text-left hover:bg-gray-50 dark:hover:bg-gray-700/40">
                        <svg class="w-4 h-4 text-siakad-secondary transition-transform" :class="buka === {{ $no }} ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        <span class="flex-1">
                            <span class="block font-bold {{ $daftarTopik->isEmpty() ? 'text-siakad-secondary' : 'text-siakad-primary' }}">{{ $no ? 'Pertemuan '.$no : 'Topik Umum' }}</span>
                            <span class="block text-xs text-siakad-secondary truncate">
                                {{ $daftarTopik->isEmpty() ? 'Belum ada topik' : $daftarTopik->pluck('judul')->implode(' · ') }}
                            </span>
                        </span>
                        <span class="text-xs text-siakad-secondary whitespace-nowrap">{{ $daftarTopik->count() }} topik · {{ $daftarTopik->sum(fn ($t) => $t->konten->count()) }} materi</span>
                    </button>

                    <div x-show="buka === {{ $no }}" x-cloak class="border-t border-gray-100 dark:border-gray-700">
                        @foreach($daftarTopik as $t)
                            <article x-data="{ edit: false }" class="p-5 border-b border-gray-100 dark:border-gray-700">
                                <div class="flex items-start gap-3">
                                    <h4 class="flex-1 font-semibold text-siakad-dark dark:text-white">{{ $t->judul }}</h4>
                                    <div class="flex gap-3 text-xs">
                                        @if($bisaMengisi)
                                            <button type="button" @click="tambahMateri({{ $t->id }})" class="text-siakad-primary hover:underline">+ Materi</button>
                                        @endif
                                        @if($canEdit($t))
                                            <button type="button" @click="edit = !edit" class="text-siakad-primary hover:underline">Ubah</button>
                                            <form method="POST" action="{{ route('elearning.topik.destroy', [$mataKuliah, $t]) }}"
                                                  onsubmit="return confirm('Hapus topik ini beserta semua materinya?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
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

                        @if($bisaMengisi)
                            <div class="px-5 py-3">
                                <button type="button" @click="tambahTopik({{ $no ?: 'null' }})" class="text-sm text-siakad-primary font-medium hover:underline">
                                    + Tambah topik di {{ $no ? 'Pertemuan '.$no : 'Topik Umum' }}
                                </button>
                            </div>
                        @elseif($daftarTopik->isEmpty())
                            <p class="px-5 py-4 text-sm text-siakad-secondary">Belum ada topik.</p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-6 {{ $card }} text-sm text-siakad-secondary dark:text-gray-400">Belum ada pertemuan.{{ $bisaMengisi ? ' Klik + Tambah Pertemuan untuk mulai mengisi.' : '' }}</div>
            @endforelse
        </div>
    </section>

    {{-- ================= Form isian (jendela) ================= --}}
    @if($bisaMengisi)
        <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/50 p-4" @click.self="modal = null">
            {{-- Tambah topik --}}
            <form x-show="modal === 'topik'" method="POST" action="{{ route('elearning.topik.store', $mataKuliah) }}"
                  class="{{ $card }} w-full max-w-3xl my-8 p-5 space-y-3">
                @csrf
                <input type="hidden" name="_form" value="topik">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-siakad-dark dark:text-white" x-text="baru ? 'Tambah Pertemuan ' + pertemuanKe : 'Tambah Topik'"></h3>
                    <button type="button" @click="modal = null" class="text-siakad-secondary text-xl leading-none">&times;</button>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs text-siakad-secondary mb-1">Pertemuan ke</label>
                        <input type="number" name="pertemuan_ke" min="1" max="32" x-model="pertemuanKe" placeholder="kosong = umum" class="{{ $input }}">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs text-siakad-secondary mb-1" x-text="baru ? 'Judul topik pertama' : 'Judul topik'"></label>
                        <input type="text" name="judul" required maxlength="255" value="{{ old('_form') === 'topik' ? old('judul') : '' }}" placeholder="mis. Pengantar Anatomi" class="{{ $input }}">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-siakad-secondary mb-1">Isi</label>
                    <x-rich-editor name="isi" :value="old('_form') === 'topik' ? old('isi') : ''" placeholder="Uraian topik, tujuan pembelajaran, tugas, dll." />
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="{{ $btn }}">Simpan Topik</button>
                    <button type="button" @click="modal = null" class="px-4 py-2 text-sm text-siakad-secondary">Batal</button>
                </div>
            </form>

            {{-- Tambah materi --}}
            <form x-show="modal === 'materi'" method="POST" action="{{ route('elearning.konten.store', $mataKuliah) }}" enctype="multipart/form-data"
                  x-data="{ tipe: @js(old('tipe', 'teks')) }"
                  class="{{ $card }} w-full max-w-3xl my-8 p-5 space-y-3">
                @csrf
                <input type="hidden" name="_form" value="materi">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-siakad-dark dark:text-white">Tambah Materi</h3>
                    <button type="button" @click="modal = null" class="text-siakad-secondary text-xl leading-none">&times;</button>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-siakad-secondary mb-1">Letakkan di</label>
                        <select name="topik_id" x-model="topikId" class="{{ $input }}">
                            @if($materiLengkap->isEmpty())
                                <option value="">Materi Lengkap</option>
                            @endif
                            @foreach($topik as $t)
                                <option value="{{ $t->id }}">{{ $labelTopik($t) }}</option>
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
                    <input type="text" name="judul" required maxlength="255" value="{{ old('_form') === 'materi' ? old('judul') : '' }}" class="{{ $input }}">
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
                    <x-rich-editor name="isi" :value="old('_form') === 'materi' ? old('isi') : ''" height="14rem" />
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="{{ $btn }}">Simpan Materi</button>
                    <button type="button" @click="modal = null" class="px-4 py-2 text-sm text-siakad-secondary">Batal</button>
                </div>
            </form>
        </div>
    @endif
    </div>
</x-app-layout>
