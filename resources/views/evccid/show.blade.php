@extends('layouts.app')

@section('title', 'EVCCID ' . $row['evccid'])

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col-auto">
            <a href="{{ route('evccid.index') }}" class="btn btn-icon" aria-label="Back"><i class="ti ti-arrow-left"></i></a>
        </div>
        <div class="col">
            <div class="page-pretitle">EVCCID Detail</div>
            <h2 class="page-title">{{ $row['evccid'] }}</h2>
        </div>
    </div>
@endsection

@section('content')
    @php
        $totalWh = array_sum(array_column($sessions, 'wh'));
    @endphp
    <div class="row row-cards mb-3">
        <div class="col-md-8">
            <div class="card h-100">
                <div class="card-body">
                    <div class="datagrid">
                        <div class="datagrid-item">
                            <div class="datagrid-title">VIN</div>
                            <div class="datagrid-content font-monospace-sm">{{ $row['vin'] }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">Brand</div>
                            <div class="datagrid-content">{{ $row['brand'] }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">Description</div>
                            <div class="datagrid-content">{{ $row['description'] }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">Registered</div>
                            <div class="datagrid-content">{{ $row['createdOn'] }} by {{ $row['createdBy'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="subheader">Total energy</div>
                    <div class="h1 mb-1">{{ number_format($totalWh / 1000, 1) }} kWh</div>
                    <div class="text-secondary">{{ count($sessions) }} charging sessions</div>
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-info">
        <div class="d-flex gap-2">
            <i class="ti ti-info-circle mt-1"></i>
            <div><strong>Note:</strong> data sesi charging diambil dari Arista Power dan bisa terlambat beberapa menit.</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Charging Sessions</h3>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-tracking">
                <thead>
                    <tr>
                        <th>Station Name</th>
                        <th>Chargepoint</th>
                        <th>Connector</th>
                        <th>Session Status</th>
                        <th class="text-end">Wh Consumed</th>
                        <th>Started At</th>
                        <th>Stopped At</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sessions as $s)
                        <tr>
                            <td>{{ $s['station'] }}</td>
                            <td>{{ $s['chargepoint'] }}</td>
                            <td>{{ $s['connector'] }}</td>
                            <td>
                                @if ($s['status'] === 'Charging')
                                    <span class="status status-green"><span class="status-dot status-dot-animated"></span>Charging</span>
                                @else
                                    <span class="status status-secondary">{{ $s['status'] }}</span>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($s['wh']) }}</td>
                            <td class="text-secondary">{{ $s['start'] }}</td>
                            <td class="text-secondary">{{ $s['stop'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
