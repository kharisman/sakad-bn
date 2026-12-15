@extends('pmb.layouts.app')

@section('title', 'Pembayaran SPP Semester 1')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h3 class="mb-1">Pembayaran SPP Semester 1</h3><p class="text-muted mb-0">Selesaikan pembayaran untuk aktivasi status mahasiswa.</p></div>
    <a href="{{ route('pmb.dashboard') }}" class="btn btn-outline-secondary">Kembali</a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="alert alert-info d-flex justify-content-between"><span>Nominal SPP Semester 1</span><strong>Rp {{ number_format($pendaftar->biaya_spp_semester, 0, ',', '.') }}</strong></div>
        @if($pendaftar->pembayaranSpp)
            <div class="alert {{ $pendaftar->pembayaranSpp->status === 'rejected' ? 'alert-danger' : 'alert-warning' }}">
                Status: <strong>{{ strtoupper($pendaftar->pembayaranSpp->status) }}</strong>
                @if($pendaftar->pembayaranSpp->catatan)<div>Catatan: {{ $pendaftar->pembayaranSpp->catatan }}</div>@endif
            </div>
        @endif

        @if(!$pendaftar->pembayaranSpp || $pendaftar->pembayaranSpp->status === 'rejected')
            <form method="POST" action="{{ route('pmb.spp.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3"><label class="form-label">Tanggal Transfer</label><input type="date" name="tanggal_transfer" value="{{ old('tanggal_transfer', today()->toDateString()) }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Bukti Transfer</label><input type="file" name="bukti_transfer" accept=".jpg,.jpeg,.png,.pdf" class="form-control" required><div class="form-text">JPG, PNG, atau PDF maksimal 4 MB.</div></div>
                <button class="btn btn-primary">Kirim Bukti Transfer</button>
            </form>
        @endif
    </div>
</div>
@endsection
