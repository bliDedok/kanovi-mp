@extends('layouts.app')
@section('title','Riwayat · Kanovi')
@section('content')
@php
    $idr = fn($v) => 'Rp '.number_format($v,0,',','.');
    $status = ['paid'=>'Lunas','pending'=>'Menunggu','cancelled'=>'Batal'];
    $badgeClass = ['paid'=>'k-badge-ok','pending'=>'k-badge-amber','cancelled'=>'k-badge-danger'];
    $queue = ['pending_payment'=>'Belum dikirim','received'=>'Diterima','in_progress'=>'Diproses','ready'=>'Siap diambil','cancelled'=>'Dibatalkan'];
@endphp
<header class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="m-0">Riwayat transaksi</h1>
    <a class="btn btn-dark px-4" href="{{ route('cashier.index') }}">+ Pesanan baru</a>
</header>
@include('components.sync')
<form class="row g-2 mb-3">
    <div class="col-sm-5"><input class="form-control" name="q" aria-label="Cari pesanan" placeholder="Cari ID transaksi atau pesanan..." value="{{ $filters['q']??'' }}"></div>
    <div class="col-auto"><select name="status" class="form-select" aria-label="Status pembayaran"><option value="">Semua status</option>
    @foreach($status as $k=>$label)<option value="{{ $k }}" @selected(($filters['status']??'')===$k)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-auto d-flex gap-2"><button class="btn btn-espresso px-4">Cari</button><a class="btn btn-light" href="{{ route('cashier.history') }}">Lihat semua</a></div>
</form>
@if(session('status'))<p class="alert alert-success">{{ session('status') }}</p>@endif
@if($errors->any())<p class="alert alert-danger">{{ $errors->first() }}</p>@endif
@forelse($payments as $p)
<article class="panel mb-2" style="{{ $p->payment_status==='pending' ? 'border:1.5px solid var(--amber);background:#fff9f5;' : '' }}" data-payment="{{ $p->payment_status }}" data-order="{{ $p->order->client_order_id }}">
    <div class="row align-items-center gy-2">
        <div class="col-lg-4 col-sm-6">
            <div class="small text-secondary">{{ $p->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA · {{ $p->order->cashier->username }}</div>
            <h2 class="my-1">{{ $p->order->client_order_id }}</h2>
            <small class="text-break text-secondary">{{ $p->transaction_code }}</small>
            <div class="mt-1 small">Pusat · <strong data-state="{{ $p->order->order_status }}">{{ $queue[$p->order->order_status] }}</strong></div>
        </div>
        <div class="col-lg-3 col-sm-6 small">
            @foreach($p->order->items as $item)<div class="fw-semibold">{{ $item->qty }} × {{ $item->menu_name_snapshot }}</div>@endforeach
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="small text-secondary">{{ $p->payment_method==='cash'?'Tunai':'QRIS manual' }}</span>
                <span class="k-badge {{ $badgeClass[$p->payment_status] }}">{{ $status[$p->payment_status] }}</span>
            </div>
            <div class="fs-4 fw-bold">{{ $idr($p->amount) }}</div>
            @if($p->payment_method==='cash')<div class="small text-secondary">Kembalian {{ $idr($p->change_amount) }}</div>@endif
            @if($p->cancel_reason)<p class="text-danger small mb-0 text-break">{{ $p->cancel_reason }}</p>@endif
        </div>
        <div class="col-lg-2 col-sm-6">
            @if($p->payment_status==='paid')
                <a href="{{ route('receipts.show',$p->transaction_code) }}" class="btn btn-espresso w-100">Lihat struk</a>
            @endif
            @if($p->payment_status==='pending')
                <form method="POST" action="{{ route('payments.confirm',$p->transaction_code) }}">
                    @csrf
                    <label class="small mb-2 d-flex align-items-center gap-2"><input type="checkbox" required> Dana sudah masuk</label>
                    <button class="btn btn-dark w-100">Konfirmasi QRIS</button>
                </form>
            @endif
            @if($p->payment_status!=='cancelled')
                <details class="mt-2">
                    <summary class="text-danger small fw-semibold py-1">Batalkan</summary>
                    <form method="POST" action="{{ route('payments.cancel',$p->transaction_code) }}" class="mt-2">
                        @csrf
                        <label class="small w-100 mb-2">Alasan<textarea class="form-control mt-1" name="reason" maxlength="255" required></textarea></label>
                        <button class="btn btn-outline-danger w-100">Ya, batalkan</button>
                    </form>
                </details>
            @endif
        </div>
    </div>
</article>
@empty<p class="panel">Tidak ada transaksi yang cocok.</p>@endforelse
{{ $payments->links('pagination::bootstrap-5') }}
@endsection
