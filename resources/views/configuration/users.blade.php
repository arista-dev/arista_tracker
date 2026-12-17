@extends('layouts.app')

@section('title', 'User Management')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Configuration</div>
            <h2 class="page-title">User Management</h2>
        </div>
        <div class="col-auto ms-auto">
            <button type="button" class="btn btn-primary" disabled title="Belum tersedia">
                <i class="ti ti-user-plus me-1"></i>Add New</button>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Registered Users <span class="text-secondary small ms-1">({{ $users->count() }})</span></h3>
            <div class="card-actions">
                <div class="input-icon">
                    <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                    <input type="search" class="form-control form-control-sm" placeholder="Cari Username / Nama" data-table-search="#table-users">
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-hover table-tracking" id="table-users">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Type</th>
                        <th>Role di perusahaan ini</th>
                        <th>Perusahaan lain</th>
                        <th>Status</th>
                        <th>Last Login</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        @php
                            $here = $u->details->firstWhere('company_id', $companyId);
                            $others = $u->details->where('company_id', '!=', $companyId);
                        @endphp
                        <tr data-row>
                            <td class="fw-medium">{{ $u->username }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-xs">{{ mb_substr($u->name, 0, 1) }}</span>{{ $u->name }}
                                </div>
                            </td>
                            <td class="text-secondary">{{ $u->email ?? '-' }}</td>
                            <td><span class="badge bg-{{ $u->isExternal() ? 'purple' : 'blue' }}-lt">{{ ucfirst($u->user_type) }}</span></td>
                            <td>{{ $here?->role?->name ?? '-' }}</td>
                            <td>
                                @forelse ($others as $d)
                                    <span class="badge bg-secondary-lt me-1" title="{{ $d->role?->name }}">{{ $d->company?->code }}</span>
                                @empty
                                    <span class="text-secondary">-</span>
                                @endforelse
                            </td>
                            <td>
                                @if ($u->is_active)
                                    <span class="status status-green">Active</span>
                                @else
                                    <span class="status status-secondary">Inactive</span>
                                @endif
                            </td>
                            <td class="text-secondary">{{ \App\Support\TrackingPresenter::time($u->last_login_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
