@extends('pmb.layouts.app')

@section('title', 'Register PMB')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h4 class="mb-0">Register Akun PMB</h4>
            </div>

            <div class="card-body">
                <form action="{{ route('pmb.register.post') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label>Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>

                    <button class="btn btn-success w-100">
                        Daftar Sekarang
                    </button>
                </form>

                <div class="text-center mt-3">
                    <a href="{{ route('pmb.login') }}">
                        Sudah punya akun?
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
