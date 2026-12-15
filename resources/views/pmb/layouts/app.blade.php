<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('pmb.dashboard') }}">
            <img src="{{ asset('images/logo-universitas-abdurahman.png') }}" alt="Logo Universitas Abdurahman Palembang" width="42" height="42" class="rounded-circle bg-white object-fit-contain">
            <span>PMB Universitas Abdurahman</span>
        </a>

        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                @auth
                <li class="nav-item">
                    <a href="{{ route('pmb.dashboard') }}" class="nav-link">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('pmb.berkas.index') }}" class="nav-link">Berkas</a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('pmb.pembayaran.edit') }}" class="nav-link">Pembayaran</a>
                </li>
                @if(auth()->user()->pmbPendaftar?->status === 'lulus')
                <li class="nav-item">
                    <a href="{{ route('pmb.spp.edit') }}" class="nav-link">SPP Semester 1</a>
                </li>
                @endif

                <li class="nav-item">
                    <form action="{{ route('pmb.logout') }}" method="POST">
                        @csrf
                        <button class="btn btn-danger btn-sm mt-1">Logout</button>
                    </form>
                </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
