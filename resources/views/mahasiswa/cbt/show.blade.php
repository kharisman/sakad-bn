<x-app-layout>
    <x-slot name="header">Ujian CBT — {{ \App\Models\CbtQuestion::KOMPONEN_LABELS[$attempt->komponen] ?? $attempt->komponen }}</x-slot>

    @if($attempt->status === \App\Models\CbtAttempt::STATUS_SUBMITTED)
    <div class="card-saas mx-auto max-w-xl p-8 text-center dark:bg-gray-800">
        <div class="text-sm font-semibold uppercase tracking-wide text-siakad-secondary">Nilai CBT</div>
        <div class="mt-3 text-6xl font-bold text-siakad-primary">{{ number_format((float) $attempt->score, 2) }}</div>
        <p class="mt-3 text-sm text-siakad-secondary dark:text-gray-400">{{ $attempt->jumlah_soal }} soal • Dikumpulkan {{ $attempt->submitted_at?->format('d M Y H:i') }}</p>
        <a href="{{ route('mahasiswa.cbt.index', $attempt->kelas) }}" class="btn-primary-saas mt-6 inline-flex rounded-lg px-5 py-2.5 text-sm font-semibold">Kembali ke Daftar CBT</a>
    </div>
    @else
    <div class="mb-6 card-saas p-5 dark:bg-gray-800">
        <h2 class="font-semibold text-siakad-dark dark:text-white">{{ $attempt->kelas->mataKuliah->nama_mk }}</h2>
        <p class="mt-1 text-sm text-siakad-secondary dark:text-gray-400">{{ $attempt->jumlah_soal }} soal acak • Jawab seluruh soal sebelum dikumpulkan.</p>
    </div>

    <form action="{{ route('mahasiswa.cbt.submit', $attempt) }}" method="POST" class="space-y-5" onsubmit="return confirm('Kumpulkan seluruh jawaban CBT? Jawaban tidak dapat diubah setelah dikumpulkan.')">
        @csrf
        @foreach($attempt->questions as $attemptQuestion)
        <section class="card-saas overflow-hidden dark:bg-gray-800">
            <div class="border-b border-siakad-light px-5 py-3 text-sm font-semibold text-siakad-secondary dark:border-gray-700">Soal {{ $attemptQuestion->position }}</div>
            <div class="p-5">
                <p class="font-medium text-siakad-dark dark:text-white">{{ $attemptQuestion->question->pertanyaan }}</p>
                <div class="mt-4 space-y-2">
                    @foreach($attemptQuestion->question->options as $option)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-siakad-light p-3 hover:bg-siakad-light/20 dark:border-gray-700 dark:hover:bg-gray-700/40">
                        <input type="radio" name="answers[{{ $attemptQuestion->id }}]" value="{{ $option->id }}" class="mt-1" required>
                        <span class="text-sm text-siakad-dark dark:text-gray-200"><span class="font-semibold">{{ $option->label }}.</span> {{ $option->jawaban }}</span>
                    </label>
                    @endforeach
                </div>
            </div>
        </section>
        @endforeach
        <div class="sticky bottom-4 flex justify-end">
            <button class="btn-primary-saas rounded-lg px-6 py-3 text-sm font-semibold shadow-lg">Kumpulkan Jawaban</button>
        </div>
    </form>
    @endif
</x-app-layout>
