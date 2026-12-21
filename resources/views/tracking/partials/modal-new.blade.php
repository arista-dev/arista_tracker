{{--
    Tracking form in a modal, for both create and edit.
    Create: @include('tracking.partials.modal-new')
    Edit:   @include('tracking.partials.modal-new', ['editTracking' => $tracking, 'unitIds' => $unitIds])
--}}
@php
    $edit = $editTracking ?? null;
    $formKey = $edit ? 'edit-tracking' : 'new-tracking';
    $ids = $unitIds ?? [];
    $val = fn(string $field, $fallback = null) => old($field, $edit ? $edit->{$field} : $fallback);

    // Edit: a field that already has a value is locked (shown disabled). A disabled input is not
    // submitted, so $keep() adds a hidden input with the saved value. Empty fields stay editable.
    $saved = fn(string $field) => match (true) {
        $field === 'est_finish_date' => $edit?->est_finish_date?->format('Y-m-d'),
        $field === 'company_id' => $edit?->branch?->company_id,   // company of the branch, not the tracking's
        $field === 'branch_id' => $edit?->ars_branch_id,           // form field branch_id = trackings.ars_branch_id
        in_array($field, ['brand_id', 'unit_type_id', 'color_id'], true) => $ids[$field] ?? null,
        default => $edit?->{$field},
    };
    $lock = fn(string $field) => $edit && filled($saved($field));
    $keep = fn(string $field) => $lock($field)
        ? '<input type="hidden" name="' . $field . '" value="' . e($saved($field)) . '">'
        : '';
