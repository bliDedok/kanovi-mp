@extends('layouts.app')
@section('title','Riwayat · Kanovi')
@section('content')
@php
    $idr = fn($v) => 'Rp '.number_format($v,0,',','.');
    $status = ['paid'=>'Lunas','pending'=>'Menunggu','cancelled'=>'Batal'];
    $queue = ['pending_payment'=>'Belum dikirim','received'=>'Diterima','in_progress'=>'Diproses','ready'=>'Siap diambil','cancelled'=>'Dibatalkan'];
@endphp
<header class="d-flex flex-wrap justify-content-between mb-3 gap-2">
    <h1>Riwayat transaksi</h1><a class="btn btn-dark" href="{{ route('cashier.index') }}">+ Pesanan baru</a>
</header>
@include('components.sync')
<form class="row g-2 mb-3">
    <div class="col-sm-5"><input class="form-control" name="q" aria-label="Cari pesanan" placeholder="ID transaksi atau pesanan" value="{{ $filters['q']??'' }}"></div>
    <div class="col-auto"><select name="status" class="form-select" aria-label="Status pembayaran"><option value="">Semua status</option>
    @foreach($status as $k=>$label)<option value="{{ $k }}" @selected(($filters['status']??'')===$k)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-auto"><button class="btn btn-dark">Cari</button><a class="btn" href="{{ route('cashier.history') }}">Lihat semua</a></div>
</form>
@if(session('status'))<p class="alert alert-success">{{ session('status') }}</p>@endif
@if($errors->any())<p class="alert alert-danger">{{ $errors->first() }}</p>@endif
@forelse($payments as $p)
<article class="panel mb-2" data-payment="{{ $p->payment_status }}" data-order="{{ $p->order->client_order_id }}">
    <div class="row align-items-start gy-2">
        <div class="col-lg-4 col-sm-6">
            <div class="small text-secondary">{{ $p->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA · {{ $p->order->cashier->username }}</div>
            <h2 class="my-1">{{ $p->order->client_order_id }}</h2>
            <small class="text-break">{{ $p->transaction_code }}</small>
            <div class="mt-2">Pusat · <strong data-state="{{ $p->order->order_status }}">{{ $queue[$p->order->order_status] }}</strong></div>
        </div>
        <div class="col-lg-3 col-sm-6">
            @foreach($p->order->items as $item)<div>{{ $item->qty }} × {{ $item->menu_name_snapshot }}</div>@endforeach
        </div>
        <div class="col-lg-3 col-sm-6">
            {{ $p->payment_method==='cash'?'Tunai':'QRIS manual' }} · <strong>{{ $status[$p->payment_status] }}</strong>
            <div class="fs-4 fw-semibold">{{ $idr($p->amount) }}</div>
            @if($p->payment_method==='cash')Kembalian {{ $idr($p->change_amount) }}@endif
            @if($p->cancel_reason)<p class="text-danger text-break">{{ $p->cancel_reason }}</p>@endif
        </div>
        <div class="col-lg-2 col-sm-6">
            @if($p->payment_status==='paid')
                <a href="{{ route('receipts.show',$p->transaction_code) }}" class="btn btn-dark w-100">Lihat struk</a>
            @endif
            @if($p->payment_status==='pending')
                <form method="POST" action="{{ route('payments.confirm',$p->transaction_code) }}">
                    @csrf
                    <label class="small mb-2"><input type="checkbox" required> Dana sudah masuk</label>
                    <button class="btn btn-dark w-100">Konfirmasi QRIS</button>
                </form>
            @endif
            @if($p->payment_status!=='cancelled')
                <details class="mt-2">
                    <summary class="text-danger py-2">Batalkan</summary>
                    <form method="POST" action="{{ route('payments.cancel',$p->transaction_code) }}">
                        @csrf
                        <label>Alasan<textarea class="form-control" name="reason" maxlength="255" required></textarea></label>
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
