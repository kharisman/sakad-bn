{{-- Satu materi LMS mata kuliah (hanya baca). Butuh $k (LmsKonten) dan $mk (MataKuliah). --}}
@php $ikon = ['pdf' => '📕', 'file' => '📎', 'link' => '🔗', 'teks' => '📝']; @endphp
<div class="flex items-start gap-3 p-3 bg-blue-50/60 dark:bg-blue-900/10 rounded-lg">
    <span class="text-lg leading-none">{{ $ikon[$k->tipe] ?? '📄' }}</span>
    <div class="flex-1 min-w-0">
        <p class="font-medium text-siakad-dark dark:text-white text-sm">{{ $k->judul }}</p>
        @if($k->isi)
            <div class="mt-1 text-xs rich-content text-siakad-secondary dark:text-gray-300">{{ \App\Support\RichText::render($k->isi) }}</div>
        @endif
        @if($k->tipe === 'link')
            @include('partials.link-embed', ['url' => $k->url])
        @elseif($k->file_path)
            <div class="mt-1 flex flex-wrap items-center gap-3 text-xs">
                @if($k->isPdf())
                <a href="{{ route('elearning.file', [$mk, $k]) }}" target="_blank" class="text-siakad-primary font-medium hover:underline">Buka PDF</a>
                @endif
                <a href="{{ route('elearning.file', [$mk, $k, 'unduh' => 1]) }}" class="text-siakad-primary hover:underline">Unduh</a>
                <span class="text-siakad-secondary">{{ $k->file_name }} · {{ $k->ukuranLabel() }}</span>
            </div>
        @endif
    </div>
</div>
