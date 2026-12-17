<aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
    <div class="container-fluid">
        <div class="navbar-brand navbar-brand-autodark">
            <a href="{{ url('/') }}" class="brand-link" title="Arista Tracker">
                <span class="brand-mark"><i class="ti ti-route-2"></i></span>
                <span class="brand-text">Arista Tracker</span>
            </a>
        </div>

        <div class="collapse navbar-collapse" id="sidebar-menu">
            <div class="sidebar-company">
                <div class="text-uppercase small opacity-50">{{ $currentCompany['short'] }}</div>
                <div class="fw-medium text-truncate">{{ $user['role_name'] }} &middot; {{ $user['branch_name'] }}</div>
            </div>

            <ul class="navbar-nav pt-lg-2">
                {{-- Built from the menus table (App\Models\Menu::getForUser), already filtered by permission and company --}}
                @foreach ($menus ?? [] as $menu)
                    @if ($menu['children'])
                        <li class="nav-item dropdown {{ $menu['active'] ? 'active' : '' }}">
                            <a class="nav-link dropdown-toggle {{ $menu['active'] ? 'show' : '' }}"
                                href="{{ $menu['url'] }}" data-bs-toggle="dropdown" data-bs-auto-close="false" role="button"
                                aria-expanded="{{ $menu['active'] ? 'true' : 'false' }}">
                                <span class="nav-link-icon"><i class="ti {{ $menu['icon'] ?? 'ti-point' }}"></i></span>
                                <span class="nav-link-title">{{ $menu['title'] }}</span>
                            </a>
                            <div class="dropdown-menu {{ $menu['active'] ? 'show' : '' }}">
                                @foreach ($menu['children'] as $child)
                                    <a class="dropdown-item {{ $child['active'] ? 'active' : '' }}"
                                        href="{{ $child['url'] }}">{{ $child['title'] }}</a>
                                @endforeach
                            </div>
                        </li>
                    @else
                        <li class="nav-item {{ $menu['active'] ? 'active' : '' }}">
                            <a class="nav-link" href="{{ $menu['url'] }}">
                                <span class="nav-link-icon"><i class="ti {{ $menu['icon'] ?? 'ti-point' }}"></i></span>
                                <span class="nav-link-title">{{ $menu['title'] }}</span>
                            </a>
                        </li>
                    @endif
                @endforeach

                <li class="nav-item mt-lg-auto">
                    <form method="post" action="{{ route('logout') }}" data-no-loading>
                        @csrf
                        <button type="submit" class="nav-link btn btn-link w-100 text-start border-0 rounded-0">
                            <span class="nav-link-icon"><i class="ti ti-logout"></i></span>
                            <span class="nav-link-title">Logout</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</aside>
