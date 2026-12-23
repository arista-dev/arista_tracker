@extends('layouts.app')

@php
    $isEdit = (bool) $role;
    $access = old('tracking_access', $role->tracking_access ?? \App\Models\Role::ACCESS_OWN);
    $groupTitles = ['dashboard' => 'Dashboard', 'tracking' => 'Tracking', 'report' => 'Report', 'config' => 'Configuration'];
@endphp

@section('title', $isEdit ? 'Edit Role' : 'Add Role')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Configuration · Role Management</div>
            <h2 class="page-title">{{ $isEdit ? 'Edit Role ' . $role->name : 'Add New Role' }}</h2>
        </div>
        <div class="col-auto ms-auto">
            <a href="{{ route('configuration.role') }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i>Back</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="row row-cards">
        <div class="col-lg-8">
            <form method="POST" class="card" id="role-form"
                action="{{ $isEdit ? route('configuration.role.update', $role->id) : route('configuration.role.store') }}">
                @csrf
                @if ($isEdit) @method('PUT') @endif
                <div class="card-body">
                    @if ($isMine)
                        <div class="alert alert-info">Ini role Anda saat ini: perubahan langsung berlaku untuk Anda.</div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label required">Nama Role</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name', $role->name ?? '') }}" maxlength="100" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label required">Tracking access</label>
                        <div class="form-selectgroup form-selectgroup-boxes d-flex flex-column flex-md-row gap-2">
                            @foreach ([
                                'own' => 'Hanya tracking yang dibuat oleh / di-assign ke user.',
                                'branch' => 'Semua tracking di branch user (internal) / perusahaan (external).',
                                'company' => 'Semua tracking di semua branch perusahaan.',
                            ] as $val => $hint)
                                <label class="form-selectgroup-item flex-fill">
                                    <input type="radio" name="tracking_access" value="{{ $val }}" class="form-selectgroup-input" @checked($access === $val)>
                                    <span class="form-selectgroup-label d-block p-3 text-start">
                                        <span class="fw-medium d-block">{{ \App\Models\Role::ACCESS_LABELS[$val] }}</span>
                                        <span class="small text-secondary">{{ $hint }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('tracking_access')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    <label class="form-label">Permissions</label>
                    <div class="row g-3">
                        @foreach ($groups as $group => $items)
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100" data-perm-group>
                                    <label class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" data-check-all>
                                        <span class="form-check-label fw-medium">{{ $groupTitles[$group] ?? ucfirst($group) }}</span>
                                    </label>
                                    @foreach ($items as $key => $label)
                                        <label class="form-check ms-3">
                                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $key }}"
                                                @checked(in_array($key, $checked, true))>
                                            <span class="form-check-label">{{ $label }} <code class="small text-secondary ms-1">{{ $key }}</code></span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <small class="form-hint mt-2">Label permission diambil dari Standar Values (purpose <code>role_label</code>).</small>
                </div>
                <div class="card-footer d-flex">
                    @if ($isEdit && ! $isMine && $members->isEmpty() && $steps->isEmpty())
                        <button type="submit" form="role-delete" class="btn btn-ghost-danger"><i class="ti ti-trash me-1"></i>Hapus role</button>
                    @endif
                    <div class="ms-auto">
                        <a href="{{ route('configuration.role') }}" class="btn btn-link">Batal</a>
                        <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i>Simpan</button>
                    </div>
                </div>
            </form>
            @if ($isEdit)
                <form method="POST" id="role-delete" action="{{ route('configuration.role.destroy', $role->id) }}"
                    onsubmit="return confirm('Hapus role {{ $role->name }}?')">
                    @csrf @method('DELETE')
                </form>
            @endif
        </div>

        @if ($isEdit)
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Dipakai oleh user <span class="text-secondary small ms-1">({{ $members->count() }})</span></h3></div>
                    <div class="list-group list-group-flush">
                        @forelse ($members as $m)
                            <div class="list-group-item small"><span class="fw-medium">{{ $m->user?->username }}</span> · {{ $m->company?->code }}</div>
                        @empty
                            <div class="list-group-item small text-secondary">Belum ada.</div>
                        @endforelse
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-header"><h3 class="card-title">Step yang mengizinkan role ini <span class="text-secondary small ms-1">({{ $steps->count() }})</span></h3></div>
                    <div class="list-group list-group-flush">
                        @forelse ($steps as $s)
                            <div class="list-group-item small">
                                <span class="badge bg-blue-lt me-1">{{ $s->trackset?->company?->code }}</span>{{ $s->trackset?->name }} · {{ $s->sequence }}. {{ $s->action }}
                            </div>
                        @empty
                            <div class="list-group-item small text-secondary">Belum ada.</div>
                        @endforelse
                    </div>
                    @if ($members->isNotEmpty() || $steps->isNotEmpty())
                        <div class="card-footer small text-secondary">Role yang masih dipakai tidak bisa dihapus.</div>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endsection

@section('scripts')
    <script>
        // "check all" per group, kept in sync with its items
        document.querySelectorAll('[data-perm-group]').forEach(group => {
            const all = group.querySelector('[data-check-all]');
            const items = [...group.querySelectorAll('input[name="permissions[]"]')];
            const sync = () => {
                const n = items.filter(i => i.checked).length;
                all.checked = n === items.length;
                all.indeterminate = n > 0 && n < items.length;
            };
            all.addEventListener('change', () => { items.forEach(i => i.checked = all.checked); sync(); });
            items.forEach(i => i.addEventListener('change', sync));
            sync();
        });
    </script>
@endsection
