{{-- Bell dropdown content. Used by the header and by the poll endpoint (NotificationController::poll). --}}
<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title">Notifikasi</h3>
        @if ($notif['unread'] > 0)
            <form method="post" action="{{ route('notifications.read_all') }}" class="ms-auto" data-no-loading>
                @csrf
                <button type="submit" class="btn btn-link btn-sm p-0">Tandai semua dibaca</button>
            </form>
        @endif
    </div>
    <div class="list-group list-group-flush list-group-hoverable notif-list">
        @forelse ($notif['items'] as $n)
            <a href="{{ $n['url'] }}" data-notif-id="{{ $n['id'] }}" @class(['list-group-item list-group-item-action', 'notif-unread' => !$n['read']])>
                <div class="d-flex gap-2">
                    <span class="avatar avatar-sm bg-{{ $n['color'] }}-lt"><i class="ti ti-{{ $n['icon'] }}"></i></span>
                    <div class="flex-fill text-truncate">
                        <div @class(['text-truncate', 'fw-medium' => !$n['read']])>{{ $n['title'] }}</div>
                        <div class="small text-secondary text-truncate">{{ $n['body'] }}</div>
                        <div class="small text-secondary">{{ $n['time'] }}</div>
                    </div>
                    @unless ($n['read'])
                        <span class="status-dot status-dot-animated bg-red d-block mt-2"></span>
                    @endunless
                </div>
            </a>
        @empty
            <div class="list-group-item text-secondary text-center py-4">
                <i class="ti ti-bell-off d-block fs-1 mb-1"></i>Belum ada notifikasi
            </div>
        @endforelse
    </div>
    <div class="card-footer text-center py-2">
        <a href="{{ route('notifications.index') }}" class="small">Lihat semua</a>
    </div>
</div>
