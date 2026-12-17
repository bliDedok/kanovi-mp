<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name', 'KANOVI POS'))</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <style>
        body { background-color: #f5f3ef; color: #1f1a17; }
        .navbar-kanovi { background-color: #1f1a17; }
        .btn-touch { min-height: 48px; min-width: 48px; }
        .brand-pill { background-color: #9a4b12; color: #fff; font-weight: 700; padding: 0.25rem 0.65rem; border-radius: 0.45rem; }
    </style>
    @stack('styles')
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-kanovi py-2">
        <div class="container-fluid px-3 px-md-4">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
                <span class="brand-pill">KANOVI</span>
                <span class="fw-semibold">POS &amp; Manajemen Stok</span>
            </a>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge text-bg-success px-3 py-2">Wi-Fi LAN Lokal · Aset Offline</span>
                @auth
                    <span class="badge text-bg-light text-dark px-3 py-2">
                        {{ auth()->user()->username }} ({{ strtoupper(auth()->user()->role) }})
                    </span>
                    <form method="POST" action="{{ route('logout') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-warning btn-sm fw-semibold">Masuk</a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="container py-4">
        @yield('content')
    </main>

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
