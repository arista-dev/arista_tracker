@extends('layouts.app')

@section('title', 'Tidak ada akses')

@section('content')
    <div class="empty">
        <div class="empty-icon"><i class="ti ti-lock" style="font-size:3rem"></i></div>
        <p class="empty-title">Belum ada menu untuk role Anda</p>
        <p class="empty-subtitle text-secondary">
            Role <b>{{ $user['role_name'] ?? '-' }}</b> di {{ $currentCompany['name'] ?? 'perusahaan ini' }} belum punya izin membuka halaman apa pun.
            Hubungi administrator untuk menambahkan izin, atau pilih perusahaan lain di header.
        </p>
        <div class="empty-action">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary"><i class="ti ti-logout me-1"></i>Logout</button>
            </form>
        </div>
    </div>
@endsection
