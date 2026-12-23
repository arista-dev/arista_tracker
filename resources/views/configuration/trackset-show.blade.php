@extends('layouts.app')

@section('title', $trackSet->name)

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col-auto">
            <a href="{{ route('configuration.trackset') }}" class="btn btn-icon" aria-label="Back"><i class="ti ti-arrow-left"></i></a>
        </div>
        <div class="col">
            <div class="page-pretitle">Track Set &middot; {{ $trackSet->company->code }}</div>
            <h2 class="page-title">{{ $trackSet->name }}
                @unless ($trackSet->is_active)<span class="badge bg-secondary-lt ms-2">Inactive</span>@endunless
            </h2>
        </div>
        <div class="col-auto ms-auto">
            <a href="{{ route('configuration.trackset.step.create', $trackSet->id) }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i>Tambah Step</a>
        </div>
    </div>
@endsection

@section('content')
    @php $roleNames = $roles->pluck('name', 'id'); @endphp

    @if ($openTotal)
        <div class="alert alert-warning" role="alert">
            <i class="ti ti-alert-triangle me-1"></i>{{ $openTotal }} tracking masih berjalan di track set ini. Perubahan urutan, tipe dan role langsung berlaku untuk tracking tersebut.
        </div>
    @endif

    <div class="row row-cards">
        <div class="col-lg-4">
            <form method="POST" action="{{ route('configuration.trackset.update', $trackSet->id) }}" class="card">
                @csrf @method('PUT')
                <div class="card-header"><h3 class="card-title">Track Set</h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required">Nama</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name', $trackSet->name) }}" maxlength="255" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <label class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($trackSet->is_active)>
                        <span class="form-check-label">Active</span>
                    </label>
                    <small class="form-hint">Nonaktif: tidak muncul di form tracking baru; tracking yang ada tetap berjalan.</small>
                </div>
                <div class="card-footer d-flex">
                    @if ($trackSet->trackings()->withTrashed()->doesntExist())
                        <button type="submit" form="trackset-delete" class="btn btn-ghost-danger"><i class="ti ti-trash"></i></button>
                    @endif
                    <button type="submit" class="btn btn-primary ms-auto"><i class="ti ti-device-floppy me-1"></i>Simpan</button>
                </div>
            </form>
            <form method="POST" id="trackset-delete" action="{{ route('configuration.trackset.destroy', $trackSet->id) }}"
                onsubmit="return confirm('Hapus track set {{ $trackSet->name }}?')">
                @csrf @method('DELETE')
            </form>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Steps <span class="text-secondary small ms-1">({{ $steps->count() }})</span></h3>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter" id="table-steps">
                        <thead>
                            <tr>
                                <th class="w-1">Seq</th>
                                <th>Step (action)</th>
                                <th>Type</th>
                                <th>Allowed roles</th>
                                <th class="text-center" title="Tracking berjalan di step ini">Open</th>
                                <th class="w-1"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($steps as $s)
                                <tr data-step="{{ $s->action }}">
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
                                        @if ($s->isFinal() || $s->isSystem())
                                            <span class="text-secondary small">{{ $s->isFinal() ? 'Otomatis' : 'Integrasi' }}</span>
                                        @elseif (empty($s->allowed_roles))
                                            <span class="text-secondary">Semua role</span>
                                        @else
                                            @foreach ($s->allowed_roles as $roleId)
                                                <span class="badge bg-secondary-lt me-1">{{ $roleNames[$roleId] ?? ('#' . $roleId) }}</span>
                                            @endforeach
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $openPerStep[$s->id] ?? 0 }}</td>
                                    <td class="text-nowrap">
                                        @foreach (['up' => 'arrow-up', 'down' => 'arrow-down'] as $dir => $icon)
                                            <form method="POST" action="{{ route('configuration.trackset.step.move', [$trackSet->id, $s->id]) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="direction" value="{{ $dir }}">
                                                <button type="submit" class="btn btn-sm btn-icon btn-ghost-secondary" title="{{ $dir === 'up' ? 'Naik' : 'Turun' }}"
                                                    @disabled(($dir === 'up' && $loop->parent->first) || ($dir === 'down' && $loop->parent->last))><i class="ti ti-{{ $icon }}"></i></button>
                                            </form>
                                        @endforeach
                                        <a href="{{ route('configuration.trackset.step.edit', [$trackSet->id, $s->id]) }}" class="btn btn-sm btn-icon btn-primary" title="Edit"><i class="ti ti-edit"></i></a>
                                        <form method="POST" action="{{ route('configuration.trackset.step.destroy', [$trackSet->id, $s->id]) }}" class="d-inline"
                                            onsubmit="return confirm('Hapus step {{ addslashes($s->action) }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-icon btn-ghost-danger" title="Hapus"><i class="ti ti-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="empty py-4">
                                            <p class="empty-title">Track set ini belum punya step</p>
                                            <div class="empty-action"><a href="{{ route('configuration.trackset.step.create', $trackSet->id) }}" class="btn btn-primary">Tambah step pertama</a></div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer small text-secondary">
                    Step baru ditambahkan sebelum step final. Step final harus terakhir; step yang dipakai sebagai tujuan reject tidak bisa dihapus atau dipindah melewati step approval-nya.
                </div>
            </div>
        </div>
    </div>
@endsection
