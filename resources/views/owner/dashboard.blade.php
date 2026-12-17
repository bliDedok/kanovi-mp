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
@endphp
<header class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <h1 class="mb-0">Laporan penjualan</h1>
    <form class="d-flex align-items-end flex-wrap gap-2">
        <label>Mulai<input class="form-control" type="date" name="from" value="{{ $dates['from'] }}" required></label>
        <label>Sampai<input class="form-control" type="date" name="to" value="{{ $dates['to'] }}" required></label>
        <button class="btn btn-dark">Terapkan</button><a class="btn btn-light" href="{{ route('owner.index') }}">Hari ini</a>
    </form>
</header>
@if(session('status'))<p class="alert alert-success">{{ session('status') }}</p>@endif
@if($errors->any())<p class="alert alert-danger">{{ $errors->first() }}</p>@endif
<div class="row g-0 mb-4 bg-white border rounded-3 overflow-hidden">
    <section class="col-lg-4 p-4 text-white" style="background:#204a3c">
        Penjualan bersih
        <div class="display-6 fw-semibold my-2">{{ $money($total['amount']) }}</div>
        {{ $total['count'] }} transaksi lunas
    </section>
    <div class="col-lg-8 table-responsive p-2">
        <table class="table text-end align-middle mb-0 text-nowrap">
            <thead><tr><th class="text-start">Metode</th>@foreach($statuses as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
            @foreach($methods as $method=>$name)
            <tr><th class="text-start">{{ $name }}</th>
                @foreach($statuses as $status=>$label)
                <td><a class="link-dark" href="{{ route('owner.index',$dates+compact('method','status')) }}#riwayat">
                    {{ $money($summary['by_method'][$method][$status.'_total']) }}</a>
                    <small class="d-block text-secondary">{{ $summary['by_method'][$method][$status.'_count'] }} transaksi</small></td>
                @endforeach
            </tr>
            @endforeach
        </table>
    </div>
</div>
<section class="mb-3 d-flex align-items-center gap-2 flex-wrap">
    <strong>Stok saat ini</strong>
    <span id="stock-now" class="small" role="status">Memeriksa saldo…</span>
    <button type="button" class="btn btn-light ms-auto" onclick="location.reload()">Perbarui laporan</button>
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
        target.classList.toggle('text-danger',data.length>0);
    } catch {
        target.textContent = 'Saldo terkini belum tersedia. Periksa koneksi atau masuk kembali.';
    }
    setTimeout(currentStock,5000);
}
currentStock();
</script>
@endpush
<section id="stok">
    <div class="d-flex flex-wrap align-items-baseline gap-3"><h2>Persediaan akhir periode</h2>
        <a href="#riwayat" class="ms-auto link-dark">Riwayat pembayaran ↓</a></div>
    @if($low->count())
        <p class="text-danger fw-semibold">{{ $low->count() }} bahan perlu diisi ulang · {{ $low->pluck('name')->join(', ') }}</p>
    @endif
    <div class="table-responsive bg-white border rounded-3 mb-4">
        <table class="table text-end align-middle text-nowrap mb-0">
            <thead><tr><th class="text-start">Bahan</th><th>Awal</th><th>Terpakai</th><th>Koreksi</th><th>Penyesuaian</th><th>Akhir</th><th>Minimum</th><th>Status</th></tr></thead>
            @foreach($stock as $s)
            <tr><th class="text-start"><a class="link-dark" href="{{ route('owner.index',$dates+['bahan'=>$s['ingredient_code']]) }}#mutasi">{{ $s['name'] }}</a> <small class="text-secondary">{{ $s['unit'] }}</small></th>
                @foreach(['opening','usage','correction','adjustment','closing','min_threshold'] as $k)
                <td @class(['fw-bold'=>$k==='closing'])>{{ $s[$k] }}</td>
                @endforeach
                <td @class(['text-danger fw-semibold'=>$s['alert_active']])>{{ ['safe'=>'Aman','below_threshold'=>'Di bawah batas','at_threshold'=>'Tepat di batas'][$s['condition']] }}</td>
            </tr>
            @endforeach
        </table>
    </div>
