{{-- Pratinjau link: YouTube diputar di halaman, Google Drive dipratinjau, link lain cukup tombol. --}}
@php
    $u = (string) ($url ?? '');
    $embed = null;
    $jenis = 'Link';
    if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $u, $m)) {
        $embed = 'https://www.youtube-nocookie.com/embed/'.$m[1];
        $jenis = 'YouTube';
    } elseif (preg_match('~drive\.google\.com/(?:file/d/|open\?id=)([A-Za-z0-9_-]{10,})~', $u, $m)) {
        $embed = 'https://drive.google.com/file/d/'.$m[1].'/preview';
        $jenis = 'Google Drive';
    } elseif (preg_match('~docs\.google\.com/(document|presentation|spreadsheets)/d/([A-Za-z0-9_-]{10,})~', $u, $m)) {
        $embed = 'https://docs.google.com/'.$m[1].'/d/'.$m[2].'/preview';
        $jenis = 'Google '.['document' => 'Docs', 'presentation' => 'Slides', 'spreadsheets' => 'Sheets'][$m[1]];
    } elseif (str_contains($u, 'drive.google.com')) {
        $jenis = 'Google Drive';
    }
@endphp
@if($u !== '')
<div class="mt-2">
    @if($embed)
    <div class="relative w-full overflow-hidden rounded-lg bg-black/5" style="padding-top: 56.25%;">
        <iframe src="{{ $embed }}" class="absolute inset-0 w-full h-full" loading="lazy"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen
                referrerpolicy="strict-origin-when-cross-origin" title="{{ $jenis }}"></iframe>
    </div>
    @endif
    <a href="{{ $u }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 mt-2 text-xs font-medium text-siakad-primary hover:underline">
        Buka di {{ $jenis }} ↗
    </a>
</div>
@endif
