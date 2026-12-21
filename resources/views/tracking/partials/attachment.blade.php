{{-- One attachment: image -> real thumbnail (opens full size in a new tab), other files -> icon. Name = download. --}}
@php
    $isImage = $file->isImage();
    $downloadUrl = route('tracking.attachment', [$tracking->uuid, $file->id]);
    $previewUrl = $isImage ? route('tracking.attachment.preview', [$tracking->uuid, $file->id]) : null;
@endphp
<div class="d-inline-flex align-items-center gap-2 me-3 mb-2">
    @if ($isImage)
        <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="attachment-thumb" title="Lihat {{ $file->original_name }}">
            <i class="ti ti-photo"></i>
            <img src="{{ $previewUrl }}" alt="{{ $file->original_name }}" loading="lazy" onerror="this.remove()">
        </a>
    @else
        <a href="{{ $downloadUrl }}" class="attachment-thumb text-reset" title="Download {{ $file->original_name }}">
            <i class="ti ti-{{ str_contains((string) $file->mime, 'pdf') ? 'file-type-pdf' : 'file' }}"></i>
        </a>
    @endif
    <a href="{{ $downloadUrl }}" class="small text-reset">{{ $file->original_name }}<br><span class="text-secondary">Download</span></a>
</div>
