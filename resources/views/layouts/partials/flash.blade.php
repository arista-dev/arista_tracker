@if (session('success'))
    <div class="alert alert-success alert-dismissible" role="alert">
        <div class="d-flex gap-2"><i class="ti ti-circle-check mt-1"></i><div>{{ session('success') }}</div></div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger alert-dismissible" role="alert">
        <div class="d-flex gap-2"><i class="ti ti-alert-circle mt-1"></i><div>{{ session('error') }}</div></div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif
@if (isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible" role="alert">
        <div class="d-flex gap-2">
            <i class="ti ti-alert-circle mt-1"></i>
            <div>
                @foreach ($errors->all() as $message)
                    <div>{{ $message }}</div>
                @endforeach
            </div>
        </div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif
