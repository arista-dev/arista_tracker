@extends('layouts.app')

@section('title', 'Role Management')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Configuration</div>
            <h2 class="page-title">Role Management</h2>
        </div>
        <div class="col-auto ms-auto">
            <button type="button" class="btn btn-primary" disabled title="Belum tersedia">
                <i class="ti ti-plus me-1"></i>Add New</button>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Role List</h3>
            <div class="card-actions">
                <div class="input-icon">
                    <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                    <input type="search" class="form-control form-control-sm" placeholder="Cari Role Name" data-table-search="#table-roles">
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter" id="table-roles">
                <thead>
                    <tr>
                        <th>Role Name</th>
                        <th>Tracking access</th>
                        <th>Permissions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($roles as $r)
                        <tr data-row>
                            <td class="fw-medium text-nowrap">{{ $r->name }}</td>
                            <td class="text-nowrap">
                                <span class="badge bg-{{ ['company' => 'green', 'branch' => 'blue'][$r->tracking_access] ?? 'secondary' }}-lt">
                                    {{ \App\Models\Role::ACCESS_LABELS[$r->tracking_access] ?? $r->tracking_access }}</span>
                            </td>
                            <td>
                                @forelse ($r->permissions->sortBy('permission') as $p)
                                    <span class="badge bg-{{ str_starts_with($p->permission, 'config.') ? 'orange' : (str_starts_with($p->permission, 'tracking.') ? 'blue' : 'secondary') }}-lt me-1 mb-1"
                                        title="{{ $p->permission }}">{{ $permissions[$p->permission] ?? $p->permission }}</span>
                                @empty
                                    <span class="text-secondary">No permissions</span>
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
