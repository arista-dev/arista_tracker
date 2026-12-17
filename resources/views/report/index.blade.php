@extends('layouts.app')

@section('title', 'Report')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Report</div>
            <h2 class="page-title">Tracking Report</h2>
        </div>
        <div class="col-auto ms-auto d-print-none">
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modal-export">
                <i class="ti ti-file-spreadsheet me-1"></i>Export to Excel
            </button>
        </div>
    </div>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title">Report Filters</h3>
        </div>
        <div class="card-body">
            <form class="row g-3 align-items-end" method="get">
                <div class="col-md-4">
                    <label class="form-label">Track Set</label>
                    <select class="form-select" name="trackset_id">
                        <option value="">All Tracksets</option>
                        @foreach ($trackSets as $ts)
                            <option value="{{ $ts['id'] }}">{{ $ts['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label required">Start Date</label>
                    <div class="input-icon">
                        <span class="input-icon-addon"><i class="ti ti-calendar"></i></span>
                        <input type="date" class="form-control" name="start_date" value="2026-12-01">
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label required">End Date</label>
                    <div class="input-icon">
                        <span class="input-icon-addon"><i class="ti ti-calendar"></i></span>
                        <input type="date" class="form-control" name="end_date" value="2026-12-14">
                    </div>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="ti ti-filter me-1"></i>Filter</button>
                    <button type="reset" class="btn btn-icon" title="Clear filters"><i class="ti ti-x"></i></button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Tracking Report <span class="text-secondary small ms-2">01 Dec 2026 – 14 Dec 2026</span></h3>
            <div class="card-actions">
                <div class="input-icon">
                    <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                    <input type="search" class="form-control form-control-sm" placeholder="Search…" data-table-search="#table-report">
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-striped table-tracking" id="table-report">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Doc Number</th>
                        <th>VIN</th>
                        <th>Plate</th>
                        <th>Customer</th>
                        <th>Tipe Unit</th>
                        <th>Status</th>
                        @foreach ($statuses as $s)
                            <th class="text-center">{{ $s['label'] }}</th>
                        @endforeach
                        <th class="text-end">Leadtime (hari)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $i => $t)
                        <tr data-row>
                            <td class="text-secondary">{{ $i + 1 }}</td>
                            <td><a href="{{ route('tracking.show', $t['uuid']) }}">{{ $t['docNbr'] }}</a></td>
                            <td class="font-monospace-sm">{{ $t['VIN'] }}</td>
                            <td>{{ $t['plateNbr'] }}</td>
                            <td>{{ $t['customerName'] }}</td>
                            <td>{{ $t['tipeUnit'] }}</td>
                            <td><span class="badge bg-{{ $t['status']['color'] }}-lt">{{ $t['status']['label'] }}</span></td>
                            @foreach ($statuses as $s)
                                <td class="text-center small">
                                    @if ($s['ord'] <= $t['status']['ord'])
                                        {{ sprintf('%02d/12 %02d:%02d', 6 + $s['ord'], 8 + $s['ord'], ($t['id'] + $s['ord'] * 7) % 60) }}
                                    @else
                                        <span class="text-secondary">-</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-end">{{ $t['status']['ord'] + ($t['id'] % 3) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex align-items-center">
            <p class="m-0 text-secondary">Showing {{ count($rows) }} entries</p>
        </div>
    </div>
@endsection

@section('modals')
    <div class="modal modal-blur fade" id="modal-export" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-status bg-success"></div>
                <div class="modal-body text-center py-4">
                    <i class="ti ti-file-spreadsheet text-success" style="font-size: 3rem;"></i>
                    <h3 class="mt-2">Export to Excel</h3>
                    <div class="text-secondary mb-3">Laporan dibuat di background. Anda bisa download setelah selesai.</div>
                    <div class="progress progress-sm mb-2">
                        <div class="progress-bar progress-bar-indeterminate bg-success"></div>
                    </div>
                    <div class="small text-secondary">Processing… tracking_report_20261214.xlsx</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success ms-auto" data-demo-action="Download Excel (demo)">
                        <i class="ti ti-download me-1"></i>Download Excel</button>
                </div>
            </div>
        </div>
    </div>
@endsection
