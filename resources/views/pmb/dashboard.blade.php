@extends('pmb.layouts.app')

@section('title', 'Dashboard PMB')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1">Dashboard PMB</h3>
        <p class="text-muted mb-0">Pantau pendaftaran, berkas, pembayaran, dan hasil seleksi.</p>
    </div>

    @if(!$pendaftar && $gelombangAktif)
        <a href="{{ route('pmb.pendaftaran.create') }}" class="btn btn-primary">
            Daftar PMB
        </a>
    @endif
</div>

@if($pendaftar?->status === 'lulus')
<div class="alert alert-success d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <div><strong>Selamat, Anda lulus seleksi.</strong><br>Silakan transfer SPP semester 1 sebesar Rp {{ number_format($pendaftar->biaya_spp_semester, 0, ',', '.') }} untuk aktivasi sebagai mahasiswa.</div>
    <a href="{{ route('pmb.spp.edit') }}" class="btn btn-success">Upload Bukti SPP</a>
</div>
@endif

@if($pendaftar)
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">No Pendaftaran</div>
                <div class="fs-5 fw-semibold">{{ $pendaftar->no_pendaftaran }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Status Pendaftaran</div>
                <span class="badge bg-primary text-uppercase">{{ str_replace('_', ' ', $pendaftar->status) }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Pembayaran</div>
                <span class="badge bg-{{ $pendaftar->pembayaran?->status === 'valid' ? 'success' : 'warning' }}">
                    {{ $pendaftar->pembayaran?->status ?? 'belum dikirim' }}
                </span>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-primary text-white">
        Data Pendaftaran
    </div>

    <div class="card-body">
        <table class="table table-bordered mb-0">
            <tr>
                <th width="30%">Nama Lengkap</th>
                <td>{{ $pendaftar->nama_lengkap }}</td>
            </tr>
            <tr>
                <th>Email</th>
                <td>{{ $pendaftar->email }}</td>
            </tr>
            <tr>
                <th>No HP</th>
                <td>{{ $pendaftar->no_hp ?? '-' }}</td>
            </tr>
            <tr>
                <th>Sekolah Asal</th>
                <td>{{ $pendaftar->sekolah_asal ?? '-' }}</td>
            </tr>

            <tr>
                <th>Prodi Pilihan 1</th>
                <td>{{ $pendaftar->prodi1?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <th>Prodi Pilihan 2</th>
                <td>{{ $pendaftar->prodi2?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <th>Gelombang PMB</th>
                <td>{{ $pendaftar->gelombang?->nama_gelombang ?? '-' }}</td>
            </tr>
            <tr>
                <th>Tahun Akademik PMB</th>
                <td>{{ $pendaftar->tahunAkademik?->display_name ?? '-' }}</td>
            </tr>
            <tr>
                <th>SPP per Semester</th>
                <td>Rp {{ number_format($pendaftar->biaya_spp_semester, 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">Berkas</div>
            <div class="card-body">
                <p class="mb-3">{{ $pendaftar->berkas->count() }} berkas sudah diunggah.</p>
                <a href="{{ route('pmb.berkas.index') }}" class="btn btn-outline-primary">Kelola Berkas</a>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header">Hasil Seleksi</div>
            <div class="card-body">
                @if($pendaftar->seleksi)
                    <div class="fw-semibold text-uppercase">{{ str_replace('_', ' ', $pendaftar->seleksi->hasil) }}</div>
                    <div class="text-muted">Nilai: {{ $pendaftar->seleksi->nilai_ujian ?? '-' }}</div>
                    <div>{{ $pendaftar->seleksi->catatan }}</div>
                @else
                    <p class="mb-0 text-muted">Hasil seleksi belum diumumkan.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@else
<div class="alert {{ $gelombangAktif ? 'alert-warning' : 'alert-secondary' }}">
    @if($gelombangAktif)
        {{ $gelombangAktif->nama_gelombang }} sedang dibuka untuk tahun akademik {{ $gelombangAktif->tahunAkademik->display_name }}.
        SPP per semester: <strong>Rp {{ number_format($gelombangAktif->biaya_spp_semester, 0, ',', '.') }}</strong>.
    @else
        Pendaftaran PMB belum dibuka atau periode pendaftaran sudah ditutup.
    @endif
</div>
@endif
@endsection
