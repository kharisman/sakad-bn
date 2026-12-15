<x-app-layout>
    <x-slot name="header">
        Keuangan Mahasiswa
    </x-slot>

    @if(session('success'))<div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    <div class="card-saas overflow-hidden dark:bg-gray-800 mb-6">
        <div class="px-6 py-4 border-b border-siakad-light dark:border-gray-700">
            <h3 class="text-lg font-semibold text-siakad-dark dark:text-white">Verifikasi SPP Semester 1 Peserta PMB</h3>
            <p class="text-sm text-siakad-secondary">Persetujuan pembayaran akan mengaktifkan calon mahasiswa menjadi mahasiswa.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead><tr class="bg-siakad-light/30 dark:bg-gray-900">
                    <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Calon Mahasiswa</th>
                    <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Nominal</th>
                    <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Bukti</th>
                    <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Status</th>
                    <th class="text-right py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Aksi</th>
                </tr></thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($pembayaranSppPmb as $row)
                    <tr>
                        <td class="py-4 px-5"><div class="font-medium dark:text-white">{{ $row->pendaftar->nama_lengkap }}</div><div class="text-xs text-siakad-secondary">{{ $row->pendaftar->no_pendaftaran }} · {{ $row->pendaftar->prodi1?->nama ?? '-' }}</div></td>
                        <td class="py-4 px-5 text-sm font-semibold dark:text-white">Rp {{ number_format($row->nominal, 0, ',', '.') }}</td>
                        <td class="py-4 px-5"><a href="{{ route('admin.keuangan.spp-pmb.bukti', $row) }}" target="_blank" class="text-sm text-siakad-primary hover:underline">Lihat bukti</a><div class="text-xs text-siakad-secondary">{{ $row->tanggal_transfer->format('d/m/Y') }}</div></td>
                        <td class="py-4 px-5"><span class="text-xs font-semibold uppercase">{{ $row->status }}</span>@if($row->catatan)<div class="text-xs text-red-600 mt-1">{{ $row->catatan }}</div>@endif</td>
                        <td class="py-4 px-5 text-right">
                            @if($row->status === 'pending')
                            <div class="flex justify-end gap-2">
                                <form method="POST" action="{{ route('admin.keuangan.spp-pmb.approve', $row) }}">@csrf<button onclick="return confirm('Setujui SPP dan aktifkan sebagai mahasiswa?')" class="px-3 py-2 bg-emerald-600 text-white rounded-lg text-xs font-semibold">Setujui & Aktifkan</button></form>
                                <form method="POST" action="{{ route('admin.keuangan.spp-pmb.reject', $row) }}" class="flex gap-2">@csrf<input name="catatan" required placeholder="Alasan penolakan" class="input-saas px-3 py-2 text-xs w-40 dark:bg-gray-900 dark:text-white"><button class="px-3 py-2 bg-red-600 text-white rounded-lg text-xs font-semibold">Tolak</button></form>
                            </div>
                            @else
                                <span class="text-xs text-siakad-secondary">{{ $row->verifier?->name ?? '-' }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="py-10 text-center text-siakad-secondary">Belum ada pembayaran SPP PMB.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pembayaranSppPmb->hasPages())<div class="px-6 py-4 border-t border-siakad-light">{{ $pembayaranSppPmb->links() }}</div>@endif
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
        <div class="card-saas p-6 dark:bg-gray-800">
            <h3 class="text-lg font-semibold text-siakad-dark dark:text-white mb-4">Tambah Saldo Mahasiswa</h3>
            <form method="POST" action="{{ route('admin.keuangan.saldo.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                @csrf
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-siakad-secondary mb-1">Mahasiswa</label>
                    <select name="mahasiswa_id" class="input-saas w-full dark:bg-gray-900 dark:text-white" required>
                        <option value="">Pilih mahasiswa</option>
                        @foreach($mahasiswa as $m)
                        <option value="{{ $m->id }}" @selected((string) old('mahasiswa_id') === (string) $m->id)>{{ $m->nim }} - {{ $m->user->name }} (Saldo: Rp {{ number_format((float) $m->saldo, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-siakad-secondary mb-1">Tahun Akademik</label>
                    <select name="tahun_akademik_id" class="input-saas w-full dark:bg-gray-900 dark:text-white">
                        <option value="">Tanpa tahun akademik</option>
                        @foreach($tahunAkademik as $ta)
                        <option value="{{ $ta->id }}" @selected((string) old('tahun_akademik_id') === (string) $ta->id)>{{ $ta->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-siakad-secondary mb-1">Nominal</label>
                    <input type="number" name="nominal" min="1" step="0.01" value="{{ old('nominal') }}" required class="input-saas w-full dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-siakad-secondary mb-1">Bukti Transfer</label>
                    <input type="file" name="bukti_transfer" accept=".jpg,.jpeg,.png,.pdf" required class="input-saas w-full dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-siakad-secondary mb-1">Catatan</label>
                    <input type="text" name="catatan" value="{{ old('catatan') }}" placeholder="Opsional" class="input-saas w-full dark:bg-gray-900 dark:text-white">
                </div>
                <button type="submit" class="btn-primary-saas px-4 py-2.5 rounded-lg text-sm font-medium md:col-span-2">Tambah Saldo</button>
            </form>
        </div>

        <div class="card-saas p-6 dark:bg-gray-800">
            <h3 class="text-lg font-semibold text-siakad-dark dark:text-white mb-4">Set Biaya Semester</h3>
            <form method="POST" id="biayaForm" class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                @csrf
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-siakad-secondary mb-1">Mahasiswa</label>
                    <select id="mahasiswaBiayaSelect" class="input-saas w-full dark:bg-gray-900 dark:text-white" required>
                        <option value="">Pilih mahasiswa</option>
                        @foreach($mahasiswa as $m)
                        <option value="{{ $m->id }}" data-biaya="{{ $m->biaya_semester }}">{{ $m->nim }} - {{ $m->user->name }} ({{ $m->prodi->nama ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-siakad-secondary mb-1">Biaya Semester</label>
                    <input type="number" name="biaya_semester" id="biayaSemesterInput" min="0" step="0.01" required class="input-saas w-full dark:bg-gray-900 dark:text-white">
                </div>
                <button type="submit" class="btn-primary-saas px-4 py-2.5 rounded-lg text-sm font-medium">Simpan Biaya</button>
            </form>
        </div>
    </div>

    <div class="mb-6">
        <form method="GET" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NIM..." class="input-saas px-4 py-2 text-sm w-full sm:w-64 dark:bg-gray-900 dark:text-white">
            <select name="status" class="input-saas px-4 py-2 text-sm w-full sm:w-44 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Status</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
            <button type="submit" class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium">Filter</button>
            <a href="{{ route('admin.keuangan.index') }}" class="btn-ghost-saas px-4 py-2 rounded-lg text-sm font-medium text-center">Reset</a>
        </form>
    </div>

    <div class="card-saas overflow-hidden dark:bg-gray-800">
        <div class="overflow-x-auto">
            <table class="w-full table-saas">
                <thead>
                    <tr class="bg-siakad-light/30 dark:bg-gray-900">
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Mahasiswa</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Nominal</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Bukti</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Status</th>
                        <th class="text-left py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Verifikasi</th>
                        <th class="text-right py-3 px-5 text-xs font-semibold text-siakad-secondary uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                    @forelse($pembayaran as $row)
                    <tr>
                        <td class="py-4 px-5">
                            <div class="text-sm font-medium text-siakad-dark dark:text-white">{{ $row->mahasiswa->user->name ?? '-' }}</div>
                            <div class="text-xs text-siakad-secondary">{{ $row->mahasiswa->nim ?? '-' }} | Saldo: Rp {{ number_format((float) ($row->mahasiswa->saldo ?? 0), 0, ',', '.') }}</div>
                        </td>
                        <td class="py-4 px-5 text-sm font-semibold text-siakad-dark dark:text-white">Rp {{ number_format((float) $row->nominal, 0, ',', '.') }}</td>
                        <td class="py-4 px-5"><a href="{{ route('admin.keuangan.bukti', $row) }}" target="_blank" class="text-sm text-siakad-primary hover:underline">Lihat bukti</a></td>
                        <td class="py-4 px-5">
                            @php $colors = ['pending' => 'bg-amber-100 text-amber-700', 'approved' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-red-100 text-red-700']; @endphp
                            <span class="inline-flex px-2.5 py-1 text-xs font-semibold rounded-full {{ $colors[$row->status] ?? 'bg-gray-100 text-gray-700' }}">{{ ucfirst($row->status) }}</span>
                            @if($row->catatan)<div class="text-xs text-siakad-secondary mt-1">{{ $row->catatan }}</div>@endif
                        </td>
                        <td class="py-4 px-5 text-xs text-siakad-secondary">
                            {{ $row->verifier?->name ?? '-' }}<br>
                            {{ $row->verified_at?->format('d/m/Y H:i') ?? '-' }}
                        </td>
                        <td class="py-4 px-5 text-right">
                            @if($row->status === 'pending')
                            <div class="flex items-center justify-end gap-2">
                                <form action="{{ route('admin.keuangan.approve', $row) }}" method="POST">@csrf
                                    <button type="submit" onclick="return confirm('Setujui pembayaran dan tambahkan saldo?')" class="px-3 py-2 bg-emerald-600 text-white rounded-lg text-xs font-semibold hover:bg-emerald-700">Approve</button>
                                </form>
                                <form action="{{ route('admin.keuangan.reject', $row) }}" method="POST" class="flex gap-2">@csrf
                                    <input type="text" name="catatan" placeholder="Catatan" required class="input-saas px-3 py-2 text-xs w-40 dark:bg-gray-900 dark:text-white">
                                    <button type="submit" class="px-3 py-2 bg-red-600 text-white rounded-lg text-xs font-semibold hover:bg-red-700">Reject</button>
                                </form>
                            </div>
                            @else
                            <span class="text-sm text-siakad-secondary">Selesai</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="py-12 text-center text-siakad-secondary">Tidak ada data pembayaran</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pembayaran->hasPages())<div class="px-6 py-4 border-t border-siakad-light dark:border-gray-700">{{ $pembayaran->links() }}</div>@endif
    </div>

    <script>
        const mahasiswaSelect = document.getElementById('mahasiswaBiayaSelect');
        const biayaForm = document.getElementById('biayaForm');
        const biayaInput = document.getElementById('biayaSemesterInput');

        mahasiswaSelect.addEventListener('change', function () {
            const selected = this.options[this.selectedIndex];
            biayaInput.value = selected?.dataset?.biaya || 0;
            biayaForm.action = this.value ? `/admin/keuangan/mahasiswa/${this.value}/biaya-semester` : '';
        });
    </script>
</x-app-layout>
