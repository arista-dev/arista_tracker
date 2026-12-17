<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Login') - Arista Tracker</title>
    <script src="{{ asset('vendor/tabler/js/tabler-theme.min.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('vendor/tabler/css/tabler.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/tabler-icons/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/arista.css') }}">
</head>
<body class="d-flex flex-column">
    <div class="page @yield('page-class', 'page-center')">
        @yield('content')
    </div>
    <script src="{{ asset('vendor/tabler/js/tabler.min.js') }}"></script>
    <script src="{{ asset('js/arista.js') }}"></script>
    @yield('scripts')
</body>
</html>
