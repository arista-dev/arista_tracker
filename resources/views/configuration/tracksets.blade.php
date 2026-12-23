@extends('layouts.app')

@section('title', 'Track Set')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Configuration &middot; {{ $company->code }}</div>
            <h2 class="page-title">Track Set Management</h2>
        </div>
        <div class="col-auto ms-auto">
            <a href="{{ route('configuration.trackset.create') }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i>Add New</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Track Set List</h3>
            <div class="card-actions">
                <div class="input-icon">
                    <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                    <input type="search" class="form-control form-control-sm" placeholder="Cari Track Set" data-table-search="#table-tracksets">
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-hover" id="table-tracksets">
                <thead>
                    <tr>
                        <th class="w-1">Action</th>
                        <th>Name</th>
                        <th>Company</th>
                        <th class="text-center">Steps</th>
                        <th class="text-center">Trackings</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($trackSets as $ts)
                        <tr data-row>
                            <td>
                                <a href="{{ route('configuration.trackset.show', $ts->id) }}" class="btn btn-sm btn-primary" title="Kelola step"><i class="ti ti-edit"></i></a>
                            </td>
                            <td><a href="{{ route('configuration.trackset.show', $ts->id) }}" class="fw-medium">{{ $ts->name }}</a></td>
                            <td>
                                <span class="badge bg-{{ $ts->company_id === $company->id ? 'blue' : 'purple' }}-lt"
                                    title="{{ $ts->company->name }}">{{ $ts->company->code }}</span>
                                @if ($ts->company_id !== $company->id)<span class="small text-secondary ms-1">partner</span>@endif
                            </td>
                            <td class="text-center">{{ $ts->details_count }}</td>
                            <td class="text-center">{{ $ts->trackings_count }}</td>
                            <td>
                                @if ($ts->is_active)
                                    <span class="status status-green">Active</span>
                                @else
                                    <span class="status status-secondary">Inactive</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty py-4"><p class="empty-title">Belum ada track set</p></div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
