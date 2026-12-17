<div x-data="{ edit: false }" class="p-4">
    <div class="flex items-start gap-3">
        <span class="text-xl leading-none">{{ $ikon[$k->tipe] ?? '📄' }}</span>
        <div class="flex-1 min-w-0">
            <p class="font-medium text-siakad-dark dark:text-white">{{ $k->judul }}</p>

            @if($k->isi)
                <div x-show="!edit" class="mt-1 rich-content {{ $k->tipe === 'teks' ? 'text-siakad-dark dark:text-gray-200' : 'text-siakad-secondary dark:text-gray-400' }}">{{ \App\Support\RichText::render($k->isi) }}</div>
            @endif

            <div class="mt-2 flex flex-wrap items-center gap-3 text-sm">
                @if($k->tipe === 'link')
                    <a href="{{ $k->url }}" target="_blank" rel="noopener noreferrer" class="text-siakad-primary hover:underline break-all">{{ $k->url }}</a>
                    @include('partials.link-embed', ['url' => $k->url])
                @elseif($k->file_path)
                    @if($k->isPdf())
                        <a href="{{ route('elearning.file', [$mataKuliah, $k]) }}" target="_blank" class="text-siakad-primary font-medium hover:underline">Buka PDF</a>
                    @endif
                    <a href="{{ route('elearning.file', [$mataKuliah, $k, 'unduh' => 1]) }}" class="text-siakad-primary hover:underline">Unduh</a>
                    <span class="text-xs text-siakad-secondary">{{ $k->file_name }} · {{ $k->ukuranLabel() }}</span>
                @endif
            </div>

            <p class="mt-1 text-xs text-siakad-secondary dark:text-gray-500">
                {{ $k->pembuat->name ?? 'Pengguna' }} · {{ $k->created_at?->translatedFormat('d M Y H:i') }}
            </p>
        </div>

        @if($canEdit($k))
            <div class="flex gap-2 text-xs">
                <button type="button" @click="edit = !edit" class="text-siakad-primary hover:underline">Ubah</button>
                <form method="POST" action="{{ route('elearning.konten.destroy', [$mataKuliah, $k]) }}" onsubmit="return confirm('Hapus materi ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                </form>
            </div>
        @endif
    </div>

    @if($canEdit($k))
        <form x-show="edit" x-cloak method="POST" action="{{ route('elearning.konten.update', [$mataKuliah, $k]) }}" class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-3">
            @csrf @method('PUT')
            <input type="text" name="judul" value="{{ $k->judul }}" required class="{{ $input }}">
            <select name="topik_id" class="{{ $input }}">
                @if(!$k->topik_id || !$adaLengkap)
                    <option value="">Materi Lengkap</option>
                @endif
                @foreach($topik as $t)
                    <option value="{{ $t->id }}" @selected((int) $k->topik_id === (int) $t->id)>{{ $t->pertemuan_ke ? 'P'.$t->pertemuan_ke.' – ' : '' }}{{ \Illuminate\Support\Str::limit($t->judul, 40) }}</option>
                @endforeach
            </select>
            @if($k->tipe === 'link')
                <input type="url" name="url" value="{{ $k->url }}" required class="{{ $input }} md:col-span-2">
            @endif
            <div class="md:col-span-2"><x-rich-editor name="isi" :value="$k->isi" /></div>
            <div class="md:col-span-2"><button type="submit" class="{{ $btn }}">Simpan</button></div>
        </form>
    @endif
</div>
