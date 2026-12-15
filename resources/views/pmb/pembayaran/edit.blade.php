@extends('pmb.layouts.app')

@section('title', 'Pembayaran PMB')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1">Pembayaran PMB</h3>
        <p class="text-muted mb-0">Kirim bukti pembayaran sesuai biaya gelombang PMB.</p>
    </div>
    <a href="{{ route('pmb.dashboard') }}" class="btn btn-outline-secondary">Kembali</a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        @if($pendaftar->gelombang)
            <div class="alert alert-info">
                Biaya {{ $pendaftar->gelombang->nama_gelombang }}:
                <strong>Rp {{ number_format((float) $pendaftar->gelombang->biaya_pendaftaran, 0, ',', '.') }}</strong>
            </div>
        @endif

        <div class="card border-primary mb-4">
            <div class="card-header bg-primary text-white">
                Informasi Transfer
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="text-muted small">Bank</div>
                        <div class="fw-semibold">{{ config('pmb.payment.bank_name') }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">No Rekening</div>
                        <div class="fw-semibold font-monospace">{{ config('pmb.payment.account_number') }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Atas Nama</div>
                        <div class="fw-semibold">{{ config('pmb.payment.account_name') }}</div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small">Catatan</div>
                        <div>{{ config('pmb.payment.instructions') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <form action="{{ route('pmb.pembayaran.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nominal</label>
                    <input type="text" value="Rp {{ number_format((float) $pendaftar->gelombang->biaya_pendaftaran, 0, ',', '.') }}" class="form-control" readonly>
                    @if($pendaftar->pembayaran && $pendaftar->pembayaran->nominal != $pendaftar->gelombang->biaya_pendaftaran)
                        <div class="form-text text-warning">
                            Nominal tersimpan sebelumnya akan disesuaikan saat bukti pembayaran dikirim ulang.
                        </div>
                    @endif
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Metode</label>
                    <input type="text" name="metode" value="{{ old('metode', $pendaftar->pembayaran?->metode) }}" class="form-control" placeholder="Transfer bank, virtual account, tunai">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Tanggal Bayar</label>
                    <input type="date" name="tanggal_bayar" value="{{ old('tanggal_bayar', optional($pendaftar->pembayaran?->tanggal_bayar)->format('Y-m-d')) }}" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Bukti Bayar</label>
                    <input type="file" name="bukti_bayar" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    @if($pendaftar->pembayaran?->bukti_bayar)
                        <div class="form-text">
                            File saat ini: <a href="{{ asset('storage/'.$pendaftar->pembayaran->bukti_bayar) }}" target="_blank">lihat bukti</a>
                        </div>
                    @endif
                </div>
            </div>

            <button class="btn btn-primary">Kirim Pembayaran</button>
        </form>
    </div>
</div>
@endsection
