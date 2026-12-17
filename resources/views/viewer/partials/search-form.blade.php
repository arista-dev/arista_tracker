<form method="get" action="{{ route('viewer.show') }}" autocomplete="off">
    <div class="mb-3">
        <label class="form-label required">VIN</label>
        <input type="text" name="vin" class="form-control text-uppercase" placeholder="VIN" maxlength="17" value="{{ $vin ?? '' }}">
    </div>
    <div class="row g-2 mb-3">
        <div class="col-sm-6">
            <label class="form-label required">PT</label>
            <select class="form-select" name="company_id">
                <option value="">-- Pilih PT --</option>
                @foreach ($companies as $c)
                    <option value="{{ $c['id'] }}" {{ ($selectedCompany ?? null) == $c['id'] ? 'selected' : '' }}>{{ $c['short'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6">
            <label class="form-label required">Trackset</label>
            <select class="form-select" name="trackset_id">
                <option value="">-- Pilih --</option>
                @foreach ($trackSets as $ts)
                    <option value="{{ $ts['id'] }}" {{ ($selectedTrackSet ?? null) == $ts['id'] ? 'selected' : '' }}>{{ $ts['name'] }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <button type="submit" class="btn btn-primary w-100"><i class="ti ti-search me-1"></i>Cari</button>
</form>
