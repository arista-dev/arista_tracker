@extends('layouts.app')

@php
    $isEdit = (bool) $editUser;
    $type = old('user_type', $editUser->user_type ?? \App\Models\User::TYPE_INTERNAL);
    $active = (bool) old('is_active', $isEdit ? $editUser->is_active : true);
@endphp

@section('title', $isEdit ? 'Edit User' : 'Add User')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Configuration · Master User</div>
            <h2 class="page-title">{{ $isEdit ? 'Edit User ' . $editUser->username : 'Add New User' }}</h2>
        </div>
        <div class="col-auto ms-auto">
            <a href="{{ route('configuration.user') }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i>Back</a>
        </div>
    </div>
@endsection

@section('content')
    <form method="POST" id="user-form"
        action="{{ $isEdit ? route('configuration.user.update', $editUser->id) : route('configuration.user.store') }}"
        autocomplete="off">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <div class="d-flex gap-2"><i class="ti ti-alert-circle mt-1"></i>
                    <div>
                        <div class="fw-medium">Data belum valid:</div>
                        <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                </div>
            </div>
        @endif

        <div class="row row-cards">
            {{-- Login data --}}
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Data Login</h3></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label required">Username</label>
                            <input type="text" name="username" class="form-control @error('username') is-invalid @enderror"
                                value="{{ old('username', $editUser->username ?? '') }}" maxlength="50" required>
                            @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Nama</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $editUser->name ?? '') }}" maxlength="255" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email', $editUser->email ?? '') }}" maxlength="255">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label {{ $isEdit ? '' : 'required' }}">Password</label>
                                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                                    minlength="8" autocomplete="new-password" {{ $isEdit ? '' : 'required' }}>
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @if ($isEdit)<small class="form-hint">Kosongkan jika tidak diganti.</small>@endif
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label {{ $isEdit ? '' : 'required' }}">Ulangi Password</label>
                                <input type="password" name="password_confirmation" class="form-control"
                                    minlength="8" autocomplete="new-password" {{ $isEdit ? '' : 'required' }}>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Tipe User</label>
                            <div class="form-selectgroup">
                                @foreach (['internal' => 'Internal (Arista)', 'external' => 'External (partner)'] as $val => $label)
                                    <label class="form-selectgroup-item">
                                        <input type="radio" name="user_type" value="{{ $val }}" class="form-selectgroup-input"
                                            data-user-type {{ $type === $val ? 'checked' : '' }}>
                                        <span class="form-selectgroup-label">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <small class="form-hint">Internal: pilih Company + Branch. External: hanya Company partner.</small>
                        </div>
                        <label class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $active ? 'checked' : '' }}>
                            <span class="form-check-label">Active</span>
                        </label>
                        @error('is_active')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- Memberships --}}
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Company &amp; Role</h3>
                        <div class="card-actions">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row>
                                <i class="ti ti-plus me-1"></i>Tambah Company</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter" id="membership-table">
                            <thead>
                                <tr>
                                    <th>Company</th>
                                    <th data-branch-col>Branch</th>
                                    <th>Role</th>
                                    <th class="w-1"></th>
                                </tr>
                            </thead>
                            <tbody data-rows></tbody>
                        </table>
                    </div>
                    @error('memberships')<div class="card-body pt-0 text-danger small">{{ $message }}</div>@enderror
                    <div class="card-footer text-secondary small">
                        Hanya perusahaan yang Anda kelola yang tampil. Satu user satu role per perusahaan.
                    </div>
                </div>

                @if ($otherMemberships->isNotEmpty())
                    <div class="card mt-3">
                        <div class="card-header"><h3 class="card-title">Perusahaan lain (tidak bisa diubah dari sini)</h3></div>
                        <div class="card-body">
                            @foreach ($otherMemberships as $d)
                                <span class="badge bg-secondary-lt me-1">{{ $d->company?->code }} · {{ $d->role?->name }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="mt-3 d-flex justify-content-end gap-2">
            <a href="{{ route('configuration.user') }}" class="btn btn-link">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i>Simpan</button>
        </div>
    </form>

    <template id="membership-row">
        <tr data-row>
            <td>
                <select class="form-select form-select-sm" data-f="company_id" required></select>
                <div class="invalid-feedback" data-err="company_id"></div>
            </td>
            <td data-branch-col>
                <select class="form-select form-select-sm" data-f="branch_id"></select>
                <div class="invalid-feedback" data-err="branch_id"></div>
            </td>
            <td>
                <select class="form-select form-select-sm" data-f="role_id" required>
                    <option value="">- pilih role -</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback" data-err="role_id"></div>
            </td>
            <td><button type="button" class="btn btn-sm btn-ghost-danger" data-remove-row title="Hapus"><i class="ti ti-trash"></i></button></td>
        </tr>
    </template>
@endsection

@section('scripts')
    <script>
        (function () {
            const companies = @json($companyOptions);
            const initialRows = @json(array_values($rows));
            const rowErrors = @json(collect($errors->getMessages())->filter(fn ($v, $k) => str_starts_with($k, 'memberships.'))->map(fn ($v) => $v[0]));

            const form = document.getElementById('user-form');
            const body = form.querySelector('[data-rows]');
            const tpl = document.getElementById('membership-row');

            const userType = () => (form.querySelector('[data-user-type]:checked') || {}).value || 'internal';

            function fillCompanies(select, value) {
                const type = userType();
                select.innerHTML = '<option value="">- pilih company -</option>';
                companies.filter(c => c.type === type).forEach(c => {
                    const o = new Option(c.code + ' · ' + c.name, c.id);
                    select.add(o);
                });
                select.value = value != null && [...select.options].some(o => o.value == value) ? String(value) : '';
            }

            function fillBranches(row, value) {
                const select = row.querySelector('[data-f="branch_id"]');
                const company = companies.find(c => c.id == row.querySelector('[data-f="company_id"]').value);
                select.innerHTML = '<option value="">- pilih branch -</option>';
                (company ? company.branches : []).forEach(b => select.add(new Option(b.name, b.id)));
                select.disabled = !company;
                if (value != null && [...select.options].some(o => o.value == value)) {
                    select.value = String(value);
                } else if (company && company.branches.length === 1) {
                    select.value = String(company.branches[0].id);
                }
            }

            function renumber() {
                [...body.querySelectorAll('[data-row]')].forEach((row, i) => {
                    row.querySelectorAll('[data-f]').forEach(el => el.name = `memberships[${i}][${el.dataset.f}]`);
                });
            }

            function applyType() {
                const internal = userType() === 'internal';
                form.querySelectorAll('[data-branch-col]').forEach(el => el.classList.toggle('d-none', !internal));
                body.querySelectorAll('[data-row]').forEach(row => {
                    const c = row.querySelector('[data-f="company_id"]');
                    const b = row.querySelector('[data-f="branch_id"]');
                    const keep = b.value;
                    fillCompanies(c, c.value);
                    fillBranches(row, keep);
                    b.required = internal;
                    if (!internal) b.disabled = true;   // disabled = not submitted: external users have no branch
                });
            }

            function addRow(data, index) {
                const row = tpl.content.firstElementChild.cloneNode(true);
                body.appendChild(row);
                const c = row.querySelector('[data-f="company_id"]');
                fillCompanies(c, data.company_id);
                fillBranches(row, data.branch_id);
                row.querySelector('[data-f="role_id"]').value = data.role_id ?? '';
                c.addEventListener('change', () => fillBranches(row, null));
                row.querySelector('[data-remove-row]').addEventListener('click', () => {
                    row.remove();
                    renumber();
                });
                if (index != null) {
                    ['company_id', 'branch_id', 'role_id'].forEach(f => {
                        const msg = rowErrors[`memberships.${index}.${f}`];
                        if (msg) {
                            row.querySelector(`[data-f="${f}"]`).classList.add('is-invalid');
                            row.querySelector(`[data-err="${f}"]`).textContent = msg;
                        }
                    });
                }
            }

            initialRows.forEach((r, i) => addRow(r, i));
            if (!initialRows.length) addRow({});
            renumber();
            applyType();

            form.querySelector('[data-add-row]').addEventListener('click', () => {
                addRow({});
                renumber();
                applyType();
            });
            form.querySelectorAll('[data-user-type]').forEach(r => r.addEventListener('change', applyType));
        })();
    </script>
@endsection