@endphp
<div class="modal modal-blur fade" id="modal-{{ $formKey }}" tabindex="-1" role="dialog" aria-hidden="true"
    data-open-on-load="{{ isset($errors) && $errors->any() && old('_form') === $formKey ? '1' : '0' }}">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <form class="modal-content" method="post" autocomplete="off" enctype="multipart/form-data"
            action="{{ $edit ? route('tracking.update', $edit->uuid) : route('tracking.store') }}">
            @csrf
            @if ($edit)
                <input type="hidden" name="_method" value="PUT">
            @endif
            <input type="hidden" name="_form" value="{{ $formKey }}">
            <div class="modal-header">
                <h5 class="modal-title">{{ $edit ? 'Edit Tracking ' . $edit->trc_number : 'Add New Tracking' }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label required">Tipe Tracking</label>
                    @if ($edit)
                        {{-- Track set is fixed once the tracking exists; the hidden input keeps the request valid --}}
                        <input type="hidden" name="trackset_id" value="{{ $edit->trackset_id }}">
                        <div class="form-selectgroup">
                            <label class="form-selectgroup-item">
                                <input type="radio" class="form-selectgroup-input" checked disabled>
                                <span class="form-selectgroup-label">{{ $edit->trackset?->name ?? '-' }}</span>
                            </label>
                        </div>
                    @else
                        <div class="form-selectgroup">
                            @foreach ($trackSets as $i => $ts)
                                <label class="form-selectgroup-item">
                                    <input type="radio" name="trackset_id" value="{{ $ts->id }}"
                                        class="form-selectgroup-input" data-trackset-radio
                                        data-needs-attachment="{{ $ts->needsAttachmentOnCreate() ? '1' : '0' }}"
                                        data-first-step="{{ $ts->firstStep()?->action }}"
                                        {{ (int) old('trackset_id', $i === 0 ? $ts->id : 0) === $ts->id ? 'checked' : '' }}>
                                    <span class="form-selectgroup-label">{{ $ts->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="form-hint">Nomor TRC dibuat otomatis saat disimpan.</div>
                    @endif
                </div>

                @unless ($edit)
                    {{-- Shown (and required) only when the chosen track set's first step needs a document --}}
                    <div class="mb-3" data-first-attachment hidden>
                        <label class="form-label required">Dokumen &middot; <span data-first-step-name></span></label>
                        <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf"
                            @class(['form-control', 'is-invalid' => $errors->has('attachment') && old('_form') === $formKey])>
                        @if ($errors->has('attachment') && old('_form') === $formKey)
                            <div class="invalid-feedback">{{ $errors->first('attachment') }}</div>
                        @endif
                        <div class="form-hint">Step pertama track set ini wajib melampirkan dokumen. JPG, PNG atau PDF, maks. 2 MB.</div>
                    </div>
                @endunless

                {{-- Internal company + branch doing the work (part of the TRC number) --}}
                <div class="row" data-branch-picker>
                    <div class="col-md-6 mb-3">
                        <label class="form-label required">Company</label>
                        <select name="company_id" class="form-select" required data-branch-company
                            data-old="{{ old('company_id', $saved('company_id')) }}"
                            @if ($lock('company_id')) disabled data-locked="1" @endif>
                            <option value="">-- Pilih Company --</option>
                            @foreach ($branchCompanies ?? [] as $co)
                                <option value="{{ $co['id'] }}">{{ $co['code'] }} &middot; {{ $co['name'] }}</option>
                            @endforeach
                        </select>{!! $keep('company_id') !!}
                        @if (empty($branchCompanies))
                            <small class="form-hint text-warning">Belum ada perusahaan internal yang terhubung dengan perusahaan ini (Configuration &rsaquo; Master Company).</small>
                        @endif
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label required">Branch</label>
                        <select name="branch_id" class="form-select" required disabled data-branch-select
                            data-old="{{ old('branch_id', $saved('branch_id')) }}"
                            @if ($lock('branch_id')) data-locked="1" @endif>
                            <option value="">-- Pilih company dulu --</option>
                        </select>{!! $keep('branch_id') !!}
                    </div>
                    @unless ($edit)
                        <div class="col-12 mb-3 mt-n2">
                            <div class="form-hint">Company dan branch menentukan nomor TRC dan tidak bisa diubah setelah disimpan.</div>
                        </div>
                    @endunless
                    <script type="application/json" data-branch-tree>@json($branchCompanies ?? [])</script>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label required">VIN</label>
                        <div @class(['input-group' => !$lock('vin')])>
                            <input type="text" name="vin" value="{{ $val('vin') }}"
                                class="form-control text-uppercase" placeholder="10 karakter VIN" required
                                @disabled($lock('vin'))>{!! $keep('vin') !!}
                            @unless ($lock('vin'))
                                <a href="{{ route('scanqr.index') }}" class="btn" title="Scan QR"><i
                                        class="ti ti-qrcode"></i></a>
                            @endunless
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label required">No. Mesin</label>
                        <input type="text" name="engine_number" value="{{ $val('engine_number') }}"
                            class="form-control text-uppercase" placeholder="No. mesin" maxlength="50" required
                            @disabled($lock('engine_number'))>{!! $keep('engine_number') !!}
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label required">No. Polisi</label>
                        <input type="text" name="plate_number" value="{{ $val('plate_number') }}"
                            class="form-control text-uppercase" placeholder="B 1234 ABC" maxlength="20" required
                            @disabled($lock('plate_number'))>{!! $keep('plate_number') !!}
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Reff Number</label>
                        <input type="text" name="reference_no" value="{{ $val('reference_no') }}"
                            class="form-control" placeholder="Optional" maxlength="50"
                            @disabled($lock('reference_no'))>{!! $keep('reference_no') !!}
                    </div>
                </div>

                <div class="hr-text">Unit</div>
                <div class="row" data-unit-picker>
                    <div class="col-md-4 mb-3">
                        <label class="form-label required">Brand</label>
                        <select name="brand_id" class="form-select" required data-unit-brand
                            @if ($lock('brand_id')) disabled data-locked="1" @endif
                            data-old="{{ old('brand_id', $ids['brand_id'] ?? '') }}">
                            <option value="">-- Pilih Brand --</option>
                            @foreach ($masterUnits as $b)
                                <option value="{{ $b['id'] }}">{{ $b['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label required">Tipe Unit</label>
                        <select name="unit_type_id" class="form-select" required disabled data-unit-type
                            @if ($lock('unit_type_id')) data-locked="1" @endif
                            data-old="{{ old('unit_type_id', $ids['unit_type_id'] ?? '') }}">
                            <option value="">-- Pilih brand dulu --</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Warna Unit</label>
                        <select name="color_id" class="form-select" disabled data-unit-color
                            @if ($lock('color_id')) data-locked="1" @endif
                            data-old="{{ old('color_id', $ids['color_id'] ?? '') }}">
                            <option value="">-- Pilih tipe dulu --</option>
                        </select>
                    </div>
                    @if ($edit && empty($ids['unit_type_id']) && $edit->unit_type)
                        <div class="col-12 mb-2">
                            <div class="form-hint text-warning">Tersimpan: {{ $edit->brand }} /
                                {{ $edit->unit_type }} / {{ $edit->unit_color ?? '-' }}
                                &mdash; tidak ada di master data, pilih ulang.</div>
                        </div>
                    @endif
                    {!! $keep('brand_id') !!}{!! $keep('unit_type_id') !!}{!! $keep('color_id') !!}
                    <script type="application/json" data-unit-tree>@json($masterUnits)</script>
                </div>

                <div class="hr-text">Customer</div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Customer</label>
                        <input type="text" name="customer_name" value="{{ $val('customer_name') }}"
                            class="form-control" maxlength="255"
                            @disabled($lock('customer_name'))>{!! $keep('customer_name') !!}
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="tel" name="customer_phone" value="{{ $val('customer_phone') }}"
                            class="form-control" maxlength="30"
                            @disabled($lock('customer_phone'))>{!! $keep('customer_phone') !!}
                    </div>
                    <div class="col-md-8 mb-3">
                        <label class="form-label">Alamat</label>
                        <input type="text" name="customer_address" value="{{ $val('customer_address') }}"
                            class="form-control"
                            @disabled($lock('customer_address'))>{!! $keep('customer_address') !!}
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Estimasi Selesai</label>
                        <input type="date" name="est_finish_date" class="form-control"
                            value="{{ old('est_finish_date', $edit?->est_finish_date?->format('Y-m-d')) }}"
                            @disabled($lock('est_finish_date'))>{!! $keep('est_finish_date') !!}
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary ms-auto">
                    <i class="ti ti-device-floppy me-1"></i>{{ $edit ? 'Simpan' : 'Insert' }}
                </button>
            </div>
        </form>
    </div>
</div>
