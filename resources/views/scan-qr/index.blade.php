@extends('layouts.app')

@section('title', 'Scan QR')

@section('page-header')
    <div class="row g-2 align-items-center">
        <div class="col">
            <div class="page-pretitle">Tracking</div>
            <h2 class="page-title">Scan QR ADMS Tracking</h2>
        </div>
    </div>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="scan-box mb-3" id="scan-box">
                        <video id="scan-video" class="d-none" playsinline muted></video>
                        <div class="text-center text-secondary" id="scan-placeholder">
                            <i class="ti ti-qrcode" style="font-size: 4rem;"></i>
                            <div class="mt-2">Arahkan kamera ke QR code unit / dokumen</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-primary flex-fill" id="btn-scan-start">
                            <i class="ti ti-player-play me-1"></i>Start</button>
                        <button type="button" class="btn btn-outline-secondary flex-fill" id="btn-scan-stop" disabled>
                            <i class="ti ti-player-stop me-1"></i>Stop</button>
                    </div>
                </div>
                <div class="card-footer">
                    <label class="form-label">Atau input manual</label>
                    <div class="input-group">
                        <input type="text" class="form-control text-uppercase" placeholder="VIN / No. TRC" maxlength="50">
                        <button class="btn btn-primary" type="button" data-demo-action="Searching… (demo)">
                            <i class="ti ti-search me-1"></i>Cari</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function() {
            var video = document.getElementById('scan-video');
            var placeholder = document.getElementById('scan-placeholder');
            var start = document.getElementById('btn-scan-start');
            var stop = document.getElementById('btn-scan-stop');
            var stream = null;

            start.addEventListener('click', function() {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    window.aristaToast('Kamera tidak tersedia di browser ini', 'danger');
                    return;
                }
                navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function(s) {
                    stream = s;
                    video.srcObject = s;
                    video.play();
                    video.classList.remove('d-none');
                    placeholder.classList.add('d-none');
                    start.disabled = true;
                    stop.disabled = false;
                }).catch(function() {
                    window.aristaToast('Izin kamera ditolak', 'danger');
                });
            });

            stop.addEventListener('click', function() {
                if (stream) stream.getTracks().forEach(function(t) { t.stop(); });
                video.classList.add('d-none');
                placeholder.classList.remove('d-none');
                start.disabled = false;
                stop.disabled = true;
            });
        })();
    </script>
@endsection
