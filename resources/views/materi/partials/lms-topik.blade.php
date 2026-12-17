{{-- Topik LMS mata kuliah beserta materinya. Butuh $topikList dan $mk. --}}
@foreach($topikList as $t)
<div class="mb-3">
    <p class="text-xs font-semibold text-siakad-secondary dark:text-gray-400 mb-1">Topik: {{ $t->judul }}</p>
    @if($t->isi)
    <div class="text-xs rich-content text-siakad-secondary dark:text-gray-300 mb-2">{{ \App\Support\RichText::render($t->isi) }}</div>
    @endif
    <div class="space-y-2">
        @forelse($t->konten as $k)
            @include('materi.partials.lms-konten', ['k' => $k, 'mk' => $mk])
        @empty
            <p class="text-xs text-siakad-secondary/70">Belum ada materi di topik ini.</p>
        @endforelse
    </div>
</div>
@endforeach
