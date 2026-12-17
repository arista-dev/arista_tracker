@extends('layouts.guest')

@section('title', 'Tracking ' . $tracking['VIN'])
@section('page-class', '')

@section('content')
    <header class="navbar navbar-expand-md d-print-none">
        <div class="container-xl">
            <a href="{{ route('viewer.index') }}" class="brand-link">
                <span class="brand-mark"><i class="ti ti-route-2"></i></span>
                <span class="brand-text">Arista Tracker</span>
            </a>
            <span class="badge bg-azure-lt ms-2">View Only</span>
            <div class="ms-auto">
                <a href="{{ route('login') }}" class="btn btn-sm"><i class="ti ti-login-2 me-1"></i>Login</a>
            </div>
        </div>
    </header>

    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col-auto">
                        <a href="{{ route('viewer.index') }}" class="btn btn-icon" aria-label="Back"><i class="ti ti-arrow-left"></i></a>
                    </div>
                    <div class="col">
                        <div class="page-pretitle">Tracking Detail &middot; {{ $tracking['tracksetName'] }}</div>
                        <h2 class="page-title d-flex align-items-center gap-2 flex-wrap">
                            <span class="font-monospace">{{ $tracking['VIN'] }}</span>
                            <span class="badge bg-{{ $tracking['status']['color'] }}-lt">{{ $tracking['status']['label'] }}</span>
                        </h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="container-xl">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="steps steps-counter steps-blue my-2">
                            @foreach ($statuses as $s)
                                @if ($s['ord'] == $tracking['status']['ord'])
                                    <span class="step-item active">{{ $s['label'] }}</span>
                                @else
                                    <span class="step-item">{{ $s['label'] }}</span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="row row-cards">
                    <div class="col-lg-4">
                        <div class="card mb-3">
                            <div class="card-header"><h3 class="card-title">Search VIN</h3></div>
                            <div class="card-body">
                                @include('viewer.partials.search-form', ['vin' => $tracking['VIN'], 'selectedCompany' => 11, 'selectedTrackSet' => 34])
                            </div>
                        </div>
                        <div class="card mb-3">
                            <div class="card-header"><h3 class="card-title">General Info</h3></div>
                            <div class="card-body">
                                <div class="datagrid datagrid-2">
                                    <div class="datagrid-item">
                                        <div class="datagrid-title">Customer</div>
                                        <div class="datagrid-content">{{ $tracking['customerName'] }}</div>
                                    </div>
                                    <div class="datagrid-item">
                                        <div class="datagrid-title">No. Plat</div>
                                        <div class="datagrid-content">{{ $tracking['plateNbr'] }}</div>
                                    </div>
                                    <div class="datagrid-item">
                                        <div class="datagrid-title">Tipe Unit</div>
                                        <div class="datagrid-content">{{ $tracking['tipeUnit'] }}</div>
                                    </div>
                                    <div class="datagrid-item">
                                        <div class="datagrid-title">Warna Unit</div>
                                        <div class="datagrid-content">{{ $tracking['warnaUnit'] }}</div>
                                    </div>
                                    <div class="datagrid-item">
                                        <div class="datagrid-title">Est. Finish</div>
                                        <div class="datagrid-content">{{ $tracking['estFinish'] }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <a href="#" class="btn btn-outline-secondary w-100" data-demo-action="Download all attachment (demo)">
                            <i class="ti ti-file-zip me-1"></i>Download All Attachment</a>
                    </div>
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header"><h3 class="card-title">Timeline</h3></div>
                            <div class="card-body">
                                <ul class="timeline">
                                    @foreach ($timeline as $item)
                                        <li class="timeline-event">
                                            <div class="timeline-event-icon bg-{{ $item['color'] }}-lt"><i class="ti ti-flag"></i></div>
                                            <div class="card timeline-event-card">
                                                <div class="card-body">
                                                    <div class="text-secondary float-end small">{{ $item['date'] }} {{ $item['time'] }}</div>
                                                    <h4 class="mb-1">{{ $item['label'] }}</h4>
                                                    @if ($item['notes'])
                                                        <p class="text-secondary mb-2">{{ $item['notes'] }}</p>
                                                    @endif
                                                    @if ($item['attachment'])
                                                        <a href="#" class="small" data-demo-action="View attachment (demo)"><i class="ti ti-paperclip me-1"></i>View Attachment (JPG)</a>
                                                    @endif
                                                </div>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
