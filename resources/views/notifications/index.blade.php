@extends('layouts.app')

@section('title', 'Notifikasi')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <h2 class="page-title">Notifikasi</h2>
        </div>
        <div class="col-auto ms-auto">
            <form method="post" action="{{ route('notifications.read_all') }}">
                @csrf
                <button type="submit" class="btn"><i class="ti ti-checks me-1"></i>Tandai semua dibaca</button>
            </form>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="list-group list-group-flush list-group-hoverable">
            @forelse ($items as $n)
                <a href="{{ $n['url'] }}" @class(['list-group-item list-group-item-action', 'notif-unread' => !$n['read']])>
                    <div class="row align-items-center g-3">
                        <div class="col-auto">
                            <span class="avatar bg-{{ $n['color'] }}-lt"><i class="ti ti-{{ $n['icon'] }}"></i></span>
                        </div>
                        <div class="col text-truncate">
                            <div @class(['fw-medium' => !$n['read']])>{{ $n['title'] }}</div>
                            <div class="text-secondary text-truncate">{{ $n['body'] }}</div>
                        </div>
                        <div class="col-auto text-secondary small">{{ $n['time'] }}</div>
                        <div class="col-auto" style="width: 1.5rem">
                            @unless ($n['read'])
                                <span class="status-dot bg-red d-block"></span>
                            @endunless
                        </div>
                    </div>
                </a>
            @empty
                <div class="list-group-item text-secondary text-center py-5">
                    <i class="ti ti-bell-off d-block fs-1 mb-2"></i>Belum ada notifikasi
                </div>
            @endforelse
        </div>
        @if ($items->hasPages())
            <div class="card-footer">
                @include('layouts.partials.pagination', ['paginator' => $items, 'label' => 'notifikasi'])
            </div>
        @endif
    </div>
@endsection
