<x-app-layout>
    <x-slot name="header">
        Bank Soal CBT - {{ $kelas->mataKuliah->nama_mk }}
    </x-slot>

    <div class="mb-4">
        <a href="{{ route('dosen.lms.index') }}" class="inline-flex items-center gap-2 text-sm text-siakad-secondary hover:text-siakad-primary">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            Kembali ke E-Learning
        </a>
    </div>

    <div class="card-saas p-5 mb-6 dark:bg-gray-800">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="font-semibold text-siakad-dark dark:text-white">Target Bank Soal Semester</h3>
                <p class="mt-1 text-sm text-siakad-secondary dark:text-gray-400">{{ $kelas->tahunAkademik->display_name ?? ($kelas->tahunAkademik->tahun ?? '-') }} • Minimal {{ $targetSoal }} soal disetujui Kaprodi</p>
            </div>
            <div class="flex gap-2">
                <span class="rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-semibold text-emerald-700">{{ $approvedCount }}/{{ $targetSoal }} Disetujui</span>
                <span class="rounded-full bg-amber-100 px-3 py-1.5 text-xs font-semibold text-amber-700">{{ $pendingCount }} Menunggu</span>
            </div>
        </div>
    </div>

    <div class="card-saas p-6 mb-6 border-none" style="background-color: #1B3C53;">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-white">{{ $kelas->mataKuliah->nama_mk }}</h2>
                <p class="text-white/80 mt-1">{{ $kelas->mataKuliah->kode_mk }} • Kelas {{ $kelas->nama_kelas }} • {{ $kelas->mataKuliah->prodi?->nama ?? '-' }}</p>
            </div>
            <button onclick="document.getElementById('createModal').classList.remove('hidden')" class="px-4 py-2.5 rounded-lg bg-white text-siakad-primary text-sm font-semibold hover:bg-white/90 transition w-fit">
                Tambah Soal
            </button>
        </div>
    </div>

    <div class="grid md:grid-cols-3 gap-4 mb-6">
        @foreach($summary as $item)
        <div class="card-saas p-5 dark:bg-gray-800">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-semibold text-siakad-dark dark:text-white">{{ $item['label'] }}</h3>
                <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $item['siap'] ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' }}">
                    {{ $item['siap'] ? 'Siap' : 'Kurang' }}
                </span>
            </div>
            <div class="text-3xl font-bold text-siakad-primary dark:text-blue-400">{{ $item['jumlah'] }}</div>
            <p class="text-sm text-siakad-secondary dark:text-gray-400 mt-1">Minimal {{ $item['minimal'] }} soal aktif</p>
            <p class="text-xs text-siakad-secondary dark:text-gray-400 mt-2">Bobot: CBT {{ $item['bobot_cbt'] }}% • Praktik/manual {{ $item['bobot_praktik'] }}%</p>
        </div>
        @endforeach
    </div>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="px-6 py-4 border-b border-siakad-light dark:border-gray-700 flex items-center justify-between">
            <h3 class="font-semibold text-siakad-dark dark:text-white">Daftar Soal</h3>
            <span class="text-sm text-siakad-secondary dark:text-gray-400">{{ $questions->count() }} soal</span>
        </div>

        <div>
            @forelse($komponenLabels as $komponen => $label)
            @php $groupQuestions = $questionsGrouped->get($komponen, collect()); @endphp
            <div class="border-b border-siakad-light dark:border-gray-700">
                <div class="px-6 py-3 bg-siakad-light/20 dark:bg-gray-900/50 flex items-center justify-between">
                    <h4 class="font-semibold text-siakad-dark dark:text-white">{{ $label }}</h4>
                    <span class="text-xs text-siakad-secondary dark:text-gray-400">{{ $groupQuestions->count() }} soal</span>
                </div>

                @forelse($groupQuestions as $question)
                <div class="p-6 border-t border-siakad-light dark:border-gray-700">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex flex-wrap items-center gap-2 mb-3">
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-siakad-primary/10 text-siakad-primary dark:bg-blue-500/10 dark:text-blue-300">{{ $question->komponen_label }}</span>
                                @if($question->approval_status === \App\Models\CbtQuestion::STATUS_APPROVED)
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700">Disetujui</span>
                                @elseif($question->approval_status === \App\Models\CbtQuestion::STATUS_REJECTED)
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">Ditolak</span>
                                @else
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-700">Menunggu Kaprodi</span>
                                @endif
                                @if($question->isApproved())
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $question->is_active ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600' }}">{{ $question->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                @endif
                            </div>
                            <p class="font-medium text-siakad-dark dark:text-white mb-4">{{ $question->pertanyaan }}</p>
                            <div class="grid md:grid-cols-2 gap-2">
                                @foreach($question->options as $option)
                                <div class="rounded-lg px-3 py-2 text-sm {{ $option->is_correct ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-200' : 'bg-gray-50 text-siakad-secondary dark:bg-gray-700/50 dark:text-gray-300' }}">
                                    <span class="font-semibold">{{ $option->label }}.</span> {{ $option->jawaban }}
                                </div>
                                @endforeach
                            </div>
                            @if($question->pembahasan)
                            <p class="text-sm text-siakad-secondary dark:text-gray-400 mt-3">{{ $question->pembahasan }}</p>
                            @endif
                            @if($question->approval_status === \App\Models\CbtQuestion::STATUS_REJECTED && $question->rejection_note)
                            <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700"><span class="font-semibold">Catatan Kaprodi:</span> {{ $question->rejection_note }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            @if($question->isApproved())
                            <form action="{{ route('dosen.cbt.toggle', [$kelas->id, $question->id]) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-2 text-xs font-semibold rounded-lg bg-siakad-light text-siakad-dark hover:bg-siakad-light/80 dark:bg-gray-700 dark:text-white dark:hover:bg-gray-600">
                                    {{ $question->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            @endif
                            <form action="{{ route('dosen.cbt.destroy', [$kelas->id, $question->id]) }}" method="POST" onsubmit="return confirm('Hapus soal CBT ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-2 text-xs font-semibold rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-900/20 dark:text-red-300 dark:hover:bg-red-900/40">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                @empty
                <div class="px-6 py-5 text-sm text-siakad-secondary dark:text-gray-400">Belum ada soal untuk {{ $label }}.</div>
                @endforelse
            </div>
            @empty
            <div class="p-10 text-center text-siakad-secondary dark:text-gray-400">
                Belum ada soal CBT untuk kelas ini.
            </div>
            @endforelse
        </div>
    </div>

    <div id="createModal" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl w-full max-w-3xl max-h-[90vh] overflow-y-auto animate-fade-in">
            <div class="px-6 py-4 border-b border-siakad-light dark:border-gray-700 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-siakad-dark dark:text-white">Tambah Soal CBT</h3>
                <button type="button" onclick="document.getElementById('createModal').classList.add('hidden')" class="text-siakad-secondary hover:text-siakad-dark dark:hover:text-white">×</button>
            </div>
            <form action="{{ route('dosen.cbt.store', $kelas->id) }}" method="POST">
                @csrf
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Komponen Nilai</label>
                        <select name="komponen" id="komponenSelect" onchange="toggleNomorTugas()" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                            @foreach($komponenLabels as $value => $label)
                            <option value="{{ $value }}" {{ old('komponen') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="nomorTugasField">
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Untuk Nilai Tugas/Quiz Kelas Ke</label>
                        <input type="number" name="nomor_tugas" value="{{ old('nomor_tugas', 1) }}" min="1" max="16" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Pertanyaan</label>
                        <textarea name="pertanyaan" rows="4" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>{{ old('pertanyaan') }}</textarea>
                    </div>
                    <div class="grid md:grid-cols-2 gap-4">
                        @foreach(['A', 'B', 'C', 'D'] as $idx => $label)
                        <div>
                            <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Opsi {{ $label }}</label>
                            <div class="flex gap-2">
                                <input type="radio" name="jawaban_benar" value="{{ $idx }}" class="mt-3" {{ old('jawaban_benar', 0) == $idx ? 'checked' : '' }} required>
                                <textarea name="opsi[{{ $idx }}]" rows="2" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>{{ old("opsi.$idx") }}</textarea>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Pembahasan</label>
                        <textarea name="pembahasan" rows="3" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white">{{ old('pembahasan') }}</textarea>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-siakad-light dark:border-gray-700 flex items-center justify-end gap-3">
                    <button type="button" onclick="document.getElementById('createModal').classList.add('hidden')" class="btn-ghost-saas px-4 py-2 rounded-lg text-sm font-medium dark:text-white">Batal</button>
                    <button type="submit" class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium">Simpan Soal</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        function toggleNomorTugas() {
            const select = document.getElementById('komponenSelect');
            const field = document.getElementById('nomorTugasField');
            field.classList.toggle('hidden', select.value !== 'tugas_kelas');
        }

        document.addEventListener('DOMContentLoaded', toggleNomorTugas);
    </script>
</x-app-layout>
