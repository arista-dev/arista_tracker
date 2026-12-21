@extends('layouts.app')

@php
    $isEdit = (bool) $company;
    $type = $isEdit ? $company->company_type : old('company_type', \App\Models\Company::TYPE_INTERNAL);
@endphp

@section('title', $isEdit ? 'Edit Company' : 'Add Company')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Configuration · Master Company</div>
            <h2 class="page-title">{{ $isEdit ? 'Edit Company ' . $company->code : 'Add New Company' }}</h2>
        </div>
        <div class="col-auto ms-auto">
            <a href="{{ route('configuration.company') }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i>Back</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="row row-cards">
        <div class="col-lg-5">
            <form method="POST" id="company-form" class="card" autocomplete="off"
                action="{{ $isEdit ? route('configuration.company.update', $company->id) : route('configuration.company.store') }}">
                @csrf
                @if ($isEdit) @method('PUT') @endif
                <div class="card-header"><h3 class="card-title">Data Company</h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label {{ $codeLocked ? '' : 'required' }}">Kode</label>
                        @if ($codeLocked)
                            <input type="text" class="form-control" value="{{ $company->code }}" disabled>
                            <small class="form-hint">Tidak bisa diubah: sudah dipakai di nomor TRC.</small>
                        @else
                            <input type="text" name="code" class="form-control text-uppercase @error('code') is-invalid @enderror"
                                value="{{ old('code', $company->code ?? '') }}" maxlength="10" required>
                            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="form-hint">Huruf dan angka, maks. 10. Dipakai di nomor TRC.</small>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Nama</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name', $company->name ?? '') }}" maxlength="255" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label {{ $isEdit ? '' : 'required' }}">Tipe</label>
                        @if ($isEdit)
                            <div><span class="badge bg-{{ $company->isInternal() ? 'blue' : 'purple' }}-lt">{{ ucfirst($company->company_type) }}</span></div>
                            <small class="form-hint">Tipe tidak bisa diubah.</small>
                        @else
                            <div class="form-selectgroup">
                                @foreach (['internal' => 'Internal (Arista)', 'external' => 'External (partner)'] as $val => $label)
                                    <label class="form-selectgroup-item">
                                        <input type="radio" name="company_type" value="{{ $val }}" class="form-selectgroup-input"
                                            data-company-type {{ $type === $val ? 'checked' : '' }}>
                                        <span class="form-selectgroup-label">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('company_type')<div class="text-danger small">{{ $message }}</div>@enderror
                        @endif
                    </div>
                    <div class="mb-3" data-only="internal">
                        <label class="form-label">Parent (grup)</label>
                        <select name="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
                            <option value="">- tidak ada -</option>
                            @foreach ($parents as $p)
                                <option value="{{ $p->id }}" @selected(old('parent_id', $company->parent_id ?? null) == $p->id)>{{ $p->code }} · {{ $p->name }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-hint">Admin user di parent ikut mengelola user perusahaan ini.</small>
                    </div>

                    @unless ($isEdit)
                        {{-- First links: external partners of an internal company, or the reverse --}}
                        @foreach (['internal' => $externals, 'external' => $internals] as $forType => $options)
                            <div class="mb-3" data-only="{{ $forType }}">
                                <label class="form-label">{{ $forType === 'internal' ? 'Partner (external)' : 'Terhubung dengan (internal)' }}</label>
                                @forelse ($options as $o)
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="link_ids[]" value="{{ $o->id }}"
                                            @checked(in_array($o->id, old('link_ids', [])))>
                                        <span class="form-check-label">{{ $o->code }} · {{ $o->name }}</span>
                                    </label>
                                @empty
                                    <div class="text-secondary small">Belum ada.</div>
                                @endforelse
                                @if ($forType === 'external')
                                    <small class="form-hint">Track set partner hanya bisa dikerjakan oleh perusahaan internal yang terhubung.</small>
                                @endif
                            </div>
                        @endforeach
                        @error('link_ids.*')<div class="text-danger small">{{ $message }}</div>@enderror
                        <div class="text-secondary small">Branch <b>HO · Head Office</b> dibuat otomatis.</div>
                    @endunless
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('configuration.company') }}" class="btn btn-link">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i>Simpan</button>
                </div>
            </form>
        </div>

        @if ($isEdit)
            <div class="col-lg-7">
                {{-- Partner links --}}
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">{{ $company->isInternal() ? 'Partner (external)' : 'Terhubung dengan (internal)' }}</h3>
                    </div>
                    <div class="card-body border-bottom">
                        <form method="POST" action="{{ route('configuration.company.link.store', $company->id) }}" class="row g-2" id="link-form">
                            @csrf
                            <div class="col">
                                <select name="link_company_id" class="form-select @error('link_company_id') is-invalid @enderror" required>
                                    <option value="">- pilih perusahaan {{ $company->isInternal() ? 'external' : 'internal' }} -</option>
                                    @foreach ($linkOptions as $o)
                                        <option value="{{ $o->id }}">{{ $o->code }} · {{ $o->name }}</option>
                                    @endforeach
                                </select>
                                @error('link_company_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-outline-primary" @disabled($linkOptions->isEmpty())><i class="ti ti-link me-1"></i>Hubungkan</button>
                            </div>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter" id="table-links">
                            <thead>
                                <tr><th>Perusahaan</th><th>Status</th><th>Sejak</th><th class="w-1"></th></tr>
                            </thead>
                            <tbody>
                                @forelse ($links as $l)
                                    @php $other = $l->counterpartOf($company); @endphp
                                    <tr data-link="{{ $other?->code }}">
                                        <td><span class="fw-medium">{{ $other?->code }}</span> · {{ $other?->name }}</td>
                                        <td>
                                            @if ($l->is_active)
                                                <span class="status status-green">Active</span>
                                            @else
                                                <span class="status status-secondary">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="text-secondary">{{ \App\Support\TrackingPresenter::time($l->created_at) }}</td>
                                        <td class="text-nowrap">
                                            <form method="POST" action="{{ route('configuration.company.link.toggle', [$company->id, $l->id]) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm {{ $l->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                                    title="{{ $l->is_active ? 'Deactivate' : 'Activate' }}">
                                                    <i class="ti ti-{{ $l->is_active ? 'link-off' : 'link' }}"></i></button>
                                            </form>
                                            <form method="POST" action="{{ route('configuration.company.link.destroy', [$company->id, $l->id]) }}" class="d-inline"
                                                onsubmit="return confirm('Hapus link {{ $company->code }} – {{ $other?->code }}?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-ghost-danger" title="Remove"><i class="ti ti-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-secondary">Belum terhubung dengan perusahaan mana pun.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer text-secondary small">
                        Nonaktif: tidak bisa membuat tracking baru untuk pasangan ini; tracking yang sudah ada tetap berjalan.
                    </div>
                </div>

                {{-- Branches (read-only here) --}}
                <div class="card mt-3">
                    <div class="card-header"><h3 class="card-title">Branch <span class="text-secondary small ms-1">({{ $branches->count() }})</span></h3></div>
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter">
                            <tbody>
                                @foreach ($branches as $b)
                                    <tr>
                                        <td class="fw-medium w-1">{{ $b->short_name }}</td>
                                        <td>{{ $b->branch_name }} @if ($b->is_ho)<span class="badge bg-blue-lt ms-1">HO</span>@endif</td>
                                        <td class="text-secondary">{{ $b->address ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            const form = document.getElementById('company-form');
            const fixed = @json($isEdit ? $company->company_type : null);
            function apply() {
                const type = fixed || (form.querySelector('[data-company-type]:checked') || {}).value || 'internal';
                form.querySelectorAll('[data-only]').forEach(el => {
                    const show = el.dataset.only === type;
                    el.classList.toggle('d-none', !show);
                    // hidden sections send nothing (an external company has no parent, links of one side only)
                    el.querySelectorAll('input, select').forEach(i => i.disabled = !show);
                });
            }
            form.querySelectorAll('[data-company-type]').forEach(r => r.addEventListener('change', apply));
            apply();
        })();
    </script>
@endsection
