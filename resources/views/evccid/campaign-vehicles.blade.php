@extends('layouts.app')

@section('title', 'Campaign Vehicle')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">EVCCID</div>
            <h2 class="page-title">Campaign Vehicle</h2>
        </div>
    </div>
@endsection

@section('content')
    <div class="accordion" id="accordion-campaign">
        @foreach ($campaigns as $i => $c)
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button {{ $i === 0 ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse"
                        data-bs-target="#campaign-{{ $c['id'] }}" aria-expanded="{{ $i === 0 ? 'true' : 'false' }}">
                        <span class="fw-medium">{{ $c['name'] }}</span>
                        <span class="badge bg-green-lt ms-2">{{ count($vehicles) }} Vehicle(s)</span>
                    </button>
                </h2>
                <div id="campaign-{{ $c['id'] }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}"
                    data-bs-parent="#accordion-campaign">
                    <div class="accordion-body p-0">
                        <div class="table-responsive">
                            <table class="table table-vcenter mb-0 table-tracking">
                                <thead>
                                    <tr><th>VIN</th><th>EVCCID</th><th>Owner</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($vehicles as $v)
                                        <tr>
                                            <td class="font-monospace-sm">{{ $v['vin'] }}</td>
                                            <td><a href="{{ route('evccid.show', $v['evccid']) }}">{{ $v['evccid'] }}</a></td>
                                            <td>{{ $v['description'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
