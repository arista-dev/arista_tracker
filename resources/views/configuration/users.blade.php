@extends('layouts.app')

@section('title', 'Master User')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Configuration</div>
            <h2 class="page-title">Master User</h2>

        </div>
        <div class="col-auto ms-auto">
            <a href="{{ route('configuration.user.create') }}" class="btn btn-primary">
                <i class="ti ti-user-plus me-1"></i>Add New</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Registered Users <span class="text-secondary small ms-1">({{ $users->count() }})</span>
            </h3>
            <div class="card-actions">
                <div class="input-icon">
                    <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                    <input type="search" class="form-control form-control-sm" placeholder="Cari Username / Nama"
                        data-table-search="#table-users">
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
                        <th>Company · Branch · Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th class="w-1"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr data-row>
                            <td class="fw-medium">{{ $u->username }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-xs">{{ mb_substr($u->name, 0, 1) }}</span>{{ $u->name }}
                                </div>
                            </td>
                            <td class="text-secondary">{{ $u->email ?? '-' }}</td>
                            <td><span
                                    class="badge bg-{{ $u->isExternal() ? 'purple' : 'blue' }}-lt">{{ ucfirst($u->user_type) }}</span>
                            </td>
                            <td>
                                @foreach ($u->details as $d)
                                    @php $managed = in_array($d->company_id, $manageable); @endphp
                                    <div class="small {{ $managed ? '' : 'text-secondary' }}">
                                        <span class="fw-medium">{{ $d->company?->code }}</span>
                                        @if ($d->branch)
                                            · {{ $d->branch->short_name }}
                                        @endif
                                        · {{ $d->role?->name ?? '-' }}
                                    </div>
                                @endforeach
                            </td>
                            <td>
                                @if ($u->is_active)
                                    <span class="status status-green">Active</span>
                                @else
                                    <span class="status status-secondary">Inactive</span>
                                @endif
                            </td>
                            <td class="text-secondary">{{ \App\Support\TrackingPresenter::time($u->last_login_at) }}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('configuration.user.edit', $u->id) }}" class="btn btn-sm btn-primary"
                                    title="Edit"><i class="ti ti-edit"></i></a>
                                @if ($u->id !== $me)
                                    <form method="POST" action="{{ route('configuration.user.toggle', $u->id) }}"
                                        class="d-inline"
                                        onsubmit="return confirm('{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} user {{ $u->username }}?')">
                                        @csrf
                                        <button type="submit"
                                            class="btn btn-sm {{ $u->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                            title="{{ $u->is_active ? 'Deactivate' : 'Activate' }}">
                                            <i class="ti ti-{{ $u->is_active ? 'user-off' : 'user-check' }}"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
