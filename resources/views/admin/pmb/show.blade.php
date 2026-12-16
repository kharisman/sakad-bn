<x-app-layout>
    @php $bolehUbah = in_array(auth()->user()->effectiveRole(), ['superadmin', 'admin'], true); @endphp
    <x-slot name="header">
        Detail PMB
    </x-slot>

    @php
        $statusOptions = [
            'draft' => 'Draft',
            'submit' => 'Submit',
            'verifikasi' => 'Verifikasi',
            'lulus' => 'Lulus',
            'tidak_lulus' => 'Tidak Lulus',
        ];
    @endphp

    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-siakad-dark dark:text-white">{{ $pendaftar->nama_lengkap }}</h2>
            <p class="text-sm text-siakad-secondary dark:text-gray-400 font-mono">{{ $pendaftar->no_pendaftaran }}</p>
        </div>
        <a href="{{ route('admin.pmb.index') }}" class="btn-ghost-saas px-4 py-2 rounded-lg text-sm font-medium">Kembali</a>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <div class="card-saas p-5 dark:bg-gray-800">
                <h3 class="font-semibold text-siakad-dark dark:text-white mb-4">Data Pendaftaran</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">Email</span>{{ $pendaftar->email }}</div>
                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">No HP</span>{{ $pendaftar->no_hp ?? '-' }}</div>
                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">NIK</span>{{ $pendaftar->nik ?? '-' }}</div>
                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">NISN</span>{{ $pendaftar->nisn ?? '-' }}</div>
                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">Tempat, Tanggal Lahir</span>{{ $pendaftar->tempat_lahir ?? '-' }}, {{ optional($pendaftar->tanggal_lahir)->format('d M Y') ?? '-' }}</div>
                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">Jenis Kelamin</span>{{ $pendaftar->jenis_kelamin === 'L' ? 'Laki-laki' : ($pendaftar->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</div>
                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">Sekolah Asal</span>{{ $pendaftar->sekolah_asal ?? '-' }}</div>
                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">Tahun Lulus</span>{{ $pendaftar->tahun_lulus ?? '-' }}</div>

                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">Gelombang PMB</span>{{ $pendaftar->gelombang?->nama_gelombang ?? '-' }}</div>
                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">Tahun Akademik Tujuan</span>{{ $pendaftar->tahunAkademik?->display_name ?? '-' }}</div>
                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">Prodi Pilihan 1</span>{{ $pendaftar->prodi1?->nama ?? '-' }}</div>
                    <div><span class="block text-xs text-siakad-secondary dark:text-gray-400">Prodi Pilihan 2</span>{{ $pendaftar->prodi2?->nama ?? '-' }}</div>
                    <div class="md:col-span-2"><span class="block text-xs text-siakad-secondary dark:text-gray-400">Alamat</span>{{ $pendaftar->alamat ?? '-' }}</div>
                </div>
            </div>

            <div class="card-saas p-5 dark:bg-gray-800">
                <h3 class="font-semibold text-siakad-dark dark:text-white mb-4">Berkas</h3>
                <div class="overflow-x-auto">
                    <table class="w-full table-saas">
                        <thead>
                            <tr class="border-b border-siakad-light dark:border-gray-700">
                                <th class="text-left py-2 text-xs uppercase text-siakad-secondary dark:text-gray-400">Jenis</th>
                                <th class="text-left py-2 text-xs uppercase text-siakad-secondary dark:text-gray-400">Status</th>
                                <th class="text-left py-2 text-xs uppercase text-siakad-secondary dark:text-gray-400">File</th>
                                <th class="text-left py-2 text-xs uppercase text-siakad-secondary dark:text-gray-400">Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-siakad-light dark:divide-gray-700">
                            @forelse($pendaftar->berkas as $berkas)
                                <tr>
                                    <td class="py-3 pr-4 text-sm">{{ $berkas->jenis_berkas }}</td>
                                    <td class="py-3 pr-4 text-sm">{{ ucfirst($berkas->status_verifikasi) }}<div class="text-xs text-siakad-secondary dark:text-gray-400">{{ $berkas->catatan }}</div></td>
                                    <td class="py-3 pr-4 text-sm"><a class="text-blue-600 hover:underline" href="{{ route('admin.pmb.berkas.file', $berkas) }}" target="_blank">Lihat</a></td>
                                    <td class="py-3 text-sm">
                                        @if($bolehUbah)
                                        <form method="POST" action="{{ route('admin.pmb.berkas.update', $berkas) }}" class="flex flex-col md:flex-row gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status_verifikasi" class="input-saas px-3 py-2 text-sm">
                                                <option value="pending" @selected($berkas->status_verifikasi === 'pending')>Pending</option>
                                                <option value="valid" @selected($berkas->status_verifikasi === 'valid')>Valid</option>
                                                <option value="ditolak" @selected($berkas->status_verifikasi === 'ditolak')>Ditolak</option>
                                            </select>
                                            <input name="catatan" value="{{ $berkas->catatan }}" placeholder="Catatan" class="input-saas px-3 py-2 text-sm">
                                            <button class="btn-primary-saas px-3 py-2 rounded-lg text-sm">Simpan</button>
                                        </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-sm text-siakad-secondary dark:text-gray-400">Belum ada berkas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card-saas p-5 dark:bg-gray-800">
                <h3 class="font-semibold text-siakad-dark dark:text-white mb-4">Status Pendaftaran</h3>
                @if($bolehUbah)
                <form method="POST" action="{{ route('admin.pmb.status.update', $pendaftar) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="input-saas px-4 py-2 text-sm w-full">
                        @foreach($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected($pendaftar->status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium w-full">Update Status</button>
                </form>
                @else
                <p class="text-sm font-medium dark:text-white">{{ $statusOptions[$pendaftar->status] ?? ucfirst((string) $pendaftar->status) }}</p>
                @endif
            </div>

            <div class="card-saas p-5 dark:bg-gray-800">
                <h3 class="font-semibold text-siakad-dark dark:text-white mb-4">Pembayaran</h3>
                @if($pendaftar->pembayaran)
                    <div class="space-y-2 text-sm mb-4">
                        <div class="flex justify-between"><span class="text-siakad-secondary dark:text-gray-400">Nominal</span><span>Rp {{ number_format($pendaftar->pembayaran->nominal, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between"><span class="text-siakad-secondary dark:text-gray-400">SPP per Semester</span><span>Rp {{ number_format($pendaftar->biaya_spp_semester, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between"><span class="text-siakad-secondary dark:text-gray-400">Metode</span><span>{{ $pendaftar->pembayaran->metode ?? '-' }}</span></div>
                        <div class="flex justify-between"><span class="text-siakad-secondary dark:text-gray-400">Tanggal</span><span>{{ optional($pendaftar->pembayaran->tanggal_bayar)->format('d M Y') ?? '-' }}</span></div>
                        @if($pendaftar->pembayaran->bukti_bayar)
                            <a class="text-blue-600 hover:underline" href="{{ route('admin.pmb.pembayaran.bukti', $pendaftar->pembayaran) }}" target="_blank">Lihat bukti bayar</a>
                        @endif
                    </div>
                    @if($bolehUbah)
                    <form method="POST" action="{{ route('admin.pmb.pembayaran.update', $pendaftar->pembayaran) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="input-saas px-4 py-2 text-sm w-full">
                            <option value="pending" @selected($pendaftar->pembayaran->status === 'pending')>Pending</option>
                            <option value="valid" @selected($pendaftar->pembayaran->status === 'valid')>Valid</option>
                            <option value="ditolak" @selected($pendaftar->pembayaran->status === 'ditolak')>Ditolak</option>
                        </select>
                        <button class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium w-full">Update Pembayaran</button>
                    </form>
                    @endif
                @else
                    <p class="text-sm text-siakad-secondary dark:text-gray-400">Pembayaran belum dikirim.</p>
                @endif
            </div>

            <div class="card-saas p-5 dark:bg-gray-800">
                <h3 class="font-semibold text-siakad-dark dark:text-white mb-4">Seleksi</h3>
                @if($bolehUbah)
                <form method="POST" action="{{ route('admin.pmb.seleksi.store', $pendaftar) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs text-siakad-secondary dark:text-gray-400 mb-1">Nilai Ujian</label>
                        <input type="number" step="0.01" min="0" max="100" name="nilai_ujian" value="{{ old('nilai_ujian', $pendaftar->seleksi?->nilai_ujian) }}" class="input-saas px-4 py-2 text-sm w-full">
                    </div>
                    <div>
                        <label class="block text-xs text-siakad-secondary dark:text-gray-400 mb-1">Hasil</label>
                        <select name="hasil" class="input-saas px-4 py-2 text-sm w-full" required>
                            <option value="lulus" @selected(old('hasil', $pendaftar->seleksi?->hasil) === 'lulus')>Lulus</option>
                            <option value="cadangan" @selected(old('hasil', $pendaftar->seleksi?->hasil) === 'cadangan')>Cadangan</option>
                            <option value="tidak_lulus" @selected(old('hasil', $pendaftar->seleksi?->hasil) === 'tidak_lulus')>Tidak Lulus</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-siakad-secondary dark:text-gray-400 mb-1">Tanggal Pengumuman</label>
                        <input type="date" name="tanggal_pengumuman" value="{{ old('tanggal_pengumuman', optional($pendaftar->seleksi?->tanggal_pengumuman)->format('Y-m-d')) }}" class="input-saas px-4 py-2 text-sm w-full" required>
                    </div>
                    <div>
                        <label class="block text-xs text-siakad-secondary dark:text-gray-400 mb-1">Catatan</label>
                        <textarea name="catatan" rows="3" class="input-saas px-4 py-2 text-sm w-full">{{ old('catatan', $pendaftar->seleksi?->catatan) }}</textarea>
                    </div>
                    <button class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium w-full">Simpan Seleksi</button>
                </form>
                @else
                <div class="text-sm space-y-1 dark:text-gray-300">
                    <p>Nilai ujian: {{ $pendaftar->seleksi?->nilai_ujian ?? '-' }}</p>
                    <p>Hasil: {{ $pendaftar->seleksi?->hasil ? ucwords(str_replace('_', ' ', $pendaftar->seleksi->hasil)) : '-' }}</p>
                    <p>Pengumuman: {{ optional($pendaftar->seleksi?->tanggal_pengumuman)->format('d M Y') ?? '-' }}</p>
                    @if($pendaftar->seleksi?->catatan)<p>Catatan: {{ $pendaftar->seleksi->catatan }}</p>@endif
                </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
