@extends('layouts.app')
@section('title','Laporan harian · Kanovi')
@section('content')
@php
    $dates = $summary['period'];
    $money = fn($n) => 'Rp '.number_format($n,0,',','.');
    $methods = ['cash'=>'Tunai','qris_manual'=>'QRIS manual'];
    $statuses = ['paid'=>'Lunas','pending'=>'Menunggu','cancelled'=>'Batal'];
    $low = $stock->where('alert_active', true);
    $total = $summary['grand_total_paid'];
    $condBadge = ['safe'=>'k-badge-ok','below_threshold'=>'k-badge-danger','at_threshold'=>'k-badge-warn'];
    $condLabel = ['safe'=>'Aman','below_threshold'=>'Di bawah batas','at_threshold'=>'Tepat di batas'];
    $payBadge = ['paid'=>'k-badge-ok','pending'=>'k-badge-warn','cancelled'=>'k-badge-danger'];
@endphp
<header class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <h1 class="mb-0">Laporan penjualan</h1>
    <form class="d-flex align-items-end flex-wrap gap-2">
        <label class="small fw-semibold">Mulai<input class="form-control mt-1" type="date" name="from" value="{{ $dates['from'] }}" required></label>
        <label class="small fw-semibold">Sampai<input class="form-control mt-1" type="date" name="to" value="{{ $dates['to'] }}" required></label>
        <button class="btn btn-dark px-4">Terapkan</button>
        <a class="btn btn-light" href="{{ route('owner.index') }}">Hari ini</a>
    </form>
</header>
@if(session('status'))<p class="alert alert-success">{{ session('status') }}</p>@endif
@if($errors->any())<p class="alert alert-danger">{{ $errors->first() }}</p>@endif

