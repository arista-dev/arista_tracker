@extends('layouts.app')

@section('title', 'Master Company')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Configuration</div>
            <h2 class="page-title">Master Company</h2>
        </div>
        <div class="col-auto ms-auto">
            <a href="{{ route('configuration.company.create') }}" class="btn btn-primary">
                <i class="ti ti-building-plus me-1"></i>Add New</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Companies <span class="text-secondary small ms-1">({{ $companies->count() }})</span></h3>
            <div class="card-actions">
                <div class="input-icon">
                    <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                    <input type="search" class="form-control form-control-sm" placeholder="Cari Kode / Nama" data-table-search="#table-companies">
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-hover table-tracking" id="table-companies">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Tipe</th>
                        <th>Parent</th>
                        <th>Terhubung dengan</th>
                        <th class="text-end">Branch</th>
                        <th class="text-end">User</th>
                        <th class="w-1"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($companies as $c)
                        @php $links = $c->isInternal() ? $c->partnerLinks : $c->internalLinks; @endphp
                        <tr data-row>
                            <td class="fw-medium">{{ $c->code }}</td>
                            <td>{{ $c->name }}</td>
                            <td><span class="badge bg-{{ $c->isInternal() ? 'blue' : 'purple' }}-lt">{{ ucfirst($c->company_type) }}</span></td>
                            <td class="text-secondary">{{ $c->parent?->code ?? '-' }}</td>
                            <td>
                                @forelse ($links as $l)
                                    @php $other = $l->counterpartOf($c); @endphp
                                    <span class="badge {{ $l->is_active ? 'bg-green-lt' : 'bg-secondary-lt text-decoration-line-through' }} me-1"
                                        title="{{ $other?->name }}{{ $l->is_active ? '' : ' (nonaktif)' }}">{{ $other?->code }}</span>
                                @empty
                                    <span class="text-secondary">-</span>
                                @endforelse
                            </td>
                            <td class="text-end">{{ $c->branches_count }}</td>
                            <td class="text-end">{{ $c->users_count }}</td>
                            <td>
                                <a href="{{ route('configuration.company.edit', $c->id) }}" class="btn btn-sm btn-primary" title="Edit"><i class="ti ti-edit"></i></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
