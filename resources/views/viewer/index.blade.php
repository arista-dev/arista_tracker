@extends('layouts.guest')

@section('title', 'Viewer Mode')

@section('content')
    <div class="container container-tight py-4">
        <div class="text-center mb-4">
            <span class="d-inline-flex align-items-center gap-2">
                <span class="brand-mark brand-mark-lg"><i class="ti ti-route-2"></i></span>
                <span class="h1 mb-0">Arista Tracker</span>
            </span>
        </div>
        <div class="card card-md">
            <div class="card-body">
                <div class="text-center mb-4">
                    <span class="badge bg-azure-lt mb-2"><i class="ti ti-eye me-1"></i>View Only Mode</span>
                    <h2 class="h2 mb-1">Cek status unit</h2>
                    <p class="text-secondary mb-0">Masukkan VIN, PT dan trackset untuk melihat progres.</p>
                </div>
                @include('viewer.partials.search-form')
            </div>
        </div>
        <div class="text-center text-secondary mt-3">
            Punya akun? <a href="{{ route('login') }}">Login</a>
        </div>
    </div>
@endsection
