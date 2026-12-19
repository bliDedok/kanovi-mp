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
    <nav class="shell mast-nav d-flex align-items-center flex-wrap gap-2 gap-md-3" aria-label="Navigasi utama">
        <a class="wordmark" href="{{ route('login') }}" aria-label="KANOVI POS">KANOVI</a>
        @auth
            @if(auth()->user()->role==='kasir')
                <a class="tab {{ request()->routeIs('cashier.index')?'current':'' }}" href="{{ route('cashier.index') }}">Kasir</a>
                <a class="tab {{ request()->routeIs('cashier.history')?'current':'' }}" href="{{ route('cashier.history') }}">Riwayat</a>
            @else
                <span class="tab current">{{ auth()->user()->role==='barista'?'Kitchen · Pusat':'Pemilik' }}</span>
            @endif
            <span class="ms-auto mast-pill d-none d-md-inline-flex"><span class="lan-dot"></span>LAN Aktif</span>
            <span class="mast-pill d-none d-sm-inline-flex">{{ auth()->user()->username }}</span>
            <form method="POST" action="{{ route('logout') }}" class="ms-auto ms-sm-0">
                @csrf
                <button class="btn btn-sm text-white border border-secondary px-3" style="min-height:38px;">Keluar</button>
            </form>
        @else
            <span class="ms-auto mast-pill"><span class="lan-dot"></span>Restart &amp; Pusat</span>
        @endauth
    </nav>
</header>
<main class="shell py-4">@yield('content')</main>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
@stack('scripts')
</body>
</html>
