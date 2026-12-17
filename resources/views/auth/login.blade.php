@extends('layouts.app')

@section('title', 'Masuk — KANOVI POS')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 fw-bold mb-1">Masuk ke KANOVI POS</h1>
                <p class="text-muted small mb-4">Gunakan akun sesuai peran (Kasir Restart, Barista Pusat, atau Pemilik).</p>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold">Username</label>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            value="{{ old('username') }}"
                            class="form-control form-control-lg"
                            required
                            autofocus
                            autocomplete="username"
                        >
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Kata Sandi</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            class="form-control form-control-lg"
                            required
                            autocomplete="current-password"
                        >
                    </div>

                    <button type="submit" class="btn btn-dark btn-touch w-100 fw-semibold">
                        Masuk
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
