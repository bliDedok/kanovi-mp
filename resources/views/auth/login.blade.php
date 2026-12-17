@extends('layouts.app')
@section('title','Masuk · KANOVI POS')
@push('styles')
<style>
.entry {max-width:880px;margin:clamp(20px,9vh,110px) auto;display:grid;grid-template-columns: 5fr 6fr;overflow:hidden;border:1px solid var(--line);border-radius:18px;background:#fff}
.entry aside{display:flex;flex-direction:column;justify-content:center;align-items:center;background:#f1cfb9;padding:3rem 0}
.entry .sku{display:none}
.entry .product-art{height:225px}
.entry .wordmark{margin:0;color:var(--ink);font-size:4rem}
.entry .wordmark span{color:#9d4725}
.entry form{padding:clamp(24px,4vw,56px)}
@media(max-width:640px){.entry{max-width:440px;display:block;margin:12px auto}.entry aside{display:none}}
</style>
@endpush
@section('content')
<div class="entry">
    <aside aria-hidden="true">
        @include('cashier.art',['code'=>'MNU-02'])
        <div class="wordmark">kanovi<span>.</span></div>
    </aside>
    <form method="POST" action="{{ route('login.attempt') }}">
        @csrf
        <div class="eyebrow mb-2">Kanovi POS</div>
        <h1 class="mb-4">Masuk ke akun</h1>
        @if(isset($dbConnected) && !$dbConnected)
            <p class="alert alert-warning" role="alert">Basis data belum terhubung. Periksa koneksi di laptop server.</p>
        @endif
        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        <label class="form-label fw-semibold" for="username">Nama pengguna</label>
        <input id="username" name="username" value="{{ old('username') }}" class="form-control form-control-lg mb-3" required autofocus autocomplete="username">
        <label class="form-label fw-semibold" for="password">Kata sandi</label>
        <input type="password" id="password" name="password" class="form-control form-control-lg mb-4" required autocomplete="current-password">
        <button class="btn btn-dark btn-lg w-100">Masuk</button>
    </form>
</div>
@endsection
