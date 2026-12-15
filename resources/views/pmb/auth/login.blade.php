@extends('pmb.layouts.app')

@section('title', 'Login PMB')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <div class="d-flex align-items-center gap-3">
                    <img src="{{ asset('images/logo-universitas-abdurahman.png') }}" alt="Logo Universitas Abdurahman Palembang" width="52" height="52" class="rounded-circle bg-white object-fit-contain">
                    <h4 class="mb-0">Login PMB</h4>
                </div>
            </div>

            <div class="card-body">
                <form action="{{ route('pmb.login.post') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <button class="btn btn-primary w-100">
                        Login
                    </button>
                </form>

                <div class="text-center mt-3">
                    <a href="{{ route('pmb.register') }}">
                        Belum punya akun?
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
