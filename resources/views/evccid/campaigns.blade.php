@extends('layouts.app')

@section('title', 'Campaign')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">EVCCID</div>
            <h2 class="page-title">Campaign</h2>
        </div>
    </div>
@endsection

@section('content')
    <div class="row row-cards">
        @foreach ($campaigns as $c)
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('evccid.campaign.show', $c['id']) }}" class="card card-link text-reset text-decoration-none h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <span class="avatar bg-green-lt me-3"><i class="ti ti-bolt fs-2"></i></span>
                            <div class="flex-fill">
                                <div class="fw-bold">{{ $c['name'] }}</div>
                                <div class="small text-secondary">{{ $c['start'] }} – {{ $c['end'] }}</div>
                            </div>
                            <i class="ti ti-chevron-right text-secondary"></i>
                        </div>
                        <div class="d-flex align-items-baseline">
                            <div class="h1 mb-0 me-2">{{ number_format($c['vehicles']) }}</div>
                            <div class="text-secondary">vehicles</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection
