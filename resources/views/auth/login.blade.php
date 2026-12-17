@extends('layouts.guest')

@section('title', 'Login')

@section('content')
    <div class="container container-tight py-4">
        <div class="text-center mb-4">
            <a href="{{ route('login') }}" class="d-inline-flex align-items-center gap-2 text-reset text-decoration-none">
                <span class="brand-mark brand-mark-lg"><i class="ti ti-route-2"></i></span>
                <span class="h1 mb-0">Arista Tracker</span>
            </a>
        </div>

        <div class="card card-md">
            <div class="card-body">
                <h2 class="h2 text-center mb-1">Masuk ke akun Anda</h2>
                <p class="text-secondary text-center mb-4">Gunakan username dan password ADMS Anda.</p>

                <form action="{{ route('dashboard') }}" method="get" autocomplete="off" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <div class="input-icon">
                            <span class="input-icon-addon"><i class="ti ti-user"></i></span>
                            <input type="text" id="username" name="username" class="form-control" placeholder="Username"
                                autocomplete="username" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group input-group-flat">
                            <input type="password" id="password" name="password" class="form-control"
                                placeholder="Password" autocomplete="current-password" required>
                            <span class="input-group-text">
                                <a href="#" class="link-secondary" data-toggle-password="#password" title="Show password"
                                    data-bs-toggle="tooltip"><i class="ti ti-eye"></i></a>
                            </span>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-check">
                            <input type="checkbox" class="form-check-input">
                            <span class="form-check-label">Ingat saya di perangkat ini</span>
                        </label>
                    </div>
                    <div class="form-footer">
                        <button type="submit" class="btn btn-primary w-100"><i class="ti ti-login-2 me-2"></i>Login</button>
                    </div>
                </form>
            </div>
            <div class="hr-text">atau</div>
            <div class="card-body">
                <a href="{{ route('viewer.index') }}" class="btn btn-outline-secondary w-100">
                    <i class="ti ti-eye me-2"></i>Viewer Mode (cek status by VIN)
                </a>
            </div>
        </div>
        <div class="text-center text-secondary mt-3">
            Perusahaan dipilih otomatis setelah login dan bisa diganti dari menu atas.
        </div>
    </div>
@endsection
