@php
    $prefix = $gelombangItem?->id ? 'edit_'.$gelombangItem->id : 'create';
@endphp

<div>
    <label for="{{ $prefix }}_nama_gelombang" class="block text-xs text-siakad-secondary dark:text-gray-400 mb-1">Nama Gelombang</label>
    <input id="{{ $prefix }}_nama_gelombang" type="text" name="nama_gelombang" value="{{ old('nama_gelombang', $gelombangItem?->nama_gelombang) }}" class="input-saas px-4 py-2 text-sm w-full" required>
</div>
<div>
    <label for="{{ $prefix }}_tahun_akademik_id" class="block text-xs text-siakad-secondary dark:text-gray-400 mb-1">Tahun Akademik Tujuan</label>
    <select id="{{ $prefix }}_tahun_akademik_id" name="tahun_akademik_id" class="input-saas px-4 py-2 text-sm w-full" required>
        <option value="">Pilih tahun akademik</option>
        @foreach($tahunAkademik as $ta)
            <option value="{{ $ta->id }}" @selected((string) old('tahun_akademik_id', $gelombangItem?->tahun_akademik_id) === (string) $ta->id)>
                {{ $ta->display_name }}
            </option>
        @endforeach
    </select>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-3">
    <div>
        <label for="{{ $prefix }}_tanggal_mulai" class="block text-xs text-siakad-secondary dark:text-gray-400 mb-1">Tanggal Mulai</label>
        <input id="{{ $prefix }}_tanggal_mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', optional($gelombangItem?->tanggal_mulai)->format('Y-m-d')) }}" class="input-saas px-4 py-2 text-sm w-full" required>
    </div>
    <div>
        <label for="{{ $prefix }}_tanggal_selesai" class="block text-xs text-siakad-secondary dark:text-gray-400 mb-1">Tanggal Selesai</label>
        <input id="{{ $prefix }}_tanggal_selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', optional($gelombangItem?->tanggal_selesai)->format('Y-m-d')) }}" class="input-saas px-4 py-2 text-sm w-full" required>
    </div>
</div>
<div>
    <label for="{{ $prefix }}_biaya_pendaftaran" class="block text-xs text-siakad-secondary dark:text-gray-400 mb-1">Biaya Pendaftaran</label>
    <input id="{{ $prefix }}_biaya_pendaftaran" type="number" min="0" step="0.01" name="biaya_pendaftaran" value="{{ old('biaya_pendaftaran', $gelombangItem?->biaya_pendaftaran) }}" class="input-saas px-4 py-2 text-sm w-full" required>
</div>
<div>
    <label for="{{ $prefix }}_biaya_spp_semester" class="block text-xs text-siakad-secondary dark:text-gray-400 mb-1">SPP per Semester</label>
    <input id="{{ $prefix }}_biaya_spp_semester" type="number" min="0" step="0.01" name="biaya_spp_semester" value="{{ old('biaya_spp_semester', $gelombangItem?->biaya_spp_semester) }}" class="input-saas px-4 py-2 text-sm w-full" required>
    <p class="mt-1 text-[11px] text-siakad-secondary dark:text-gray-400">Tarif ini dikunci ketika calon mahasiswa mendaftar.</p>
</div>
<div>
    <label for="{{ $prefix }}_status" class="block text-xs text-siakad-secondary dark:text-gray-400 mb-1">Status</label>
    <select id="{{ $prefix }}_status" name="status" class="input-saas px-4 py-2 text-sm w-full" required>
        <option value="aktif" @selected(old('status', $gelombangItem?->status ?? 'aktif') === 'aktif')>Aktif</option>
        <option value="nonaktif" @selected(old('status', $gelombangItem?->status) === 'nonaktif')>Nonaktif</option>
    </select>
</div>
