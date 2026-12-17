@extends('layouts.app')

@section('title', $trackSet->name)

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col-auto">
            <a href="{{ route('configuration.trackset') }}" class="btn btn-icon" aria-label="Back"><i class="ti ti-arrow-left"></i></a>
        </div>
        <div class="col">
            <div class="page-pretitle">Track Set &middot; {{ $trackSet->company->code }}</div>
            <h2 class="page-title">{{ $trackSet->name }}</h2>
        </div>
    </div>
@endsection

@section('content')
    @php $roleNames = $roles->pluck('name', 'id'); @endphp
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Steps <span class="text-secondary small ms-1">({{ $steps->count() }})</span></h3>
        </div>
        <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead>
                    <tr>
                        <th class="w-1">Seq</th>
                        <th>Step (action)</th>
                        <th>Type</th>
                        <th>Allowed roles</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($steps as $s)
                        <tr>
                            <td><span class="badge bg-{{ $presenter::stepColor($s, $lastSequence) }}-lt">{{ $s->sequence }}</span></td>
                            <td class="fw-medium">
                                {{ $s->action }}
                                @if ($s->requires_attachment)
                                    <i class="ti ti-paperclip text-secondary ms-1" title="Wajib lampiran"></i>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ ['approval' => 'purple', 'system' => 'cyan', 'final' => 'green'][$s->step_type] ?? 'secondary' }}-lt">{{ ucfirst($s->step_type) }}</span>
                                @if ($s->isApproval())
                                    <div class="small text-secondary mt-1">Reject &rarr; {{ $s->rejectTo?->sequence }}. {{ $s->rejectTo?->action }}</div>
                                @endif
                            </td>
                            <td>
                                @if (empty($s->allowed_roles))
                                    <span class="text-secondary">Semua role</span>
                                @else
                                    @foreach ($s->allowed_roles as $roleId)
                                        <span class="badge bg-secondary-lt me-1">{{ $roleNames[$roleId] ?? ('#' . $roleId) }}</span>
                                    @endforeach
                                @endif
                            </td>
                            <td class="text-secondary">{{ $presenter::time($s->created_at) }} &middot; {{ $s->creator?->username ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty py-4"><p class="empty-title">Track set ini belum punya step</p></div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
