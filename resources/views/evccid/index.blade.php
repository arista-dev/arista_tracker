@extends('layouts.app')

@section('title', 'Registered EVCCID')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">EVCCID</div>
            <h2 class="page-title">Registered EVCCID List</h2>
        </div>
        <div class="col-auto ms-auto">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-evccid">
                <i class="ti ti-plus me-1"></i>Add New</button>
        </div>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-body border-bottom py-3">
            <div class="input-icon" style="max-width: 360px;">
                <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                <input type="search" class="form-control" placeholder="Cari VIN / EVCCID" data-table-search="#table-evccid">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter table-hover table-tracking" id="table-evccid">
                <thead>
                    <tr>
                        <th class="w-1">Action</th>
                        <th>VIN</th>
                        <th>EVCCID</th>
                        <th>Description</th>
                        <th>Created By</th>
                        <th>Created On</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $r)
                        <tr data-row>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <a href="{{ route('evccid.show', $r['evccid']) }}" class="btn btn-sm btn-primary" title="Detail"><i class="ti ti-eye"></i></a>
                                    <button type="button" class="btn btn-sm btn-ghost-danger" title="Delete" data-demo-action="Delete {{ $r['evccid'] }} (demo)"><i class="ti ti-trash"></i></button>
                                </div>
                            </td>
                            <td class="font-monospace-sm">{{ $r['vin'] }}</td>
                            <td><a href="{{ route('evccid.show', $r['evccid']) }}" class="fw-medium">{{ $r['evccid'] }}</a></td>
                            <td>{{ $r['description'] }}</td>
                            <td>{{ $r['createdBy'] }}</td>
                            <td class="text-secondary">{{ $r['createdOn'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('modals')
    <div class="modal modal-blur fade" id="modal-evccid" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Register EVCCID</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label required">VIN</label>
                        <div class="input-group">
                            <input type="text" class="form-control text-uppercase" maxlength="17" placeholder="17 karakter VIN">
                            <button class="btn" type="button" data-demo-action="Get EVCCID (demo)"><i class="ti ti-search me-1"></i>Get EVCCID</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Brand</label>
                        <select class="form-select">
                            <option value="">-- Pilih Brand --</option>
                            @foreach ($brands as $brand)
                                <option>{{ $brand }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">EVCCID</label>
                        <input type="text" class="form-control" placeholder="Terisi otomatis" readonly>
                    </div>
                    <div>
                        <label class="form-label">Description</label>
                        <textarea class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary ms-auto" data-demo-action="EVCCID registered (demo)">Save</button>
                </div>
            </div>
        </div>
    </div>
@endsection
