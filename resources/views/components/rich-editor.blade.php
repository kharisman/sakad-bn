@props(['name', 'value' => '', 'placeholder' => 'Tulis isi di sini...', 'height' => '12rem'])

{{-- Editor teks (Quill). Nilai dikirim lewat hidden input bernama $name. --}}
<div x-data="richEditor(@js($placeholder))" {{ $attributes->merge(['class' => 'rich-editor']) }}>
    <input type="hidden" name="{{ $name }}" x-ref="input" value="{{ $value }}">
    <div x-ref="editor" class="bg-white dark:bg-gray-900 dark:text-white" style="min-height: {{ $height }}"></div>
</div>
