@switch($entity)
    @case(\App\Models\FeederMapping::ENTITY_PRODI)
        <div class="font-semibold text-siakad-dark dark:text-white">{{ $row->nama }}</div>
        <div class="text-xs text-siakad-secondary dark:text-gray-400">Program Studi</div>
        @break

    @case(\App\Models\FeederMapping::ENTITY_DOSEN)
        <div class="font-semibold text-siakad-dark dark:text-white">{{ $row->user?->name ?? '-' }}</div>
        <div class="text-xs text-siakad-secondary dark:text-gray-400">NIDN {{ $row->nidn }} | {{ $row->prodi?->nama ?? '-' }}</div>
        @break

    @case(\App\Models\FeederMapping::ENTITY_MAHASISWA)
        <div class="font-semibold text-siakad-dark dark:text-white">{{ $row->user?->name ?? '-' }}</div>
        <div class="text-xs text-siakad-secondary dark:text-gray-400">{{ $row->nim }} | {{ $row->prodi?->nama ?? '-' }} | {{ $row->angkatan }}</div>
        @break

    @case(\App\Models\FeederMapping::ENTITY_MATA_KULIAH)
        <div class="font-semibold text-siakad-dark dark:text-white">{{ $row->nama_mk }}</div>
        <div class="text-xs text-siakad-secondary dark:text-gray-400">{{ $row->kode_mk }} | {{ $row->sks }} SKS | Sem {{ $row->semester }} | {{ $row->prodi?->nama ?? '-' }}</div>
        @break

    @case(\App\Models\FeederMapping::ENTITY_KELAS)
        <div class="font-semibold text-siakad-dark dark:text-white">{{ $row->mataKuliah?->nama_mk ?? '-' }} - Kelas {{ $row->nama_kelas }}</div>
        <div class="text-xs text-siakad-secondary dark:text-gray-400">{{ $row->tahunAkademik?->display_name ?? '-' }} | {{ $row->dosen?->user?->name ?? '-' }}</div>
        @break

    @case(\App\Models\FeederMapping::ENTITY_KRS)
        <div class="font-semibold text-siakad-dark dark:text-white">{{ $row->krs?->mahasiswa?->user?->name ?? '-' }}</div>
        <div class="text-xs text-siakad-secondary dark:text-gray-400">{{ $row->krs?->mahasiswa?->nim ?? '-' }} | {{ $row->kelas?->mataKuliah?->kode_mk ?? '-' }} | {{ $row->krs?->tahunAkademik?->display_name ?? '-' }}</div>
        @break

    @case(\App\Models\FeederMapping::ENTITY_NILAI)
        <div class="font-semibold text-siakad-dark dark:text-white">{{ $row->mahasiswa?->user?->name ?? '-' }}</div>
        <div class="text-xs text-siakad-secondary dark:text-gray-400">{{ $row->mahasiswa?->nim ?? '-' }} | {{ $row->kelas?->mataKuliah?->kode_mk ?? '-' }} | {{ $row->nilai_angka ?? '-' }} / {{ $row->nilai_huruf ?? '-' }}</div>
        @break
@endswitch