<div class="row g-0 mb-3 bg-white border rounded-4 overflow-hidden">
    <section class="col-lg-4 p-4 text-white" style="background:var(--forest);">
        <div class="eyebrow" style="color:#a7f3d0;">Penjualan bersih</div>
        <div class="display-6 fw-bold my-2">{{ $money($total['amount']) }}</div>
        <div class="small" style="color:#d1fae5;">{{ $total['count'] }} transaksi lunas</div>
    </section>
    <div class="col-lg-8 table-responsive p-2">
        <table class="table text-end align-middle mb-0 text-nowrap">
            <thead><tr><th class="text-start">Metode</th>@foreach($statuses as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
            @foreach($methods as $method=>$name)
            <tr>
                <th class="text-start">{{ $name }}</th>
                @foreach($statuses as $status=>$label)
                <td>
                    <a class="link-dark fw-bold text-decoration-none" href="{{ route('owner.index',$dates+compact('method','status')) }}#riwayat">
                        {{ $money($summary['by_method'][$method][$status.'_total']) }}
                    </a>
                    <small class="d-block text-secondary">{{ $summary['by_method'][$method][$status.'_count'] }} transaksi</small>
                </td>
                @endforeach
            </tr>
            @endforeach
        </table>
    </div>
</div>

<section class="panel py-2 px-3 mb-4 d-flex align-items-center gap-2 flex-wrap" style="{{ $low->count() ? 'background:var(--danger-bg);border-color:#fca5a5;' : '' }}">
    <span class="k-badge {{ $low->count() ? 'k-badge-danger' : 'k-badge-ok' }}">Stok saat ini</span>
    <span id="stock-now" class="small fw-semibold" role="status">Memeriksa saldo…</span>
    <button type="button" class="btn btn-light btn-sm ms-auto" onclick="location.reload()">Perbarui laporan</button>
</section>
@push('scripts')
<script>
async function currentStock() {
    const target = document.getElementById('stock-now');
    try {
        const res = await fetch(@json(route('owner.alerts')),{headers:{Accept:'application/json'},cache:'no-store'});
        if (!res.ok) throw Error();
        const {data} = await res.json();
        target.textContent = data.length ? data.map(row => row.name + ' · ' + row.current_stock + ' / ' + row.min_threshold + ' ' + row.unit).join('   •   ') : 'Semua bahan di atas batas minimum.';
        target.classList.toggle('text-danger', data.length > 0);
    } catch {
        target.textContent = 'Saldo terkini belum tersedia. Periksa koneksi atau masuk kembali.';
    }
    setTimeout(currentStock, 5000);
}
currentStock();
</script>
@endpush

<section id="stok" class="panel mb-4">
    <div class="d-flex flex-wrap align-items-baseline gap-3 mb-2">
        <h2 class="m-0">Persediaan akhir periode</h2>
        <a href="#riwayat" class="ms-auto small fw-semibold text-decoration-none">Riwayat pembayaran ↓</a>
    </div>
    @if($low->count())
        <p class="text-danger small fw-semibold mb-3">{{ $low->count() }} bahan perlu diisi ulang · {{ $low->pluck('name')->join(', ') }}</p>
    @endif
    <div class="table-responsive">
        <table class="table text-end align-middle text-nowrap mb-0">
            <thead><tr><th class="text-start">Bahan</th><th>Awal</th><th>Terpakai</th><th>Koreksi</th><th>Penyesuaian</th><th>Akhir</th><th>Minimum</th><th>Status</th></tr></thead>
            @foreach($stock as $s)
            <tr>
                <th class="text-start">
                    <a class="link-dark text-decoration-none" href="{{ route('owner.index',$dates+['bahan'=>$s['ingredient_code']]) }}#mutasi">{{ $s['name'] }}</a>
                    <small class="text-secondary">{{ $s['unit'] }}</small>
                </th>
                @foreach(['opening','usage','correction','adjustment','closing','min_threshold'] as $k)
                    <td @class(['fw-bold'=>$k==='closing'])>{{ $s[$k] }}</td>
                @endforeach
                <td><span class="k-badge {{ $condBadge[$s['condition']] }}">{{ $condLabel[$s['condition']] }}</span></td>
            </tr>
            @endforeach
        </table>
    </div>
</section>

@if($selected)
<section id="mutasi" class="panel mb-4" style="border-color:var(--amber);">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="m-0">Mutasi {{ $selected['name'] }} ({{ $selected['unit'] }})</h2>
        <span class="k-badge {{ $condBadge[$selected['condition']] }}">{{ $condLabel[$selected['condition']] }}</span>
    </div>
    <details class="mb-3 p-3 rounded-3" style="background:var(--paper);border:1px solid var(--line);" open>
        <summary class="fw-bold small">Ubah batas minimum {{ $selected['name'] }}</summary>
        <form class="d-flex align-items-end flex-wrap gap-2 mt-2" method="POST" action="{{ route('owner.threshold',$selected['ingredient_code']) }}">
            @csrf @method('PATCH')
            <label class="small fw-semibold">Batas ({{ $selected['unit'] }})<input class="form-control mt-1" name="min_threshold" type="number" step="0.01" min="0" value="{{ $selected['min_threshold'] }}" required></label>
            <button class="btn btn-dark px-4">Simpan batas</button>
        </form>
    </details>
    <div class="table-responsive"><table class="table text-nowrap text-end mb-0">
        <thead><tr><th class="text-start">Waktu WITA</th><th>Transaksi / Pesanan</th><th>Jenis</th><th>Sebelum</th><th>Perubahan</th><th>Sesudah</th></tr></thead>
        @forelse($mutations as $m)
        <tr>
            <td class="text-start">{{ $m->created_at->timezone('Asia/Makassar')->format('d/m H:i') }}</td>
            <td class="fw-semibold">{{ $m->payment?->transaction_code ?? $m->mutation_key }} {{ $m->payment?->order->client_order_id }}</td>
            <td><span class="k-badge {{ $m->mutation_type==='cancel_correction'?'k-badge-ok':'k-badge-neutral' }}">{{ ['usage'=>'Pemakaian','cancel_correction'=>'Koreksi batal','adjustment'=>'Penyesuaian'][$m->mutation_type] }}</span></td>
            <td>{{ $m->balance_before }}</td>
            <td class="fw-bold {{ $m->delta > 0 ? 'text-success' : 'text-danger' }}">{{ $m->delta }}</td>
            <td class="fw-bold">{{ $m->balance_after }}</td>
        </tr>
        @empty<tr><td colspan="6" class="text-center text-secondary">Tidak ada mutasi pada periode ini.</td></tr>@endforelse
    </table></div>
    <div class="mt-3">{{ $mutations->links('pagination::bootstrap-5') }}</div>
</section>
@endif

<section id="riwayat" class="panel">
    <h2 class="mb-2">Riwayat pembayaran</h2>
    @if(isset($filters['method']))
        <p class="small">{{ $methods[$filters['method']] }} · {{ $statuses[$filters['status']] ?? 'Semua' }} · <a href="{{ route('owner.index',$dates) }}#riwayat">Lihat semua</a></p>
    @endif
    <div class="table-responsive"><table class="table text-nowrap align-middle mb-0">
        <thead><tr><th>Waktu</th><th>Transaksi / Pesanan</th><th>Metode</th><th>Status</th><th class="text-end">Nominal</th></tr></thead>
        @forelse($payments as $p)
        <tr>
            <td>{{ \Carbon\Carbon::parse($p->event_time)->timezone('Asia/Makassar')->format('d/m H:i') }}</td>
            <td><details><summary class="fw-semibold">{{ $p->transaction_code }} / {{ $p->order->client_order_id }}</summary>
                <div class="small mt-1">
                    @if($p->payment_status==='paid')<a href="{{ route('receipts.show',$p->transaction_code) }}">Lihat struk</a>@endif
                    @if($p->cancel_reason)<div class="text-danger">{{ $p->cancel_reason }}</div>@endif
                    @forelse($p->stockMutations as $m)
                        <div><a href="{{ route('owner.index',$dates+['bahan'=>$m->ingredient->code]) }}#mutasi">{{ $m->ingredient->name }}</a> {{ $m->delta }} {{ $m->ingredient->unit }}</div>
                    @empty Belum ada mutasi @endforelse
                </div>
            </details></td>
            <td>{{ $methods[$p->payment_method] }}</td>
            <td><span class="k-badge {{ $payBadge[$p->payment_status] }}">{{ $statuses[$p->payment_status] }}</span></td>
            <td class="text-end fw-bold">{{ $money($p->amount) }}</td>
        </tr>
        @empty<tr><td colspan="5" class="text-center text-secondary">Belum ada transaksi pada periode ini.</td></tr>@endforelse
    </table></div>
    <div class="mt-3">{{ $payments->links('pagination::bootstrap-5') }}</div>
</section>
@endsection
