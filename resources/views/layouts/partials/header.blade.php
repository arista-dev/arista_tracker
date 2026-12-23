<header class="navbar navbar-expand-md d-print-none sticky-top">
    <div class="container-fluid">
        <button type="button" class="btn btn-ghost-secondary btn-icon me-2" data-sidebar-toggle
            aria-label="Toggle sidebar" title="Toggle sidebar">
            <i class="ti ti-menu-2 fs-2"></i>
        </button>

        <div class="navbar-nav flex-row order-md-last ms-auto align-items-center gap-2">
            {{-- Company switcher --}}
            <div class="nav-item dropdown">
                <a href="#" class="nav-link d-flex align-items-center gap-2 px-2" data-bs-toggle="dropdown"
                    aria-label="Switch company">
                    <span class="avatar avatar-sm bg-primary-lt fw-bold">{{ $currentCompany['short'] }}</span>
                    <span class="d-none d-xl-block lh-sm">
                        <span class="d-block small text-secondary">Company</span>
                        <span class="d-block fw-medium">{{ $currentCompany['name'] }}</span>
                    </span>
                    <i class="ti ti-selector text-secondary"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow" style="min-width: 300px;"
                    data-switch-url="{{ route('switch_company') }}">
                    <h6 class="dropdown-header">Switch company</h6>
                    @foreach ($companies as $company)
                        <a href="#"
                            class="dropdown-item d-flex align-items-center gap-2 {{ $company['id'] == $currentCompany['id'] ? 'active' : '' }}"
                            data-switch-company="{{ $company['id'] }}">
                            <span class="avatar avatar-xs">{{ $company['short'] }}</span>
                            <span class="flex-fill">
                                <span class="d-block">{{ $company['name'] }}</span>
                                <span class="d-block small text-secondary">{{ $company['role'] }}</span>
                            </span>
                            @if ($company['id'] == $currentCompany['id'])
                                <i class="ti ti-check"></i>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Notifications (refreshed every 30 s by arista.js, see NotificationController::poll) --}}
            @php $notif = $notifications ?? ['unread' => 0, 'items' => []]; @endphp
            <div class="nav-item dropdown" data-notif-bell data-poll-url="{{ route('notifications.poll') }}"
                data-poll-interval="30000">
                <a href="#" class="nav-link px-2 position-relative" data-bs-toggle="dropdown"
                    data-bs-auto-close="outside" aria-label="Notifikasi" title="Notifikasi">
                    <i class="ti ti-bell fs-2"></i>
                    <span class="badge bg-red text-red-fg badge-notification badge-pill" data-notif-count
                        @if ($notif['unread'] === 0) hidden @endif>{{ $notif['unread'] > 99 ? '99+' : $notif['unread'] }}</span>
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow dropdown-menu-card notif-menu"
                    data-notif-menu>
                    @include('notifications._menu', ['notif' => $notif])
                </div>
            </div>

            {{-- Theme toggle --}}
            <a href="?theme=dark" class="nav-link px-2 hide-theme-dark" title="Dark mode" data-bs-toggle="tooltip"
                data-bs-placement="bottom"><i class="ti ti-moon fs-2"></i></a>
            <a href="?theme=light" class="nav-link px-2 hide-theme-light" title="Light mode" data-bs-toggle="tooltip"
                data-bs-placement="bottom"><i class="ti ti-sun fs-2"></i></a>

            {{-- User menu --}}
            <div class="nav-item dropdown">
                <a href="#" class="nav-link d-flex lh-1 p-0 px-2" data-bs-toggle="dropdown"
                    aria-label="Open user menu">
                    <span
                        class="avatar avatar-sm">{{ substr($user['full_name'], 0, 1) }}{{ substr(strstr($user['full_name'], ' ') ?: ' ', 1, 1) }}</span>
                    <div class="d-none d-xl-block ps-2">
                        <div>{{ $user['full_name'] }}</div>
                        <div class="mt-1 small text-secondary">{{ $user['username'] }}</div>
                    </div>
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                    <span class="dropdown-header">{{ $user['role_name'] }} &middot; {{ $user['branch_name'] }}</span>
                    {{-- <a href="#" class="dropdown-item"><i class="ti ti-user me-2"></i>Profile</a> --}}
                    {{-- <a href="#" class="dropdown-item"><i class="ti ti-key me-2"></i>Change password</a> --}}
                    <div class="dropdown-divider"></div>
                    <form method="post" action="{{ route('logout') }}" data-no-loading>
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i
                                class="ti ti-logout me-2"></i>Logout</button>
                    </form>
                </div>
            </div>
        </div>
        {{-- 
        <div class="d-none d-md-flex">
            <form action="{{ route('tracking.index') }}" method="get" autocomplete="off">
                <div class="input-icon">
                    <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Cari VIN / plat / no. reff…"
                        aria-label="Search tracking" style="width: 320px;">
                </div>
            </form>
        </div> --}}
    </div>
</header>
