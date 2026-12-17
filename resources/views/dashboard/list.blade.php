@extends('layouts.app')

@section('title', $step->action)

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col-auto">
            <a href="{{ route('dashboard', ['trackset_id' => $step->trackset_id]) }}" class="btn btn-icon" aria-label="Back"><i class="ti ti-arrow-left"></i></a>
        </div>
        <div class="col">
            <div class="page-pretitle">Dashboard &middot; {{ $step->trackset->name }}</div>
            <h2 class="page-title">Status: {{ $step->action }}</h2>
        </div>
        <div class="col-12 col-md-auto ms-auto">
            <form method="get" class="d-flex gap-2">
                <input type="hidden" name="status" value="{{ $step->id }}">
                <select name="pending" class="form-select" aria-label="Pending filter">
                    <option value="">All</option>
                    <option value="1" {{ request('pending') === '1' ? 'selected' : '' }}>Pending</option>
                </select>
                <button class="btn btn-primary" type="submit">Apply</button>
            </form>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-hover table-tracking">
                <thead>
                    <tr>
                        <th class="w-1">Action</th>
                        <th>Created On</th>
                        <th>TRC Number</th>
                        <th>Assign To</th>
                        <th>Customer Name</th>
                        <th>VIN</th>
                        <th>Plate</th>
                        <th>Tipe Unit</th>
                        <th>Warna Unit</th>
                        <th>Est. Finish</th>
                        <th>Pending</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $t)
                        <tr>
                            <td><a href="{{ route('tracking.show', $t->uuid) }}" class="btn btn-sm btn-primary"><i class="ti ti-eye"></i></a></td>
                            <td class="text-secondary">{{ \App\Support\TrackingPresenter::time($t->created_at) }}</td>
                            <td><a href="{{ route('tracking.show', $t->uuid) }}">{{ $t->trc_number }}</a></td>
                            <td>{{ $t->assignee?->username ?? '-' }}</td>
                            <td>{{ $t->customer_name ?? '-' }}</td>
                            <td class="font-monospace-sm">{{ $t->vin ?? '-' }}</td>
                            <td>{{ $t->plate_number ?? '-' }}</td>
                            <td>{{ $t->unit_type ?? '-' }}</td>
                            <td>{{ $t->unit_color ?? '-' }}</td>
                            <td>{{ $t->est_finish_date?->format('Y-m-d') ?? '-' }}</td>
                            <td>
                                @if ($t->isPending())
                                    <span class="badge bg-red-lt">{{ $t->latestPendingEvent->notes ?: 'Pending' }}</span>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                                @if ($t->isAwaitingRevision())
                                    <span class="badge bg-orange-lt" title="{{ $t->latestStatusEvent->notes }}">Revisi</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="empty py-5">
                                    <div class="empty-icon"><i class="ti ti-mood-empty fs-1"></i></div>
                                    <p class="empty-title">Belum ada tracking di status ini</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('layouts.partials.pagination', ['paginator' => $rows, 'label' => 'tracking'])
    </div>
@endsection
