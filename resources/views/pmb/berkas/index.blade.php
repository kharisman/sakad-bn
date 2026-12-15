@extends('pmb.layouts.app')

@section('title', 'Berkas PMB')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1">Berkas PMB</h3>
        <p class="text-muted mb-0">Unggah dokumen persyaratan pendaftaran.</p>
    </div>
    <a href="{{ route('pmb.dashboard') }}" class="btn btn-outline-secondary">Kembali</a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form action="{{ route('pmb.berkas.store') }}" method="POST" enctype="multipart/form-data" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label">Jenis Berkas</label>
                <select name="jenis_berkas" class="form-select" required>
                    <option value="">-- Pilih --</option>
                    <option value="KTP">KTP</option>
                    <option value="Ijazah">Ijazah</option>
                    <option value="Transkrip Nilai">Transkrip Nilai</option>
                    <option value="Foto">Foto</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">File</label>
                <input type="file" name="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                <div class="form-text">Format PDF/JPG/PNG, maksimal 2 MB.</div>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100">Unggah</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">Daftar Berkas</div>
    <div class="table-responsive">
        <table class="table table-bordered mb-0">
            <thead>
                <tr>
                    <th>Jenis</th>
                    <th>Status</th>
                    <th>Catatan</th>
                    <th>File</th>
                    <th width="100">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pendaftar->berkas as $berkas)
                    <tr>
                        <td>{{ $berkas->jenis_berkas }}</td>
                        <td><span class="badge bg-secondary">{{ $berkas->status_verifikasi }}</span></td>
                        <td>{{ $berkas->catatan ?? '-' }}</td>
                        <td><a href="{{ asset('storage/'.$berkas->file_path) }}" target="_blank">Lihat</a></td>
                        <td>
                            @if($berkas->status_verifikasi !== 'valid')
                                <form action="{{ route('pmb.berkas.destroy', $berkas) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted">Belum ada berkas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
