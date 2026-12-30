@extends('layouts.app')
@section('title','Struk · Kanovi')
@push('styles')
<style>
.receipt-shell{max-width:390px;margin:auto}
.receipt{background:white;padding:24px;box-shadow:0 2px 8px #20362710;font:15px/1.45 ui-monospace,monospace;overflow-wrap:anywhere}
.receipt hr{border-top:1px dashed;opacity:.65}
.receipt .wordmark{color:#163d32;margin:0}
@media print{
    @page{margin:3mm}
    .receipt-shell{width:100%;max-width:72mm}
    .receipt{box-shadow:none;padding:0;color:#000;font-size:10pt}
    .receipt .wordmark,.receipt .wordmark span{color:#000}
}
</style>
@endpush
@section('content')
@php
    $r=$receipt;
    $idr=fn($n)=>'Rp '.number_format($n,0,',','.');
@endphp
<div class="receipt-shell">
    <article class="receipt">
        <div class="text-center">
            <h1 class="wordmark">kanovi<span>.</span></h1>
            <div class="mt-2">Restart · {{ \Carbon\Carbon::parse($r['confirmed_at'])->format('d/m/Y H:i') }} WITA</div>
            <div>Kasir {{ $r['cashier'] }}</div>
        </div>
        <hr>
        <strong>{{ $r['order_code'] }}</strong><div>{{ $r['transaction_code'] }}</div>
        <hr>
        @foreach($r['items'] as $item)
            <div>{{ $item['name'] }}</div>
            <div class="d-flex justify-content-between gap-1 mb-2">
                <span>{{ $item['qty'] }} × {{ $idr($item['unit_price']) }}</span><span>{{ $idr($item['subtotal']) }}</span>
            </div>
        @endforeach
        <hr>
        <strong class="d-flex justify-content-between"><span>Total</span><span>{{ $idr($r['total_amount']) }}</span></strong>
        @if($r['payment_method']==='cash')
            <div>Lunas · Tunai</div>
            @if($r['cash_received'] !== null)
                <div class="d-flex justify-content-between"><span>Diterima</span><span>{{ $idr($r['cash_received']) }}</span></div>
            @endif
            @if($r['change_amount'] !== null)
                <div class="d-flex justify-content-between"><span>Kembali</span><span>{{ $idr($r['change_amount']) }}</span></div>
            @endif
        @else
            <div>Lunas · QRIS manual</div>
        @endif
        <hr><div class="text-center">Terima kasih!<br>Ambil pesanan di Pusat.</div>
    </article>
    <div class="no-print mt-3">
        @if(auth()->user()->role==='kasir')
            <div class="d-flex gap-2">
                <button id="print" class="btn btn-dark flex-fill">Cetak struk</button>
                <button id="reprint" class="btn btn-outline-dark flex-fill">Cetak ulang</button>
            </div>
            <p id="print-status" class="small mt-3" role="status">Pilih printer yang terhubung pada dialog cetak. Bila printer Bluetooth tidak muncul, periksa sambungan dan layanan cetak tablet.</p>
            <a class="btn btn-light w-100" href="{{ route('cashier.history') }}">Kembali ke riwayat</a>
        @else
            <a class="btn btn-light w-100" href="{{ route('owner.index') }}">Kembali ke laporan</a>
        @endif
    </div>
</div>
@endsection
@push('scripts')
@if(auth()->user()->role==='kasir')
<script>
const statusText = document.getElementById('print-status');
async function printReceipt(repeat) {
    const buttons = document.querySelectorAll('#print,#reprint');
    buttons.forEach(b => b.disabled=true);
    try {
        const url = repeat ? @json(route('receipts.reprint',$r['transaction_code'])) : @json(route('receipts.data',$r['transaction_code']));
        const res = await fetch(url,{method:repeat?'POST':'GET',cache:'no-store',
            headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}});
        if (!res.ok) {
            statusText.textContent = 'Status pembayaran tidak dapat diverifikasi. Periksa Riwayat sebelum mencetak.';
            return;
        }
        statusText.textContent = 'Periksa hasil cetak. Jika kertas tidak keluar, sambungkan kembali printer dan pilih Cetak ulang. Struk ini tetap tersedia.';
        window.print();
    } catch {
        statusText.textContent = 'Cetak gagal. Periksa koneksi lalu pilih Cetak ulang. Struk digital tetap tersedia.';
    } finally {
        buttons.forEach(b => b.disabled=false);
    }
}
document.getElementById('print').onclick = () => printReceipt(false);
document.getElementById('reprint').onclick = () => printReceipt(true);
</script>
@endif
@endpush
