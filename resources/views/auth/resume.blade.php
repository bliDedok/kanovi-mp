@extends('layouts.app')
@section('title','KANOVI POS')
@section('content')
<section class="panel mx-auto my-5" style="max-width: 440px">
    <div class="eyebrow mb-2">Kanovi POS</div>
    <h1>{{ auth()->user()->name }}</h1>
    <a class="btn btn-dark w-100 mt-3" href="{{ route('login') }}">Lanjutkan sebagai {{ auth()->user()->role }}</a>
</section>
@endsection
