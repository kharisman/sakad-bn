<x-app-layout>
    <x-slot name="header">
        <span class="md:hidden">KRS</span>
        <span class="hidden md:inline">Kartu Rencana Studi (KRS)</span>
    </x-slot>

    @if(session('success'))<div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">{{ session('error') }}</div>@endif

    <!-- Status Banner -->
    <div class="mb-8">
        <div class="bg-siakad-primary rounded-xl p-6 text-white">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <div>
                    <p class="text-[10px] md:text-xs opacity-70 uppercase tracking-wider">Tahun Akademik Aktif</p>
                    <h3 class="text-xl font-bold mt-1">{{ \App\Models\TahunAkademik::where('is_active', true)->first()?->tahun ?? '-' }} - {{ \App\Models\TahunAkademik::where('is_active', true)->first()?->semester ?? '-' }}</h3>
                    <p class="text-sm opacity-80 mt-1">Paket KRS Semester {{ $semesterBerjalan }} - {{ $mahasiswa->prodi?->nama ?? '-' }}</p>
                </div>
                <div class="flex items-center justify-between md:justify-end gap-6 border-t border-white/10 pt-4 md:border-0 md:pt-0">
                    <div class="text-center">
                        <p class="text-2xl font-bold">{{ $krs->krsDetail->sum(fn($d) => $d->kelas->mataKuliah->sks) }}</p>
                        <p class="text-xs opacity-70">Total SKS</p>
                    </div>
                    <div class="text-center">
                        <p class="text-lg font-bold">Rp {{ number_format((float) $mahasiswa->saldo, 0, ',', '.') }}</p>
                        <p class="text-xs opacity-70">Saldo</p>
                    </div>
                    <div class="text-center">
                        @php
                            $statusColors = [
                                'approved' => 'bg-emerald-500/30 text-emerald-100',
                                'rejected' => 'bg-red-500/30 text-red-100',
                                'pending' => 'bg-amber-500/30 text-amber-100',
                                'draft' => 'bg-white/20 text-white',
                            ];
                        @endphp
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold {{ $statusColors[$krs->status] ?? 'bg-white/20' }}">
                            {{ $krs->isActivated() ? 'Aktif' : ucfirst($krs->status) }}
                        </span>
                    </div>
                </div>
            </div>
            <div class="mt-5 pt-5 border-t border-white/20 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="text-xs opacity-70 uppercase tracking-wider">Biaya Semester</p>
                    <p class="font-semibold">Rp {{ number_format((float) $mahasiswa->biaya_semester, 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs opacity-70 uppercase tracking-wider">Saldo Minimum KRS</p>
                    <p class="font-semibold {{ $saldoMencukupi ? 'text-emerald-100' : 'text-amber-100' }}">{{ $saldoMencukupi ? 'Terpenuhi' : 'Belum terpenuhi' }}</p>
                </div>
                <div>
                    <p class="text-xs opacity-70 uppercase tracking-wider">Aktivasi KRS</p>
                    <p class="font-semibold">{{ $krs->isActivated() ? 'Aktif sejak '.$krs->activated_at->format('d/m/Y H:i') : 'Belum aktif' }}</p>
                </div>
            </div>
            
            @if($krs->status == 'draft')
            <div class="mt-5 pt-5 border-t border-white/20">
                <form action="{{ url('mahasiswa/krs/submit') }}" method="POST" class="flex items-center justify-between">
                    @csrf
                    <p class="text-sm opacity-80">
                        @if($saldoMencukupi || $krs->isSaldoDeducted())
                            Saat diajukan, saldo SPP akan langsung dipotong sebesar biaya semester.
                        @else
                            Saldo belum memenuhi biaya semester.
                            <a href="{{ route('mahasiswa.pembayaran.index') }}" class="font-semibold underline">Upload bukti pembayaran</a>.
                        @endif
                    </p>
                    <button type="submit" onclick="return confirm('Yakin ingin mengajukan KRS? Saldo SPP akan langsung dipotong.')"
                        @disabled(! $saldoMencukupi && ! $krs->isSaldoDeducted())
                        class="px-5 py-2 bg-white text-siakad-primary rounded-lg font-semibold text-sm hover:bg-siakad-light transition disabled:opacity-50 disabled:cursor-not-allowed">
                        Ajukan KRS
                    </button>
                </form>
            </div>
            @elseif($krs->status == 'rejected')
            <div class="mt-5 pt-5 border-t border-white/20">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-red-200 mb-1">❌ KRS Ditolak</p>
                        <p class="text-sm opacity-80">{{ $krs->catatan ?? 'Silakan revisi KRS Anda dan ajukan kembali.' }}</p>
                    </div>
                    <form action="{{ url('mahasiswa/krs/revise') }}" method="POST">
                        @csrf
                        <button type="submit" onclick="return confirm('Ubah status KRS menjadi draft untuk direvisi?')"
                            class="px-5 py-2 bg-white text-siakad-primary rounded-lg font-semibold text-sm hover:bg-siakad-light transition whitespace-nowrap">
                            Revisi KRS
                        </button>
                    </form>
                </div>
            </div>
            @elseif($krs->status == 'pending')
            <div class="mt-5 pt-5 border-t border-white/20">
                <p class="text-sm opacity-80">⏳ KRS Anda sedang menunggu persetujuan dari Dosen PA. Saldo SPP sudah dipotong saat pengajuan.</p>
            </div>
            @elseif($krs->status == 'approved')
            <div class="mt-5 pt-5 border-t border-white/20">
                @if($krs->isActivated())
                    <p class="text-sm opacity-80">KRS Anda sudah aktif dan dapat digunakan untuk aktivitas perkuliahan.</p>
                @else
                    <form action="{{ route('mahasiswa.krs.activate') }}" method="POST" class="flex items-center justify-between gap-4">
                        @csrf
                        <p class="text-sm opacity-80">KRS telah disetujui Dosen PA. Aktivasi diperlukan sebelum KRS digunakan untuk perkuliahan.</p>
                        <button type="submit" onclick="return confirm('Aktifkan KRS ini?')"
                            @disabled(! $saldoMencukupi && ! $krs->isSaldoDeducted())
                            class="px-5 py-2 bg-white text-siakad-primary rounded-lg font-semibold text-sm hover:bg-siakad-light transition whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed">
                            Aktivasi KRS
                        </button>
                    </form>
                @endif
            </div>
            @endif
        </div>
    </div>

    @if($krs->status === 'draft' && $krs->krsDetail->isEmpty())
    <div class="mb-6 p-4 bg-amber-100 border border-amber-300 text-amber-800 rounded-lg">
        <p class="font-semibold mb-1">KRS Anda masih kosong.</p>
        <p class="text-sm">Kelas untuk semester {{ $semesterBerjalan }} pada periode {{ $krs->tahunAkademik->tahun ?? '' }} {{ ucfirst($krs->tahunAkademik->semester ?? '') }} belum dibuka oleh BAAK. KRS akan terisi otomatis setelah kelas dibuka. Silakan hubungi BAAK.</p>
    </div>
    @endif

    @if(!empty($autoSync['missing']))
    <div class="mb-6 p-4 bg-amber-100 border border-amber-300 text-amber-800 rounded-lg">
        <p class="font-semibold mb-1">Beberapa mata kuliah semester ini kelasnya sudah penuh. Hubungi BAAK.</p>
        <p class="text-sm">{{ implode(', ', $autoSync['missing']) }}</p>
    </div>
    @endif

    <div class="grid grid-cols-1 gap-6">
        <!-- Taken Classes -->
        <div>
            <div class="card-saas overflow-hidden">
                <div class="px-6 py-4 border-b border-siakad-light">
                    <h3 class="font-semibold text-siakad-dark">Paket Mata Kuliah Semester {{ $semesterBerjalan }}</h3>
                    <p class="text-xs text-siakad-secondary mt-1">{{ $krs->krsDetail->count() }} mata kuliah otomatis disusun berdasarkan prodi dan semester berjalan</p>
                </div>
                
                <div class="divide-y divide-siakad-light/50">
                    @forelse($krs->krsDetail as $detail)
                    <div class="p-4 flex items-center gap-4 hover:bg-siakad-light/20 transition">
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-siakad-dark truncate">
                                {{ $detail->kelas->mataKuliah->nama_mk }}
                                @if($detail->is_mengulang)
                                <span class="ml-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-100 text-amber-700">Mengulang</span>
                                @endif
                            </p>
                            <p class="text-xs text-siakad-secondary">{{ $detail->kelas->mataKuliah->kode_mk }} • Kelas {{ $detail->kelas->nama_kelas }} • {{ $detail->kelas->dosen->user->name ?? '-' }}</p>
                        </div>
                        <div class="text-center px-3">
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-siakad-primary/10 text-siakad-primary font-semibold text-sm">
                                {{ $detail->kelas->mataKuliah->sks }}
                            </span>
                            <p class="text-[10px] text-siakad-secondary mt-1">SKS</p>
                        </div>
                        @if($detail->is_mengulang && $krs->status === 'draft')
                        <form method="POST" action="{{ route('mahasiswa.krs.destroy', $detail->id) }}" onsubmit="return confirm('Batalkan mata kuliah mengulang ini?')">
                            @csrf @method('DELETE')
                            <button class="text-xs text-red-600 hover:underline">Batalkan</button>
                        </form>
                        @endif
                    </div>
                    @empty
                    <div class="py-12 text-center">
                        <div class="w-14 h-14 rounded-xl bg-siakad-light/50 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-7 h-7 text-siakad-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                        </div>
                        <p class="text-siakad-secondary font-medium">Belum ada paket mata kuliah tersedia</p>
                        <p class="text-xs text-siakad-secondary/70">Hubungi admin akademik untuk memastikan mata kuliah dan kelas semester {{ $semesterBerjalan }} sudah dibuat.</p>
                    </div>
                    @endforelse
                </div>
                <!-- Total SKS Footer -->
                <div class="px-6 py-4 border-t border-siakad-light dark:border-slate-700 flex justify-between items-center" style="background-color: var(--bg-card);">
                    <span class="font-semibold text-siakad-dark">Total SKS Diambil</span>
                    <span class="font-bold text-siakad-primary text-lg">{{ $krs->krsDetail->sum(fn($d) => $d->kelas->mataKuliah->sks) }} <span class="text-sm font-normal text-siakad-secondary">/ maks {{ $maxSks }}</span> SKS</span>
                </div>
            </div>
        </div>

        @if($krs->status === 'draft')
        <div class="card-saas overflow-hidden">
            <div class="px-6 py-4 border-b border-siakad-light">
                <h3 class="font-semibold text-siakad-dark">Ambil Mata Kuliah Mengulang</h3>
                <p class="text-xs text-siakad-secondary mt-1">Mata kuliah semester sebelumnya yang kelasnya dibuka periode ini. Pilih bila Anda mengulang atau memperbaiki nilai.</p>
            </div>
            <div class="divide-y divide-siakad-light/50">
                @forelse($kelasMengulang as $k)
                <div class="p-4 flex items-center gap-4">
                    <div class="flex-1 min-w-0">
                        <p class="font-medium text-siakad-dark">
                            {{ $k->mataKuliah->nama_mk }}
                            @if($k->nilai_lama)
                            <span class="ml-1 px-2 py-0.5 text-[10px] font-semibold rounded-full {{ in_array($k->nilai_lama, ['D', 'E']) ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600' }}">Nilai lama {{ $k->nilai_lama }}</span>
                            @endif
                        </p>
                        <p class="text-xs text-siakad-secondary">{{ $k->mataKuliah->kode_mk }} • Semester {{ $k->mataKuliah->semester }} • Kelas {{ $k->nama_kelas }} • {{ $k->dosen->user->name ?? '-' }} • {{ $k->krs_detail_count }}/{{ $k->kapasitas }} terisi</p>
                    </div>
                    <span class="text-sm font-semibold text-siakad-primary">{{ $k->mataKuliah->sks }} SKS</span>
                    <form method="POST" action="{{ route('mahasiswa.krs.store') }}">
                        @csrf
                        <input type="hidden" name="kelas_id" value="{{ $k->id }}">
                        <button class="btn-primary-saas px-3 py-1.5 rounded-lg text-xs font-medium" @disabled($k->krs_detail_count >= $k->kapasitas)>
                            {{ $k->krs_detail_count >= $k->kapasitas ? 'Penuh' : 'Ambil' }}
                        </button>
                    </form>
                </div>
                @empty
                <p class="p-6 text-sm text-siakad-secondary">Belum ada kelas mata kuliah semester sebelumnya yang dibuka periode ini. Jika Anda perlu mengulang, hubungi BAAK agar kelasnya dibuka.</p>
                @endforelse
            </div>
        </div>
        @endif
    </div>
</x-app-layout>
