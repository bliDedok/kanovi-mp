@extends('layouts.app')
@section('title','Masuk · KANOVI POS')
@push('styles')
<style>
.entry { max-width: 920px; margin: clamp(16px, 7vh, 80px) auto; display: grid; grid-template-columns: 5fr 6fr; overflow: hidden; border: 1px solid var(--line); border-radius: 18px; background: var(--surface); }
.entry aside { display: flex; flex-direction: column; justify-content: space-between; background: var(--espresso); color: #ffffff; padding: 2.5rem; }
.role-card { background: var(--espresso-soft); border: 1px solid var(--espresso-line); border-radius: 12px; padding: 0.8rem 1rem; }
.entry form { padding: clamp(24px, 4vw, 48px); }
@media (max-width: 720px) { .entry { max-width: 460px; display: block; margin: 12px auto; } .entry aside { display: none; } }
</style>
@endpush
@section('content')
<div class="entry">
    <aside aria-hidden="true">
        <div>
            <span class="wordmark mb-4">KANOVI</span>
            <h2 class="text-white fs-2 fw-bold mt-3 mb-2">Sistem POS &amp;<br>Manajemen Stok</h2>
            <p class="small mb-4" style="color:#d6ccc2;">Cafe Kanovi · Pusat &amp; Restart</p>
            <div class="d-grid gap-2">
                <div class="role-card"><div class="fw-bold small">Kasir · LOC-RESTART</div><div class="small" style="color:#c4b8ae;">Order, pembayaran tunai/QRIS, struk</div></div>
                <div class="role-card"><div class="fw-bold small">Kitchen / Barista · LOC-PUSAT</div><div class="small" style="color:#c4b8ae;">Antrean pesanan &amp; status racikan</div></div>
                <div class="role-card"><div class="fw-bold small">Pemilik · Owner</div><div class="small" style="color:#c4b8ae;">Laporan penjualan, stok &amp; audit</div></div>
            </div>
        </div>
        <div class="mt-4"><span class="mast-pill"><span class="lan-dot"></span>Wi-Fi LAN Lokal · Aktif</span></div>
    </aside>
    <form method="POST" action="{{ route('login.attempt') }}">
        @csrf
        <div class="eyebrow mb-1">Kanovi POS</div>
        <h1 class="mb-1">Masuk ke akun</h1>
        <p class="small text-secondary mb-4">Masukkan akun shift Anda</p>
        @if(isset($dbConnected) && !$dbConnected)
            <p class="alert alert-warning" role="alert">Basis data belum terhubung. Periksa koneksi di laptop server.</p>
        @endif
        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        <label class="form-label fw-semibold" for="username">Nama pengguna</label>
        <input id="username" name="username" value="{{ old('username') }}" class="form-control form-control-lg mb-3" required autofocus autocomplete="username">
        <label class="form-label fw-semibold" for="password">Kata sandi</label>
        <input type="password" id="password" name="password" class="form-control form-control-lg mb-4" required autocomplete="current-password">
        <button class="btn btn-dark btn-lg w-100" style="min-height:54px;">Masuk</button>
    </form>
</div>
@endsection
