{{-- Pending --}}
<div class="modal modal-blur fade" id="modal-pending" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <form class="modal-content" method="post" action="{{ route('tracking.status', $tracking->uuid) }}">
            @csrf
            <input type="hidden" name="action" value="pending">
            <div class="modal-status bg-danger"></div>
            <div class="modal-body">
                <h3 class="mb-3">Set Pending</h3>
                <label class="form-label required">Alasan pending</label>
                <select class="form-select mb-3" data-pending-reason>
                    @foreach (['Part', 'Customer', 'Dokumen', 'Lainnya'] as $opt)
                        <option>{{ $opt }}</option>
                    @endforeach
                </select>
                <label class="form-label">Catatan</label>
                <textarea name="notes" class="form-control" rows="2" maxlength="2000" data-pending-notes
                    placeholder="Pending by Part">Pending by Part</textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger ms-auto">Save</button>
            </div>
        </form>
    </div>
</div>

{{-- Reject (approval step) --}}
@if ($nextStep?->isApproval())
    <div class="modal modal-blur fade" id="modal-reject" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <form class="modal-content" method="post" action="{{ route('tracking.status', $tracking->uuid) }}">
                @csrf
                <input type="hidden" name="action" value="reject">
                <div class="modal-status bg-danger"></div>
                <div class="modal-body">
                    <h3 class="mb-1">Reject {{ $nextStep->action }}</h3>
                    <div class="text-secondary small mb-3">Tracking kembali ke
                        <strong>{{ $nextStep->rejectTo?->action ?? '-' }}</strong> untuk direvisi.</div>
                    <label class="form-label required">Alasan</label>
                    <textarea name="notes" class="form-control" rows="3" maxlength="2000" required
                        placeholder="Apa yang harus diperbaiki?"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger ms-auto">Reject</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- Reverse status --}}
@if ($reverseSteps->isNotEmpty())
    <div class="modal modal-blur fade" id="modal-reverse" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <form class="modal-content" method="post" action="{{ route('tracking.status', $tracking->uuid) }}">
                @csrf
                <input type="hidden" name="action" value="reverse">
                <div class="modal-status bg-warning"></div>
                <div class="modal-body">
                    <h3 class="mb-3">Reverse Status</h3>
                    <label class="form-label required">Kembali ke status</label>
                    <select name="target_step_id" class="form-select mb-3" required>
                        @foreach ($reverseSteps->sortByDesc('sequence') as $s)
                            <option value="{{ $s->id }}">{{ $s->sequence }}. {{ $s->action }}</option>
                        @endforeach
                    </select>
                    <label class="form-label required">Alasan</label>
                    <textarea name="notes" class="form-control" rows="2" maxlength="2000" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link link-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning ms-auto">Reverse</button>
                </div>
            </form>
        </div>
    </div>
@endif

<script>
    // Prefill the pending note from the chosen reason
    document.addEventListener('DOMContentLoaded', function() {
        var reason = document.querySelector('[data-pending-reason]');
        var notes = document.querySelector('[data-pending-notes]');
        if (reason && notes) {
            reason.addEventListener('change', function() { notes.value = 'Pending by ' + reason.value; });
        }
    });
</script>
