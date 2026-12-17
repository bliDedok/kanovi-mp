@extends('layouts.app')
@section('title','Antrean Pusat · Kanovi')
@push('styles')
<style>
.tickets{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(300px,100%),1fr));gap:16px}
.ticket{display:flex;flex-direction:column;border-top:6px solid #b57532;min-height:260px}
.ticket[data-state=in_progress]{border-color:#467394}
.ticket[data-state=ready]{border-color:#24754e;background:#eff6ec}
.ticket[data-state=cancelled]{border-color:#b9442d;background:#ffefea}
.ticket ul{font-size:1.1rem;border-block:1px dashed var(--line);padding:14px 0}
.ticket li+li{margin-top:8px}
.ticket button{min-height:52px}
</style>
@endpush
@section('content')
<header class="d-flex flex-wrap justify-content-between mb-3 gap-2">
    <h1>Antrean Pusat</h1>
    <a class="btn btn-outline-dark" href="{{ route('barista.index') }}">Muat ulang</a>
</header>
@include('components.sync')
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
<div id="board">
    <div class="categories mb-3">
        @foreach(['active'=>'Perlu dibuat']+$labels+['all'=>'Semua'] as $key=>$name)
        <button type="button" class="btn btn-light" data-filter="{{ $key }}">{{ $name }} · {{ match($key){'active'=>$orders->whereIn('order_status',['received','in_progress'])->count(),'all'=>$orders->count(),default=>$orders->where('order_status',$key)->count()} }}</button>
        @endforeach
    </div>
    <div class="tickets">
    @foreach($orders as $order)
        <article class="panel ticket" data-order="{{ $order->client_order_id }}" data-state="{{ $order->order_status }}">
            <div class="d-flex justify-content-between align-items-center small"><strong>{{ $labels[$order->order_status] }}</strong>
                {{ $order->queued_at?->timezone('Asia/Makassar')->format('H:i') }} WITA</div>
            <h2 class="mt-3 mb-1 text-break">{{ $order->client_order_id }}</h2>
            <div class="eyebrow">{{ $order->location->code }}</div>
            <ul class="list-unstyled my-3">
                @foreach($order->items as $item)
                <li><strong class="me-2">{{ $item->qty }}×</strong>{{ $item->menu_name_snapshot }}</li>
                @endforeach
            </ul>
            @if(isset($next[$order->order_status]))
            <form class="mt-auto" method="POST" action="{{ route('queue.update',$order->client_order_id) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="order_status" value="{{ $next[$order->order_status] }}">
                <button class="btn btn-dark w-100">{{ $order->order_status==='received'?'Mulai proses':'Tandai siap diambil' }}</button>
            </form>
            @elseif($order->order_status==='cancelled')
                <strong class="mt-auto text-danger">Dibatalkan {{ $order->cancelled_at?->timezone('Asia/Makassar')->format('H:i') }} · Jangan dibuat</strong>
            @else
                <strong class="mt-auto">Siap sejak {{ $order->ready_at?->timezone('Asia/Makassar')->format('H:i') }}</strong>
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
board.onclick = e => {
    if(e.target.dataset.filter) showTickets(e.target.dataset.filter);
};
showTickets(sessionStorage.getItem('kanovi:filter') || 'active');
</script>
@endpush