</section>
@if($selected)
<section id="mutasi">
    <details class="mb-3">
        <summary>Ubah batas minimum {{ $selected['name'] }}</summary>
        <form class="d-flex align-items-end gap-2 my-2" method="POST" action="{{ route('owner.threshold',$selected['ingredient_code']) }}">
            @csrf @method('PATCH')
            <label>Batas ({{ $selected['unit'] }})<input class="form-control" name="min_threshold" type="number" step="0.01" min="0" value="{{ $selected['min_threshold'] }}" required></label>
            <button class="btn btn-dark">Simpan batas</button>
        </form>
        <small>Batas baru berlaku untuk semua periode. Saldo tidak berubah.</small>
    </details>
    <h2>Mutasi {{ $selected['name'] }} ({{ $selected['unit'] }})</h2>
    <div class="table-responsive"><table class="table text-nowrap text-end">
        <thead><tr><th class="text-start">Waktu WITA</th><th>Transaksi / Pesanan</th><th>Jenis</th><th>Sebelum</th><th>Perubahan</th><th>Sesudah</th></tr></thead>
        @forelse($mutations as $m)
        <tr><td class="text-start">{{ $m->created_at->timezone('Asia/Makassar')->format('d/m H:i') }}</td>
            <td>{{ $m->payment?->transaction_code ?? $m->mutation_key }} {{ $m->payment?->order->client_order_id }}</td>
            <td>{{ ['usage'=>'Pemakaian','cancel_correction'=>'Koreksi batal','adjustment'=>'Penyesuaian'][$m->mutation_type] }}</td>
            <td>{{ $m->balance_before }}</td><td>{{ $m->delta }}</td><td>{{ $m->balance_after }}</td></tr>
        @empty<tr><td colspan="6">Tidak ada mutasi pada periode ini.</td></tr>@endforelse
    </table></div>
    {{ $mutations->links('pagination::bootstrap-5') }}
</section>
@endif
<section id="riwayat">
    <h2>Riwayat pembayaran</h2>
    <p>Status terakhir dihitung pada tanggal konfirmasi, pembatalan, atau pembuatan jika masih menunggu. Semua waktu dalam WITA.</p>
    @if(isset($filters['method']))
        <p>{{ $methods[$filters['method']] }} · {{ $statuses[$filters['status']] ?? 'Semua' }} · <a href="{{ route('owner.index',$dates) }}#riwayat">Lihat semua</a></p>
    @endif
    <div class="table-responsive"><table class="table text-nowrap align-middle">
        <thead><tr><th>Waktu</th><th>Transaksi / Pesanan</th><th>Metode</th><th>Status</th><th class="text-end">Nominal</th></tr></thead>
        @forelse($payments as $p)
        <tr><td>{{ \Carbon\Carbon::parse($p->event_time)->timezone('Asia/Makassar')->format('d/m H:i') }}</td>
            <td><details><summary>{{ $p->transaction_code }} / {{ $p->order->client_order_id }}</summary>
                @if($p->payment_status==='paid')<a href="{{ route('receipts.show',$p->transaction_code) }}">Lihat struk</a>@endif
                @if($p->cancel_reason)<div>{{ $p->cancel_reason }}</div>@endif
                @forelse($p->stockMutations as $m)
                <div><a href="{{ route('owner.index',$dates+['bahan'=>$m->ingredient->code]) }}#mutasi">{{ $m->ingredient->name }}</a> {{ $m->delta }} {{ $m->ingredient->unit }}</div>
                @empty Belum ada mutasi @endforelse
            </details></td>
            <td>{{ $methods[$p->payment_method] }}</td><td>{{ $statuses[$p->payment_status] }}</td><td class="text-end">{{ $money($p->amount) }}</td></tr>
        @empty<tr><td colspan="5">Belum ada transaksi pada periode ini.</td></tr>@endforelse
    </table></div>
    {{ $payments->links('pagination::bootstrap-5') }}
</section>
@endsection
