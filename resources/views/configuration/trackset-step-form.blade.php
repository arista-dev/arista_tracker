@extends('layouts.app')

@php
    $isEdit = (bool) $step;
    $type = old('step_type', $step->step_type ?? \App\Models\TracksetDetail::TYPE_TASK);
    $checkedRoles = array_map('intval', old('allowed_roles', $step->allowed_roles ?? []));
@endphp

@section('title', $isEdit ? 'Edit Step' : 'Tambah Step')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Track Set · {{ $trackSet->name }}</div>
            <h2 class="page-title">{{ $isEdit ? 'Edit Step ' . $step->sequence . '. ' . $step->action : 'Tambah Step' }}</h2>
        </div>
        <div class="col-auto ms-auto">
            <a href="{{ route('configuration.trackset.show', $trackSet->id) }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i>Back</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <form method="POST" class="card" id="step-form"
                action="{{ $isEdit ? route('configuration.trackset.step.update', [$trackSet->id, $step->id]) : route('configuration.trackset.step.store', $trackSet->id) }}">
                @csrf
                @if ($isEdit) @method('PUT') @endif
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required">Nama Step</label>
                        <input type="text" name="action" class="form-control @error('action') is-invalid @enderror"
                            value="{{ old('action', $step->action ?? '') }}" maxlength="255" required>
                        @error('action')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label required">Tipe</label>
                        <div class="form-selectgroup">
                            @foreach ([
                                'task' => 'Dikerjakan user dengan role yang diizinkan.',
                                'approval' => 'Approve / Reject; reject kembali ke step sebelumnya.',
                                'system' => 'Diisi oleh integrasi (mis. ADMS), tanpa tombol.',
                                'final' => 'Selesai otomatis setelah step sebelumnya.',
                            ] as $val => $hint)
                                <label class="form-selectgroup-item" title="{{ $hint }}">
                                    <input type="radio" name="step_type" value="{{ $val }}" class="form-selectgroup-input" data-step-type @checked($type === $val)>
                                    <span class="form-selectgroup-label">{{ \App\Models\TracksetDetail::TYPE_LABELS[$val] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <small class="form-hint" data-type-hint></small>
                        @error('step_type')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3" data-for="approval">
                        <label class="form-label required">Reject kembali ke</label>
                        <select name="reject_to_detail_id" class="form-select @error('reject_to_detail_id') is-invalid @enderror">
                            <option value="">- pilih step -</option>
                            @foreach ($rejectOptions as $o)
                                <option value="{{ $o->id }}" @selected(old('reject_to_detail_id', $step->reject_to_detail_id ?? null) == $o->id)>{{ $o->sequence }}. {{ $o->action }}</option>
                            @endforeach
                        </select>
                        @error('reject_to_detail_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-hint">Setelah reject, step ini dikerjakan ulang ("Submit Revisi").</small>
                    </div>

                    <div class="mb-3" data-for="task approval">
                        <label class="form-label">Role yang diizinkan</label>
                        <div class="row">
                            @foreach ($roles as $r)
                                <div class="col-md-4 col-6">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="allowed_roles[]" value="{{ $r->id }}" @checked(in_array($r->id, $checkedRoles, true))>
                                        <span class="form-check-label">{{ $r->name }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('allowed_roles.*')<div class="text-danger small">{{ $message }}</div>@enderror
                        <small class="form-hint">Tidak ada yang dicentang = semua role boleh. Role juga menentukan siapa yang mendapat notifikasi.</small>
                    </div>

                    <label class="form-check" data-for="task approval system">
                        <input type="hidden" name="requires_attachment" value="0">
                        <input class="form-check-input" type="checkbox" name="requires_attachment" value="1"
                            @checked(old('requires_attachment', ($step->requires_attachment ?? false) ? '1' : '0') === '1')>
                        <span class="form-check-label">Wajib lampiran (dokumen / foto)</span>
                    </label>
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('configuration.trackset.show', $trackSet->id) }}" class="btn btn-link">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            const form = document.getElementById('step-form');
            const hints = {
                task: 'Dikerjakan user dengan role yang diizinkan.',
                approval: 'Approve / Reject; reject kembali ke step yang dipilih.',
                system: 'Diisi oleh integrasi (mis. ADMS), tanpa tombol di aplikasi.',
                final: 'Selesai otomatis setelah step sebelumnya; harus step terakhir.',
            };
            function apply() {
                const type = (form.querySelector('[data-step-type]:checked') || {}).value || 'task';
                form.querySelector('[data-type-hint]').textContent = hints[type];
                form.querySelectorAll('[data-for]').forEach(el => {
                    const show = el.dataset.for.split(' ').includes(type);
                    el.classList.toggle('d-none', !show);
                    el.querySelectorAll('input, select').forEach(i => i.disabled = !show);
                });
            }
            form.querySelectorAll('[data-step-type]').forEach(r => r.addEventListener('change', apply));
            apply();
        })();
    </script>
@endsection
