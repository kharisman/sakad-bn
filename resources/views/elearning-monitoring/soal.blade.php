<x-app-layout>
    <x-slot name="header">Bank Soal E-Learning</x-slot>

    <a href="{{ route('elearning-monitoring.index') }}" class="mb-5 inline-flex text-sm text-siakad-secondary hover:text-siakad-primary">← Kembali ke Monitoring E-Learning</a>

    <div class="card-saas mb-6 p-5 dark:bg-gray-800">
        <h2 class="text-lg font-semibold text-siakad-dark dark:text-white">{{ $kelas->mataKuliah->nama_mk }} — {{ $kelas->nama_kelas }}</h2>
        <p class="mt-1 text-sm text-siakad-secondary dark:text-gray-400">{{ $kelas->mataKuliah->kode_mk }} • {{ $kelas->mataKuliah->prodi->nama ?? '-' }} • Dosen pengampu {{ $kelas->dosen->user->name ?? '-' }}</p>
    </div>

    <div class="card-saas mb-6 p-5 dark:bg-gray-800">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="font-semibold text-siakad-dark dark:text-white">Target Bank Soal Semester</h3>
                <p class="mt-1 text-sm text-siakad-secondary dark:text-gray-400">Minimal {{ $targetSoal }} soal disetujui untuk mata kuliah ini.</p>
            </div>
            <div class="flex gap-2">
                <span class="rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-semibold text-emerald-700">{{ $approvedCount }}/{{ $targetSoal }} Disetujui</span>
                <span class="rounded-full bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-700">{{ $pendingCount }} Menunggu</span>
            </div>
        </div>
    </div>

    <div class="space-y-5">
        @forelse($komponenLabels as $komponen => $label)
        @php $questions = $questionsGrouped->get($komponen, collect()); @endphp
        <section class="card-saas overflow-hidden dark:bg-gray-800">
            <div class="flex items-center justify-between border-b border-siakad-light px-5 py-4 dark:border-gray-700">
                <h3 class="font-semibold text-siakad-dark dark:text-white">{{ $label }}</h3>
                <span class="text-sm text-siakad-secondary dark:text-gray-400">{{ $questions->count() }} soal</span>
            </div>
            <div class="divide-y divide-siakad-light dark:divide-gray-700">
                @forelse($questions as $question)
                <article class="p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div class="font-medium text-siakad-dark dark:text-white">{{ $question->pertanyaan }}</div>
                        @if($question->approval_status === \App\Models\CbtQuestion::STATUS_APPROVED)
                        <span class="whitespace-nowrap rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Disetujui</span>
                        @elseif($question->approval_status === \App\Models\CbtQuestion::STATUS_REJECTED)
                        <span class="whitespace-nowrap rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold text-red-700">Ditolak</span>
                        @else
                        <span class="whitespace-nowrap rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700">Menunggu</span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-siakad-secondary dark:text-gray-400">Penyusun: {{ $question->dosen->user->name ?? '-' }} • {{ $question->komponen_label }}</p>
                    <div class="mt-3 grid gap-2 md:grid-cols-2">
                        @foreach($question->options as $option)
                        <div class="rounded-lg border px-3 py-2 text-sm {{ $option->is_correct ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300' : 'border-siakad-light text-siakad-secondary dark:border-gray-700 dark:text-gray-300' }}">
                            <span class="font-semibold">{{ $option->label }}.</span> {{ $option->jawaban }}
                            @if($option->is_correct)<span class="ml-1 text-xs font-semibold">(Kunci)</span>@endif
                        </div>
                        @endforeach
                    </div>
                    @if($question->pembahasan)
                    <div class="mt-3 rounded-lg bg-siakad-light/40 p-3 text-sm text-siakad-secondary dark:bg-gray-700/50 dark:text-gray-300"><span class="font-semibold">Pembahasan:</span> {{ $question->pembahasan }}</div>
                    @endif
                    @if($question->rejection_note)
                    <div class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700"><span class="font-semibold">Catatan penolakan:</span> {{ $question->rejection_note }}</div>
                    @endif
                    @if(auth()->user()->role === 'kaprodi' && $question->approval_status === \App\Models\CbtQuestion::STATUS_PENDING)
                    <div class="mt-4 flex flex-col gap-2 border-t border-siakad-light pt-4 sm:flex-row dark:border-gray-700">
                        <form action="{{ route('kaprodi.cbt-questions.approve', $question) }}" method="POST">
                            @csrf
                            <button class="btn-primary-saas rounded-lg px-4 py-2 text-sm font-semibold">Setujui ke Bank Soal</button>
                        </form>
                        <form action="{{ route('kaprodi.cbt-questions.reject', $question) }}" method="POST" class="flex flex-1 gap-2">
                            @csrf
                            <input type="text" name="rejection_note" placeholder="Alasan penolakan..." maxlength="500" class="input-saas w-full max-w-md px-3 py-2 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                            <button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Tolak</button>
                        </form>
                    </div>
                    @endif
                </article>
                @empty
                <p class="p-5 text-sm text-siakad-secondary dark:text-gray-400">Belum ada soal.</p>
                @endforelse
            </div>
        </section>
        @empty
        @endforelse
    </div>
</x-app-layout>
