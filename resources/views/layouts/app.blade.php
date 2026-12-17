<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - Arista Tracker</title>
    <script src="{{ asset('vendor/tabler/js/tabler-theme.min.js') }}"></script>
    <script>
        // Restore collapsed sidebar before first paint (desktop only)
        try {
            if (localStorage.getItem('tabler-sidebar') === 'folded-hover' && window.innerWidth >= 992) {
                document.documentElement.setAttribute('data-bs-sidebar', 'folded-hover');
            }
        } catch (e) {}
    </script>
    <link rel="stylesheet" href="{{ asset('vendor/tabler/css/tabler.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/tabler-icons/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/arista.css') }}">
    @yield('head')
</head>
<body>
    @php
        // Shared by EnsureUserContext; demo data only when a page is rendered without it
        $user ??= \App\Support\DemoData::user();
        $companies ??= \App\Support\DemoData::companies();
        $currentCompany ??= \App\Support\DemoData::currentCompany();
    @endphp
    <div class="page">
        @include('layouts.partials.sidebar')

        <div class="page-wrapper">
            @include('layouts.partials.header')

            @hasSection('page-header')
                <div class="page-header d-print-none">
                    <div class="container-fluid">
                        @yield('page-header')
                    </div>
                </div>
            @endif

            <div class="page-body">
                <div class="container-fluid">
                    @include('layouts.partials.flash')
                    @yield('content')
                </div>
            </div>

            @include('layouts.partials.footer')
        </div>
    </div>

    <div class="sidebar-backdrop" data-sidebar-close></div>

    @yield('modals')

    <script src="{{ asset('vendor/tabler/js/tabler.min.js') }}"></script>
    <script src="{{ asset('js/arista.js') }}"></script>
    @yield('scripts')
</body>
</html>
