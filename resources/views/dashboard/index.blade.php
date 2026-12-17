@extends('layouts.app')

@section('title', 'Dashboard')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Overview</div>
            <h2 class="page-title">Dashboard</h2>
        </div>
        <div class="col-12 col-md-auto ms-auto d-print-none">
            <form method="get" action="{{ route('dashboard') }}" class="d-flex gap-2">
                <select name="trackset_id" class="form-select" aria-label="Trackset" onchange="this.form.submit()">
                    @foreach ($trackSets as $ts)
                        <option value="{{ $ts->id }}" {{ $trackset && $trackset->id === $ts->id ? 'selected' : '' }}>{{ $ts->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary"><i class="ti ti-filter me-1"></i>Apply</button>
            </form>
        </div>
    </div>
@endsection

@section('content')
    @if (! $trackset)
        <div class="empty">
            <div class="empty-icon"><i class="ti ti-route fs-1"></i></div>
            <p class="empty-title">Belum ada track set untuk perusahaan ini</p>
            <p class="empty-subtitle text-secondary">Buat track set dulu di Configuration &rarr; Track Set Management.</p>
        </div>
    @else
    {{-- Summary --}}
    <div class="row row-deck row-cards mb-3">
        <div class="col-sm-4">
            <div class="card card-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar bg-blue-lt"><i class="ti ti-progress fs-2"></i></span>
                    <div>
                        <div class="h2 mb-0">{{ number_format($summary['wip']) }}</div>
                        <div class="text-secondary">Work in progress
                            <i class="ti ti-info-circle" data-bs-toggle="tooltip"
                                title="Tracking setelah Open dan sebelum Finish"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card card-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar bg-green-lt"><i class="ti ti-circle-check fs-2"></i></span>
                    <div>
                        <div class="h2 mb-0">{{ number_format($summary['done']) }}</div>
                        <div class="text-secondary">Done</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card card-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar bg-secondary-lt"><i class="ti ti-stack-2 fs-2"></i></span>
                    <div>
                        <div class="h2 mb-0">{{ number_format($summary['total']) }}</div>
                        <div class="text-secondary">Total tracking</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Count per status --}}
    <h3 class="mb-2">Tracking per status</h3>
    <div class="row row-cards mb-4">
        @foreach ($cards as $card)
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('dashboard.list', ['status' => $card['id']]) }}"
                    class="card card-link status-card text-reset text-decoration-none h-100"
                    style="--status-color: var(--tblr-{{ $card['color'] }});">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-{{ $card['color'] }}-lt">{{ $card['ord'] }}</span>
                            <i class="ti ti-arrow-up-right text-secondary"></i>
                        </div>
                        <div class="status-total">{{ number_format($card['total']) }}</div>
                        <div class="text-secondary mt-1 text-truncate">{{ $card['label'] }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Not finished + milestone panel --}}
    <div class="tracking-split" id="tracking-split">
        <div class="card tracking-split-list">
            <div class="card-header">
                <h3 class="card-title">Tracking belum selesai</h3>
                <div class="card-actions d-flex align-items-center gap-2">
                    <div class="input-icon d-none d-md-block">
                        <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                        <input type="search" class="form-control form-control-sm" placeholder="Cari doc number / VIN / customer…"
                            data-table-search="#table-not-finished" data-table-count="#not-finished-count" style="width: 260px;">
                    </div>
                    <a href="{{ route('tracking.index') }}" class="btn btn-sm">View all tracking
                        <i class="ti ti-arrow-right ms-1"></i></a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-hover table-tracking" id="table-not-finished">
                    <thead>
                        <tr>
                            <th>Doc Number</th>
                            <th>Track Set</th>
                            <th>Customer</th>
                            <th>Unit</th>
                            <th>Created On</th>
                            <th>Status</th>
                            <th>Est. Finish</th>
                            <th>Assign To</th>
                            <th class="w-1 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($notFinished as $t)
                            <tr data-row data-milestone-target="{{ $t->uuid }}" class="cursor-pointer" tabindex="0">
                                <td>
                                    <div class="fw-medium">{{ $t->trc_number }}</div>
                                    <div class="small text-secondary">{{ $t->plate_number }}</div>
                                </td>
                                <td>{{ $t->trackset?->name }}</td>
                                <td>{{ $t->customer_name ?? '-' }}</td>
                                <td>{{ $t->unit_type ?? '-' }}<div class="small text-secondary">{{ $t->unit_color }}</div></td>
                                <td class="text-secondary">{{ \App\Support\TrackingPresenter::time($t->created_at) }}</td>
                                <td>
                                    <span class="badge bg-{{ \App\Support\TrackingPresenter::statusColor($t) }}-lt">{{ $t->currentDetail?->action }}</span>
                                    @if ($t->isPending())
                                        <span class="badge bg-red-lt ms-1">Pending</span>
                                    @endif
                                    @if ($t->isAwaitingRevision())
                                        <span class="badge bg-orange-lt ms-1" title="{{ $t->latestStatusEvent->notes }}">Revisi</span>
                                    @endif
                                </td>
                                <td>{{ $t->est_finish_date?->format('Y-m-d') ?? '-' }}</td>
                                <td>{{ $t->assignee?->username ?? '-' }}</td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-milestone-open="{{ $t->uuid }}">
                                        Lihat Detail <i class="ti ti-chevron-right ms-1"></i></button>
                                </td>
                            </tr>
                        @endforeach
                        <tr data-empty class="{{ $notFinished->isEmpty() ? '' : 'd-none' }}">
                            <td colspan="9">
                                <div class="empty py-4">
                                    <p class="empty-title">{{ $notFinished->isEmpty() ? 'Semua tracking sudah selesai' : 'Tidak ada tracking yang cocok' }}</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @include('layouts.partials.pagination', ['paginator' => $notFinished, 'label' => 'tracking'])
        </div>

        {{-- Milestone panel (hidden until a row is clicked) --}}
        <aside class="card tracking-split-panel" id="milestone-panel" hidden aria-label="Milestone tracking">
            <div class="card-header milestone-panel-header">
                <h3 class="card-title text-white d-flex align-items-center gap-2 mb-0">
                    <i class="ti ti-stack-2 fs-2"></i>Milestone Tracking
                </h3>
                <div class="card-actions d-flex gap-1">
                    <a href="#" class="btn btn-icon btn-sm btn-ghost-light" id="milestone-open-detail"
                        title="Buka halaman detail" data-bs-toggle="tooltip"><i class="ti ti-arrows-diagonal"></i></a>
                    <button type="button" class="btn btn-icon btn-sm btn-ghost-light" data-milestone-close
                        title="Tutup" aria-label="Tutup"><i class="ti ti-x"></i></button>
                </div>
            </div>

            @foreach ($notFinished as $t)
                @php
                    $steps = $milestones[$t->uuid];
                    $current = null;
                    foreach ($steps as $st) {
                        if ($st['state'] === 'current') {
                            $current = $st;
                        }
                    }
                @endphp
                <div class="card-body milestone-body" data-milestone="{{ $t->uuid }}"
                    data-detail-url="{{ route('tracking.show', $t->uuid) }}" hidden>
                    <dl class="milestone-summary mb-3">
                        <dt>No. Trx</dt>
                        <dd class="fw-bold">{{ $t->trc_number }}</dd>
                        <dt>Track Set</dt>
                        <dd>{{ $t->trackset?->name }}</dd>
                        <dt>Unit</dt>
                        <dd>{{ $t->unit_type ?? '-' }} &middot; {{ $t->plate_number ?? '-' }}</dd>
                        <dt>Dibuat</dt>
                        <dd><i class="ti ti-calendar me-1 text-secondary"></i>{{ \App\Support\TrackingPresenter::time($t->created_at) }}</dd>
                    </dl>

                    <ol class="milestone-steps">
                        @foreach ($steps as $st)
                            <li class="milestone-step is-{{ $st['state'] }}">
                                <span class="milestone-icon">
                                    @if ($st['state'] === 'done')
                                        <i class="ti ti-check"></i>
                                    @endif
                                </span>
                                <div class="flex-fill min-w-0">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="fw-medium">Step {{ $st['ord'] }}. {{ $st['label'] }}</div>
                                        @if ($st['state'] === 'done')
                                            <span class="badge bg-green-lt">Selesai</span>
                                        @elseif ($st['state'] === 'current')
                                            <span class="badge bg-blue-lt">Sedang diproses</span>
                                        @else
                                            <span class="badge bg-secondary-lt">Menunggu</span>
                                        @endif
                                    </div>
                                    @if ($st['by'])
                                        <div class="small"><span class="text-secondary">oleh</span> {{ $st['by'] }}</div>
                                    @endif
                                    @if ($st['at'])
                                        <div class="small text-secondary">
                                            {{ $st['state'] === 'current' ? 'Update terakhir: ' : '' }}{{ $st['at'] }}</div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    @if ($current)
                        <div class="alert alert-info mt-3 mb-0">
                            <div class="d-flex gap-2">
                                <i class="ti ti-info-circle mt-1"></i>
                                <div>Proses tracking saat ini berada di <strong>Step {{ $current['ord'] }} - {{ $current['label'] }}</strong>.
                                    @if ($t->isPending())
                                        <br><span class="text-danger">{{ $t->latestPendingEvent->notes ?: 'Pending' }}.</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </aside>
    </div>
    @endif
