@extends('layouts.app')

@section('title', $campaign['name'])

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col-auto">
            <a href="{{ route('evccid.campaign') }}" class="btn btn-icon" aria-label="Back"><i class="ti ti-arrow-left"></i></a>
        </div>
        <div class="col">
            <div class="page-pretitle">Campaign &middot; {{ $campaign['start'] }} – {{ $campaign['end'] }}</div>
            <h2 class="page-title">{{ $campaign['name'] }}</h2>
        </div>
    </div>
@endsection

@section('content')
    <div class="row row-cards">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title">Register Vehicle</h3>
                </div>
                <div class="card-body">
                    <p class="text-secondary">Pilih VIN untuk didaftarkan ke campaign.</p>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label required">VIN</label>
                            <select class="form-select" multiple size="4">
                                @foreach ($registered as $r)
                                    <option>{{ $r['evccid'] }} ({{ $r['vin'] }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label required">Start Period</label>
                            <input type="date" class="form-control" value="{{ $campaign['start'] }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label required">End Period</label>
                            <input type="date" class="form-control" value="{{ $campaign['end'] }}">
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="button" class="btn btn-primary" data-demo-action="Submitted to campaign (demo)">
                        <i class="ti ti-send me-1"></i>Submit to Campaign</button>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Registered VIN</h3>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter table-tracking">
                        <thead>
                            <tr><th>VIN</th><th>EVCCID</th><th class="w-1">Action</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($registered as $r)
                                <tr>
                                    <td class="font-monospace-sm">{{ $r['vin'] }}</td>
                                    <td><a href="{{ route('evccid.show', $r['evccid']) }}">{{ $r['evccid'] }}</a></td>
                                    <td><button class="btn btn-sm btn-ghost-danger" type="button" data-demo-action="Removed from campaign (demo)"><i class="ti ti-x"></i></button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Campaign Vehicle Summary</h3>
                </div>
                <div class="list-group list-group-flush">
                    @foreach ($summary as $s)
                        <div class="list-group-item">
                            <div class="font-monospace-sm mb-2">{{ $s['vin'] }}</div>
                            <div class="row">
                                <div class="col">
                                    <div class="subheader">Sessions</div>
                                    <div class="h3 mb-0">{{ number_format($s['count']) }}</div>
                                </div>
                                <div class="col">
                                    <div class="subheader">Loyalty consumed</div>
                                    <div class="h3 mb-0">{{ number_format($s['wh']) }} Wh</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
