@extends('layouts.app')

@section('title', 'Tracking List')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Tracking</div>
            <h2 class="page-title">Tracking List</h2>
        </div>
        {{-- <div class="col-auto ms-auto d-print-none">
            <div class="btn-list">
                <a href="{{ route('scanqr.index') }}" class="btn btn-outline-primary">
                    <i class="ti ti-qrcode me-1"></i>Scan QR
                </a>
                @if ($canCreate)
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-new-tracking">
                        <i class="ti ti-plus me-1"></i>Add New
                    </button>
                @endif
            </div>
        </div> --}}
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-body border-bottom py-3">
            <form method="get" action="{{ route('tracking.index') }}" class="row g-2 align-items-center" autocomplete="off">
                <div class="col-12 col-md">
                    <div class="input-icon">
                        <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                        <input type="search" name="search" class="form-control" value="{{ request('search') }}"
                            placeholder="Search TRC number / VIN / plate number / customer" aria-label="Search">
                    </div>
                </div>
                <div class="col-6 col-md-auto">
                    <select name="trackset_id" class="form-select" aria-label="Trackset" onchange="this.form.submit()">
                        <option value="">All Tracksets</option>
                        @foreach ($filterTrackSets ?? $trackSets as $ts)
                            <option value="{{ $ts->id }}"
                                {{ (int) request('trackset_id') === $ts->id ? 'selected' : '' }}>{{ $ts->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-auto">
                    <select name="status" class="form-select" aria-label="Status" onchange="this.form.submit()">
                        <option value="">All status</option>
                        @foreach (['wip' => 'Work in progress', 'pending' => 'Pending', 'finish' => 'Finish'] as $value => $label)
                            <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>
                                {{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary"><i class="ti ti-search me-1"></i>Cari</button>
                </div>
                @if (request()->hasAny(['search', 'trackset_id', 'status']))
                    <div class="col-auto">
                        <a href="{{ route('tracking.index') }}" class="btn btn-icon" title="Reset filters"><i
                                class="ti ti-x"></i></a>
                    </div>
                @endif
            </form>
        </div>

        <div class="table-responsive">
            <table class="table card-table table-vcenter table-hover table-tracking" id="table-tracking">
                <thead>
                    <tr>
                        <th class="w-1">Action</th>
                        <th>Created On</th>
                        <th>TRC Number</th>
                        <th>VIN</th>
                        <th>Plate</th>
                        <th>Customer</th>
                        <th>Tipe / Warna Unit</th>
                        <th>Assign To</th>
                        <th>Est. Finish</th>
                        <th>Track Set</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($trackings as $t)
                        <tr>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a href="{{ route('tracking.show', $t->uuid) }}" class="btn btn-sm btn-primary"
                                        title="Detail"><i class="ti ti-eye"></i></a>
                                    @if ($canDelete)
                                        <form method="post" action="{{ route('tracking.destroy', $t->uuid) }}"
                                            onsubmit="return confirm('Hapus tracking {{ $t->trc_number }}?')">
                                            @csrf
                                            <input type="hidden" name="_method" value="DELETE">
                                            <button type="submit" class="btn btn-sm btn-ghost-danger" title="Delete"><i
                                                    class="ti ti-trash"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                            <td class="text-secondary">{{ \App\Support\TrackingPresenter::time($t->created_at) }}</td>
                            <td><a href="{{ route('tracking.show', $t->uuid) }}"
                                    class="fw-medium">{{ $t->trc_number }}</a></td>
                            <td class="font-monospace-sm">{{ $t->vin ?? '-' }}</td>
                            <td>{{ $t->plate_number ?? '-' }}</td>
                            <td>{{ $t->customer_name ?? '-' }}</td>
                            <td>{{ $t->unit_type ?? '-' }}<div class="small text-secondary">{{ $t->unit_color }}</div>
                            </td>
                            <td>{{ $t->assignee?->username ?? '-' }}</td>
                            <td>{{ $t->est_finish_date?->format('Y-m-d') ?? '-' }}</td>
                            <td>{{ $t->trackset?->name }}</td>
                            <td>
                                <span
                                    class="badge bg-{{ \App\Support\TrackingPresenter::statusColor($t) }}-lt">{{ $t->currentDetail?->action }}</span>
                                @if ($t->isPending())
                                    <span class="badge bg-red-lt"
                                        title="{{ $t->latestPendingEvent->notes }}">Pending</span>
                                @endif
                                @if ($t->isAwaitingRevision())
                                    <span class="badge bg-orange-lt"
                                        title="{{ $t->latestStatusEvent->notes }}">Revisi</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="empty py-4">
                                    <div class="empty-icon"><i class="ti ti-search fs-1"></i></div>
                                    <p class="empty-title">Tidak ada tracking</p>
                                    <p class="empty-subtitle text-secondary">Coba ubah filter atau kata kunci.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('layouts.partials.pagination', ['paginator' => $trackings, 'label' => 'tracking'])
    </div>
@endsection

@section('modals')
    @if ($canCreate)
        @include('tracking.partials.modal-new')
    @endif
@endsection
