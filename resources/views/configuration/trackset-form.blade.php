@extends('layouts.app')

@section('title', 'Add Track Set')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Configuration · Track Set Management · {{ $company->code }}</div>
            <h2 class="page-title">Add New Track Set</h2>
        </div>
        <div class="col-auto ms-auto">
            <a href="{{ route('configuration.trackset') }}" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i>Back</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-6">
            <form method="POST" action="{{ route('configuration.trackset.store') }}" class="card">
                @csrf
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required">Nama Track Set</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name') }}" maxlength="255" required autofocus>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Milik perusahaan</label>
                        <select name="company_id" class="form-select @error('company_id') is-invalid @enderror" required>
                            @foreach ($owners as $o)
                                <option value="{{ $o->id }}" @selected(old('company_id', $company->id) == $o->id)>
                                    {{ $o->code }} · {{ $o->name }}{{ $o->id === $company->id ? '' : ' (partner)' }}</option>
                            @endforeach
                        </select>
                        @error('company_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-hint">Track set partner dipakai untuk tracking partner tersebut dan dikerjakan di branch {{ $company->code }}.</small>
                    </div>
                    <label class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') === '1')>
                        <span class="form-check-label">Active</span>
                    </label>
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('configuration.trackset') }}" class="btn btn-link">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i>Simpan &amp; tambah step</button>
                </div>
            </form>
        </div>
    </div>
@endsection
