@extends('pmb.layouts.app')

@section('title', 'Pendaftaran PMB')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1">Form Pendaftaran PMB</h3>
        <p class="text-muted mb-0">
            Lengkapi data calon mahasiswa baru untuk {{ $gelombang->nama_gelombang }}.
        </p>
    </div>
    <a href="{{ route('pmb.dashboard') }}" class="btn btn-outline-secondary">Kembali</a>
</div>

<div class="alert alert-info d-flex justify-content-between align-items-center">
    <span>SPP per semester untuk {{ $gelombang->nama_gelombang }}</span>
    <strong>Rp {{ number_format($gelombang->biaya_spp_semester, 0, ',', '.') }}</strong>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form action="{{ route('pmb.pendaftaran.store') }}" method="POST">
            @csrf

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', auth()->user()->name) }}" class="form-control" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" class="form-control" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">NIK</label>
                    <input type="text" name="nik" value="{{ old('nik') }}" class="form-control">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">NISN</label>
                    <input type="text" name="nisn" value="{{ old('nisn') }}" class="form-control">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}" class="form-control">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" class="form-control">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="form-select">
                        <option value="">-- Pilih --</option>
                        <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">No HP</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp') }}" class="form-control">
                </div>

                <div class="col-12 mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" rows="3" class="form-control">{{ old('alamat') }}</textarea>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Sekolah Asal</label>
                    <input type="text" name="sekolah_asal" value="{{ old('sekolah_asal') }}" class="form-control">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Jurusan Sekolah</label>
                    <input type="text" name="jurusan_sekolah" value="{{ old('jurusan_sekolah') }}" class="form-control">
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Tahun Lulus</label>
                    <input type="number" name="tahun_lulus" value="{{ old('tahun_lulus') }}" class="form-control">
                </div>



                <div class="col-md-6 mb-3">
                    <label class="form-label">Prodi Pilihan 1</label>
                    <select name="prodi_pilihan_1" class="form-select" required>
                        <option value="">-- Pilih Prodi --</option>
                        @foreach($prodi as $item)
                            <option value="{{ $item->id }}" @selected((string) old('prodi_pilihan_1') === (string) $item->id)>
                                {{ $item->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Prodi Pilihan 2</label>
                    <select name="prodi_pilihan_2" class="form-select">
                        <option value="">-- Pilih Prodi --</option>
                        @foreach($prodi as $item)
                            <option value="{{ $item->id }}" @selected((string) old('prodi_pilihan_2') === (string) $item->id)>
                                {{ $item->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Tahun Akademik Tujuan</label>
                    <input type="text" value="{{ $gelombang->tahunAkademik->display_name }}" class="form-control" readonly>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Biaya PMB</label>
                    <input type="text" value="Rp {{ number_format((float) $gelombang->biaya_pendaftaran, 0, ',', '.') }}" class="form-control" readonly>
                </div>
            </div>

            <button class="btn btn-primary">
                Simpan Pendaftaran
            </button>
        </form>
    </div>
</div>
@endsection
