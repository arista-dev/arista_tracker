@extends('layouts.app')

@section('title', 'OTP Arista Power')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">EVCCID</div>
            <h2 class="page-title">OTP Arista Power</h2>
        </div>
    </div>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Find OTP by Phone Number</h3>
                </div>
                <form method="get" action="{{ route('evccid.otp') }}">
                    <div class="card-body">
                        <label class="form-label required">Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text">+62</span>
                            <input type="tel" name="phone" class="form-control" placeholder="Example: 8742131231" value="{{ $phone }}">
                        </div>

                        @if ($phone)
                            <div class="alert alert-success mt-3 mb-0">
                                <div class="d-flex align-items-center gap-3">
                                    <i class="ti ti-shield-check fs-1"></i>
                                    <div class="flex-fill">
                                        <div class="text-secondary small">OTP untuk +62{{ $phone }}</div>
                                        <div class="h1 mb-0 font-monospace">482 913</div>
                                        <div class="small text-secondary">Berlaku sampai 14:58 WIB</div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="card-footer d-flex">
                        <a href="{{ route('evccid.otp') }}" class="btn btn-link link-secondary">Reset</a>
                        <button type="submit" class="btn btn-primary ms-auto"><i class="ti ti-key me-1"></i>Get OTP</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
