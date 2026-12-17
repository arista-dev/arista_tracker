@extends('layouts.app')

@php
    $P = \App\Support\TrackingPresenter::class;
    $isPending = $tracking->isPending();
@endphp

@section('title', 'Tracking ' . $tracking->trc_number)

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col-auto">
            <a href="{{ route('tracking.index') }}" class="btn btn-icon" aria-label="Back"><i class="ti ti-arrow-left"></i></a>
        </div>
        <div class="col">
            <div class="page-pretitle">Tracking Detail &middot; {{ $tracking->trackset->name }}</div>
            <h2 class="page-title d-flex flex-wrap align-items-center gap-2">
                {{ $tracking->trc_number }}
                <span class="badge bg-{{ $P::statusColor($tracking) }}-lt">{{ $tracking->currentDetail->action }}</span>
                @if ($rejection)
                    <span class="badge bg-orange text-orange-fg"><i class="ti ti-arrow-back-up me-1"></i>Revisi</span>
                @endif
                @if ($isPending)
                    <span class="badge bg-red text-red-fg"><i
                            class="ti ti-player-pause me-1"></i>{{ $tracking->latestPendingEvent->notes ?: 'Pending' }}</span>
                @endif
            </h2>
        </div>
        @if (!$tracking->finished_at)
            @if ($canUpdate || $canDelete)
                <div class="col-auto ms-auto d-print-none">
                    <div class="btn-list">
                        @if ($canUpdate)
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                                data-bs-target="#modal-edit-tracking">
                                <i class="ti ti-pencil me-1"></i>Edit
                            </button>
                        @endif
                        @if ($canDelete)
                            <form method="post" action="{{ route('tracking.destroy', $tracking->uuid) }}"
                                onsubmit="return confirm('Hapus tracking {{ $tracking->trc_number }}?')">
                                @csrf
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn btn-outline-danger"><i class="ti ti-trash me-1"></i>Delete
                                    Tracking</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </div>
@endsection