@endsection

@section('scripts')
    <script>
        (function() {
            var split = document.getElementById('tracking-split');
            var panel = document.getElementById('milestone-panel');
            var detailLink = document.getElementById('milestone-open-detail');
            var activeRow = null;

            function close() {
                panel.hidden = true;
                split.classList.remove('is-open');
                if (activeRow) activeRow.classList.remove('table-active');
                activeRow = null;
            }

            function open(uuid) {
                var body = panel.querySelector('[data-milestone="' + uuid + '"]');
                if (!body) return;
                panel.querySelectorAll('[data-milestone]').forEach(function(b) { b.hidden = b !== body; });
                detailLink.href = body.getAttribute('data-detail-url');

                if (activeRow) activeRow.classList.remove('table-active');
                activeRow = split.querySelector('tr[data-milestone-target="' + uuid + '"]');
                if (activeRow) activeRow.classList.add('table-active');

                panel.hidden = false;
                split.classList.add('is-open');
                if (window.innerWidth < 992) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            split.addEventListener('click', function(e) {
                if (e.target.closest('[data-milestone-close]')) return close();
                var row = e.target.closest('tr[data-milestone-target]');
                if (!row) return;
                var uuid = row.getAttribute('data-milestone-target');
                if (activeRow === row && !e.target.closest('[data-milestone-open]')) return close();
                open(uuid);
            });

            split.addEventListener('keydown', function(e) {
                var row = e.target.closest('tr[data-milestone-target]');
                if (row && (e.key === 'Enter' || e.key === ' ')) {
                    e.preventDefault();
                    open(row.getAttribute('data-milestone-target'));
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !panel.hidden) close();
            });
        })();
    </script>
@endsection

