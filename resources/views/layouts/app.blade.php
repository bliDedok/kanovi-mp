<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'KANOVI POS')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/kanovi.css') }}">
    @stack('styles')
</head>
<body>
<header class="mast">
    <nav class="shell d-flex align-items-center flex-wrap gap-3" aria-label="Navigasi utama">
        <a class="wordmark" href="{{ route('login') }}" aria-label="KANOVI POS">kanovi<span>.</span></a>
        @auth
            @if(auth()->user()->role==='kasir')
                <a class="tab {{ request()->routeIs('cashier.index')?'current':'' }}" href="{{ route('cashier.index') }}">Kasir</a>
                <a class="tab {{ request()->routeIs('cashier.history')?'current':'' }}" href="{{ route('cashier.history') }}">Riwayat</a>
            @else
                <span class="tab current">{{ auth()->user()->role==='barista'?'Barista · Pusat':'Pemilik' }}</span>
            @endif
            <span class="ms-auto d-none d-md-inline small">{{ auth()->user()->username }}</span>
            <form method="POST" action="{{ route('logout') }}" class="ms-auto ms-md-0">
                @csrf
                <button class="btn btn-link text-white text-decoration-none p-1">Keluar</button>
            </form>
        @else
            <span class="ms-auto small">Restart &amp; Pusat</span>
        @endauth
    </nav>
</header>
<main class="shell py-4">@yield('content')</main>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
@stack('scripts')
</body>
</html>