@section('content')
    {{-- Progress --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="steps steps-counter steps-{{ $tracking->finished_at ? 'green' : 'blue' }} my-2">
                @foreach ($steps as $s)
                    <span
                        class="step-item {{ $s->id === $tracking->current_detail_id ? 'active' : '' }}">{{ $s->action }}</span>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row row-cards">
        {{-- Left: info --}}
        <div class="col-lg-4 order-2 order-lg-1">
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title"><i class="ti ti-info-circle me-2 text-secondary"></i>General Info</h3>
                </div>
                <div class="card-body">
                    <div class="datagrid datagrid-2">
                        <div class="datagrid-item">
                            <div class="datagrid-title">No. TRC</div>
                            <div class="datagrid-content">{{ $tracking->trc_number }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">Est. Finish</div>
                            <div class="datagrid-content">{{ $tracking->est_finish_date?->format('Y-m-d') ?? '-' }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">VIN</div>
                            <div class="datagrid-content font-monospace-sm">{{ $tracking->vin ?? '-' }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">No. Plat</div>
                            <div class="datagrid-content">{{ $tracking->plate_number ?? '-' }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">No. Mesin</div>
                            <div class="datagrid-content font-monospace-sm">{{ $tracking->engine_number ?? '-' }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">Brand</div>
                            <div class="datagrid-content">{{ $tracking->brand ?? '-' }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">Tipe Unit</div>
                            <div class="datagrid-content">{{ $tracking->unit_type ?? '-' }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">Warna Unit</div>
                            <div class="datagrid-content">{{ $tracking->unit_color ?? '-' }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">No. Reff</div>
                            <div class="datagrid-content">{{ $tracking->reference_no ?? '-' }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">Branch</div>
                            <div class="datagrid-content">
                                @if ($tracking->branch)
                                    <span class="text-secondary">{{ $tracking->branch->company?->code }}</span> &middot;
                                    {{ $tracking->branch->branch_name }}
                                @else
                                    -
                                @endif
                            </div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">Assign To</div>
                            <div class="datagrid-content">{{ $tracking->assignee?->username ?? '-' }}</div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">Dibuat</div>
                            <div class="datagrid-content">{{ $P::time($tracking->created_at) }}<div
                                    class="small text-secondary">{{ $tracking->creator?->username }}</div>
                            </div>
                        </div>
                        <div class="datagrid-item">
                            <div class="datagrid-title">Selesai</div>
                            <div class="datagrid-content">{{ $P::time($tracking->finished_at) }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title"><i class="ti ti-user me-2 text-secondary"></i>Customer Info</h3>
                </div>
                <div class="list-group list-group-flush">
                    <div class="list-group-item d-flex gap-2"><i
                            class="ti ti-id text-secondary mt-1"></i>{{ $tracking->customer_name ?? '-' }}</div>
                    <div class="list-group-item d-flex gap-2"><i
                            class="ti ti-map-pin text-secondary mt-1"></i>{{ $tracking->customer_address ?? '-' }}</div>
                    <div class="list-group-item d-flex gap-2"><i
                            class="ti ti-phone text-secondary mt-1"></i>{{ $P::maskPhone($tracking->customer_phone) }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: actions + timeline --}}
        <div class="col-lg-8 order-1 order-lg-2">
            @if ($canUpdate && !$tracking->finished_at)
                <div class="card mb-3">
                    <div class="card-header">
                        <h3 class="card-title">Update Status</h3>
                        @if ($nextStep)
                            <div class="card-actions text-secondary small">
                                {{ $tracking->currentDetail->action }} <i class="ti ti-arrow-right mx-1"></i>
                                <span class="fw-medium text-body">{{ $nextStep->action }}</span>
                            </div>
                        @endif
                    </div>
                    <form method="post" action="{{ route('tracking.status', $tracking->uuid) }}"
                        enctype="multipart/form-data" class="card-body">
                        @csrf
                        @if ($isPending)
                            <div class="alert alert-warning mb-3">Tracking sedang pending. Unlock dulu untuk melanjutkan
                                status.</div>
                        @endif
                        @if ($rejection)
                            <div class="alert alert-danger mb-3">
                                <div class="fw-medium mb-1"><i class="ti ti-arrow-back-up me-1"></i>Ditolak di
                                    {{ $rejection->step->action }} oleh {{ $rejection->creator?->username ?? '-' }}
                                    &middot; {{ $P::time($rejection->created_at) }}</div>
                                <div>{{ $rejection->notes }}</div>
                                @if ($nextStep)
                                    <div class="small mt-1">Perbaiki lalu submit ulang
                                        <strong>{{ $nextStep->action }}</strong>.
                                    </div>
                                @endif
                            </div>
                        @endif
                        @if ($nextStep?->isApproval())
                            <div class="mb-3">
                                <div class="form-label">Dokumen yang direview</div>
                                @if ($underReview)
                                    <div class="small text-secondary mb-2">{{ $underReview->step->action }} &middot;
                                        {{ $underReview->creator?->username ?? '-' }} &middot;
                                        {{ $P::time($underReview->created_at) }}</div>
                                    @if ($underReview->notes)
                                        <p class="mb-2">{{ $underReview->notes }}</p>
                                    @endif
                                    @forelse ($underReview->attachments as $file)
                                        <a href="{{ route('tracking.attachment', [$tracking->uuid, $file->id]) }}"
                                            class="d-inline-flex align-items-center gap-2 text-reset me-3">
                                            <span class="attachment-thumb"><i
                                                    class="ti ti-{{ str_contains((string) $file->mime, 'pdf') ? 'file-type-pdf' : 'photo' }}"></i></span>
                                            <span class="small">{{ $file->original_name }}<br><span
                                                    class="text-secondary">Download</span></span>
                                        </a>
                                    @empty
                                        <span class="text-secondary small">Tidak ada lampiran.</span>
                                    @endforelse
                                @else
                                    <span class="text-secondary small">Belum ada dokumen.</span>
                                @endif
                            </div>
                        @endif
                        @unless ($nextStep?->isApproval() || $nextStep?->isSystem())
                            <div class="mb-3">
                                <label @class(['form-label', 'required' => $nextStep?->requires_attachment])>Upload Attachment</label>
                                <input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf"
                                    @required($nextStep?->requires_attachment && $canMoveNext && !$isPending)>
                                <div class="form-hint">JPG, PNG atau PDF, maks. 2 MB.</div>
                            </div>
                        @endunless
                        <div class="mb-3">
                            <label class="form-label">Reason Notes</label>
                            <textarea name="notes" class="form-control" rows="3" maxlength="2000" placeholder="Catatan…">{{ old('notes') }}</textarea>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @if ($nextStep && !$isPending && $nextStep->isSystem())
                                <button type="button" class="btn btn-primary" disabled>
                                    <i class="ti ti-plug-connected me-1"></i>Menunggu data dari sistem</button>
                            @elseif ($nextStep && !$isPending && $nextStep->isApproval())
                                @if ($canMoveNext)
                                    <button type="submit" name="action" value="approve" class="btn btn-success">
                                        <i class="ti ti-circle-check me-1"></i>Approve &middot;
                                        {{ $nextStep->action }}</button>
                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal"
                                        data-bs-target="#modal-reject">
                                        <i class="ti ti-circle-x me-1"></i>Reject</button>
                                @else
                                    <button type="button" class="btn btn-primary" disabled
                                        title="Role Anda tidak diizinkan untuk step ini">
                                        <i class="ti ti-lock me-1"></i>Menunggu {{ $nextStep->action }}</button>
                                @endif
                            @elseif ($nextStep && !$isPending)
                                @if ($canMoveNext)
                                    <button type="submit" name="action" value="advance" class="btn btn-primary">
                                        <i
                                            class="ti ti-{{ $rejection ? 'send' : 'arrow-right' }} me-1"></i>{{ $rejection ? 'Submit Revisi · ' : '' }}{{ $nextStep->action }}</button>
                                    {{-- <button type="submit" name="action" value="skip"
                                        class="btn btn-outline-secondary">
                                        <i class="ti ti-player-skip-forward me-1"></i>Tanpa Pengerjaan</button> --}}
                                @else
                                    <button type="button" class="btn btn-primary" disabled
                                        title="Role Anda tidak diizinkan untuk step ini">
                                        <i class="ti ti-lock me-1"></i>{{ $nextStep->action }}</button>
                                @endif
                            @endif
                            {{-- @if ($reverseSteps->isNotEmpty())
                                <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modal-reverse">
                                    <i class="ti ti-arrow-back-up me-1"></i>Reverse Status</button>
                            @endif
                            @if ($isPending)
                                <button type="submit" name="action" value="unpending" class="btn btn-outline-success ms-sm-auto">
                                    <i class="ti ti-lock-open me-1"></i>Unlock Pending</button>
                            @else
                                <button type="button" class="btn btn-outline-danger ms-sm-auto" data-bs-toggle="modal" data-bs-target="#modal-pending">
                                    <i class="ti ti-player-pause me-1"></i>Pending</button>
                            @endif --}}
                        </div>
                    </form>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="ti ti-timeline me-2 text-secondary"></i>Timeline</h3>
                </div>
                <div class="card-body">
                    @php
                        $actionLabels = [
                            'advance' => null,
                            'skip' => 'Tanpa pengerjaan',
                            'reverse' => 'Reverse',
                            'pending' => 'Pending',
                            'unpending' => 'Unlock pending',
                            'approve' => 'Approved',
                            'reject' => 'Rejected',
                        ];
                        $actionColors = [
                            'skip' => 'secondary',
                            'reverse' => 'orange',
                            'pending' => 'red',
                            'unpending' => 'green',
                            'approve' => 'green',
                            'reject' => 'red',
                        ];
                    @endphp
                    <ul class="timeline">
                        @foreach ($timeline as $item)
                            @php $color = $actionColors[$item->action] ?? $P::stepColor($item->step, $lastSequence); @endphp
                            <li class="timeline-event">
                                <div class="timeline-event-icon bg-{{ $color }}-lt">
                                    <i
                                        class="ti ti-{{ ['reverse' => 'arrow-back-up', 'pending' => 'player-pause', 'unpending' => 'lock-open', 'skip' => 'player-skip-forward', 'approve' => 'circle-check', 'reject' => 'circle-x'][$item->action] ?? 'flag' }}"></i>
                                </div>
                                <div class="card timeline-event-card">
                                    <div class="card-body">
                                        <div class="text-secondary float-end small">{{ $P::time($item->created_at) }}
                                        </div>
                                        <h4 class="mb-1">
                                            {{ $item->step->action }}
                                            @if ($actionLabels[$item->action])
                                                <span
                                                    class="badge bg-{{ $color }}-lt ms-1">{{ $actionLabels[$item->action] }}</span>
                                            @endif
                                        </h4>
                                        <div class="small text-secondary mb-2">by {{ $item->creator?->username ?? '-' }}
                                        </div>
                                        @if ($item->notes)
                                            <p class="mb-2">{{ $item->notes }}</p>
                                        @endif
                                        @foreach ($item->attachments as $file)
                                            <a href="{{ route('tracking.attachment', [$tracking->uuid, $file->id]) }}"
                                                class="d-inline-flex align-items-center gap-2 text-reset me-3">
                                                <span class="attachment-thumb"><i
                                                        class="ti ti-{{ str_contains((string) $file->mime, 'pdf') ? 'file-type-pdf' : 'photo' }}"></i></span>
                                                <span class="small">{{ $file->original_name }}<br><span
                                                        class="text-secondary">Download</span></span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('modals')
    @if ($canUpdate && !$tracking->finished_at)
        @include('tracking.partials.modals-detail')
    @endif
    @if ($canUpdate)
        @include('tracking.partials.modal-new', ['editTracking' => $tracking, 'unitIds' => $unitIds])
    @endif
@endsection
