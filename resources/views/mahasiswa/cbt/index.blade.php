<x-app-layout>
    <x-slot name="header">Ujian CBT</x-slot>

    <a href="{{ route('mahasiswa.lms.index') }}" class="mb-5 inline-flex text-sm text-siakad-secondary hover:text-siakad-primary">← Kembali ke E-Learning</a>

    @if($errors->any())
    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="card-saas mb-6 p-5 dark:bg-gray-800">
        <h2 class="text-lg font-semibold text-siakad-dark dark:text-white">{{ $kelas->mataKuliah->nama_mk }} — Kelas {{ $kelas->nama_kelas }}</h2>
        <p class="mt-1 text-sm text-siakad-secondary dark:text-gray-400">{{ $kelas->mataKuliah->kode_mk }} • {{ $kelas->tahunAkademik->display_name ?? $kelas->tahunAkademik->tahun ?? '-' }}</p>
        <p class="mt-3 text-xs text-siakad-secondary dark:text-gray-400">Setiap mahasiswa memperoleh paket soal acak dari bank soal. Paket tidak berubah setelah ujian dimulai.</p>
    </div>

    <div class="grid gap-5 md:grid-cols-3">
        @foreach($components as $item)
        <div class="card-saas p-5 dark:bg-gray-800">
            <div class="flex items-start justify-between gap-3">
                <h3 class="font-semibold text-siakad-dark dark:text-white">{{ $item['label'] }}</h3>
                @if($item['attempt']?->status === \App\Models\CbtAttempt::STATUS_SUBMITTED)
                <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">Selesai</span>
                @elseif($item['attempt'])
                <span class="rounded-full bg-blue-100 px-2 py-1 text-xs font-semibold text-blue-700">Berlangsung</span>
                @elseif($item['ready'])
                <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">Tersedia</span>
                @else
                <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-700">Belum Siap</span>
                @endif
            </div>
            <div class="mt-4 text-3xl font-bold text-siakad-primary">{{ $item['minimal'] }}</div>
            <p class="text-sm text-siakad-secondary dark:text-gray-400">soal acak • bank tersedia {{ $item['available'] }}</p>

            <div class="mt-5">
                @if($item['attempt'])
                <a href="{{ route('mahasiswa.cbt.show', $item['attempt']) }}" class="btn-primary-saas block rounded-lg px-4 py-2.5 text-center text-sm font-semibold">
                    {{ $item['attempt']->status === \App\Models\CbtAttempt::STATUS_SUBMITTED ? 'Lihat Hasil' : 'Lanjutkan Ujian' }}
                </a>
                @elseif($item['ready'])
                <form action="{{ route('mahasiswa.cbt.start', [$kelas, $item['komponen']]) }}" method="POST" onsubmit="return confirm('Mulai ujian CBT sekarang? Paket soal akan ditetapkan setelah dimulai.')">
                    @csrf
                    <button class="btn-primary-saas w-full rounded-lg px-4 py-2.5 text-sm font-semibold">Mulai Ujian</button>
                </form>
                @else
                <button disabled class="w-full rounded-lg bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-400 dark:bg-gray-700">Belum Tersedia</button>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</x-app-layout>
