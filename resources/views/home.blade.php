@extends('layouts.app')

@section('title', 'KANOVI POS — Lingkungan Lokal')

@section('content')
<div class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h1 class="h4 fw-bold mb-1">Kerangka Aplikasi Lokal KANOVI POS</h1>
                        <p class="text-muted mb-0">
                            Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }} · Bootstrap 5.3.3 (disajikan lokal tanpa CDN)
                        </p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge {{ $dbConnected ? 'text-bg-success' : 'text-bg-warning' }} px-3 py-2 fs-6">
                            Basis Data: {{ $dbConnected ? 'Terhubung' : 'Belum Terhubung' }} ({{ $dbName }})
                        </span>
                        <span class="badge text-bg-secondary px-3 py-2 fs-6">
                            Mode Data: {{ strtoupper($dataMode) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php($role = auth()->user()?->role)

    @if (! $role || $role === 'kasir')
    <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body d-flex flex-column justify-content-between p-4">
                <div>
                    <span class="badge text-bg-warning mb-2">Tablet 1 · LOC-RESTART</span>
                    <h2 class="h5 fw-bold">Kasir</h2>
                    <p class="text-muted small">Katalog menu, pesanan, pembayaran tunai &amp; QRIS manual, serta struk Bluetooth.</p>
                </div>
                <a href="{{ route('cashier.index') }}" class="btn btn-dark btn-touch w-100 d-flex align-items-center justify-content-center">
                    Buka Modul Kasir
                </a>
            </div>
        </div>
    </div>
    @endif

    @if (! $role || $role === 'barista')
    <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body d-flex flex-column justify-content-between p-4">
                <div>
                    <span class="badge text-bg-primary mb-2">Tablet 2 · LOC-PUSAT</span>
                    <h2 class="h5 fw-bold">Barista</h2>
                    <p class="text-muted small">Antrean pesanan dari Restart dan pembaruan status hingga siap diambil.</p>
                </div>
                <a href="{{ route('barista.index') }}" class="btn btn-primary btn-touch w-100 d-flex align-items-center justify-content-center">
                    Buka Antrean Pusat
                </a>
            </div>
        </div>
    </div>
    @endif

    @if (! $role || $role === 'pemilik')
    <div class="col-md-4">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body d-flex flex-column justify-content-between p-4">
                <div>
                    <span class="badge text-bg-success mb-2">Pemilik · Owner</span>
                    <h2 class="h5 fw-bold">Dasbor Pemilik</h2>
                    <p class="text-muted small">Rekap penjualan, rekonsiliasi pembayaran, mutasi bahan, peringatan stok, dan log audit.</p>
                </div>
                <a href="{{ route('owner.index') }}" class="btn btn-success btn-touch w-100 d-flex align-items-center justify-content-center">
                    Buka Dasbor Pemilik
                </a>
            </div>
        </div>
    </div>
    @endif

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small text-muted">Endpoint pemeriksaan koneksi jaringan lokal &amp; basis data:</span>
                <a href="{{ route('health') }}" class="btn btn-outline-secondary btn-sm">Cek JSON /health</a>
            </div>
        </div>
    </div>
</div>
@endsection
