@extends('layouts.app')
@section('title','Antrean Pusat · Kanovi')
@push('styles')
<style>
.tickets { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(320px, 100%), 1fr)); gap: 18px; }
.ticket { display: flex; flex-direction: column; border-top: 7px solid var(--warn-solid); min-height: 270px; }
.ticket[data-state=in_progress] { border-top-color: var(--info-solid); }
.ticket[data-state=ready] { border-top-color: var(--ok-solid); background: #f0fdf4; }
.ticket[data-state=cancelled] { border-top-color: var(--danger-solid); background: #fef2f2; }
.ticket ul { font-size: 1.08rem; border-block: 1px dashed var(--line-strong); padding: 14px 0; }
.ticket li + li { margin-top: 8px; }
.ticket button { min-height: 52px; }
</style>
@endpush
@section('content')
@php
    $stateBadge = ['received'=>'k-badge-warn','in_progress'=>'k-badge-info','ready'=>'k-badge-ok','cancelled'=>'k-badge-danger'];
@endphp
<header class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="m-0">Antrean Pusat</h1>
    <a class="btn btn-light px-4" href="{{ route('barista.index') }}">Muat ulang</a>
</header>
@include('components.sync')
@if(session('status'))<p class="alert alert-success" role="status">{{ session('status') }}</p>@endif
<div id="board">
    <div class="categories mb-3">
        @foreach(['active'=>'Perlu dibuat']+$labels+['all'=>'Semua'] as $key=>$name)
            <button type="button" class="btn btn-light" data-filter="{{ $key }}">
                {{ $name }} · {{ match($key){'active'=>$orders->whereIn('order_status',['received','in_progress'])->count(),'all'=>$orders->count(),default=>$orders->where('order_status',$key)->count()} }}
            </button>
        @endforeach
    </div>
    <div class="tickets">
    @foreach($orders as $order)
        <article class="panel ticket" data-order="{{ $order->client_order_id }}" data-state="{{ $order->order_status }}">
            <div class="d-flex justify-content-between align-items-center small">
                <span class="k-badge {{ $stateBadge[$order->order_status] ?? 'k-badge-neutral' }}">{{ $labels[$order->order_status] }}</span>
                <span class="fw-semibold text-secondary">{{ $order->queued_at?->timezone('Asia/Makassar')->format('H:i') }} WITA</span>
            </div>
            <h2 class="mt-3 mb-1 fs-4 text-break">{{ $order->client_order_id }}</h2>
            <div class="eyebrow">Asal: {{ $order->location->code }}</div>
            <ul class="list-unstyled my-3">
                @foreach($order->items as $item)
                    <li class="fw-bold"><span class="me-2">{{ $item->qty }}×</span>{{ $item->menu_name_snapshot }}</li>
                @endforeach
            </ul>
            @if(isset($next[$order->order_status]))
                <form class="mt-auto" method="POST" action="{{ route('queue.update',$order->client_order_id) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="order_status" value="{{ $next[$order->order_status] }}">
                    <button class="btn {{ $order->order_status==='received'?'btn-dark':'btn-success' }} w-100">
                        {{ $order->order_status==='received'?'Mulai proses':'Tandai siap diambil' }}
                    </button>
                </form>
            @elseif($order->order_status==='cancelled')
                <div class="mt-auto k-badge k-badge-danger w-100 py-2">Dibatalkan {{ $order->cancelled_at?->timezone('Asia/Makassar')->format('H:i') }} · Jangan dibuat</div>
            @else
                <div class="mt-auto k-badge k-badge-ok w-100 py-2">Siap sejak {{ $order->ready_at?->timezone('Asia/Makassar')->format('H:i') }} WITA</div>
            @endif
        </article>
    @endforeach
    </div>
    <div id="no-tickets" class="panel text-center py-5" hidden>Tidak ada pesanan dalam antrean ini.</div>
</div>
@endsection
@push('scripts')
<script>
const board = document.querySelector('#board');
function showTickets(key) {
    let count = 0;
    board.querySelectorAll('[data-filter]').forEach(el => {
        el.className = el.dataset.filter===key?'btn btn-dark':'btn btn-light';
        el.setAttribute('aria-pressed', String(el.dataset.filter===key));
    });
    board.querySelectorAll('.ticket').forEach(el => {
        el.hidden = !(key==='all' || key===el.dataset.state || key==='active' && ['received','in_progress'].includes(el.dataset.state));
        if(!el.hidden) count++;
    });
    board.querySelector('#no-tickets').hidden = count > 0;
    sessionStorage.setItem('kanovi:filter',key);
}
board.onclick = e => { if(e.target.dataset.filter) showTickets(e.target.dataset.filter); };
showTickets(sessionStorage.getItem('kanovi:filter') || 'active');
</script>
@endpush
