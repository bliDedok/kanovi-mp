@extends('layouts.app')
@section('title','Struk · Kanovi')
@push('styles')
<style>
.dual-receipt { max-width: 820px; margin: auto; display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
.receipt { background: #ffffff; padding: 24px; border: 1.5px dashed var(--line-strong); border-radius: 12px; font: 14px/1.45 ui-monospace, monospace; overflow-wrap: anywhere; color: #1c1512; }
.receipt hr { border-top: 1px dashed #9c8f87; opacity: 1; }
.receipt-head-bar { background: var(--espresso); color: #ffffff; padding: 10px 14px; border-radius: 10px; font-size: 0.78rem; font-weight: 700; text-align: center; letter-spacing: 0.04em; margin-bottom: 10px; }
.receipt-head-bar.kitchen { background: var(--amber); }
.bill-holder-zone { border: 1px solid var(--line-strong); background: var(--paper); border-radius: 6px; padding: 6px; text-align: center; font-size: 11px; font-weight: 700; color: var(--muted); margin-bottom: 12px; }
.kitchen-ord-box { background: #1c1512; color: #ffffff; border-radius: 8px; padding: 12px; text-align: center; margin-bottom: 12px; }
.kitchen-ord-box .ord-num { font-size: 2rem; font-weight: 800; line-height: 1.1; }
.kitchen-item { display: flex; align-items: flex-start; gap: 10px; padding: 8px 0; border-bottom: 1px dashed var(--line-strong); font-size: 1.05rem; font-weight: 800; }
.kitchen-qty { background: #1c1512; color: #ffffff; padding: 2px 8px; border-radius: 6px; min-width: 36px; text-align: center; }
@media (max-width: 760px) { .dual-receipt { grid-template-columns: 1fr; max-width: 400px; } }
@media print {
    @page { margin: 3mm; }
    .dual-receipt { display: block; max-width: 72mm; }
    .receipt { border: 0; padding: 0; color: #000; font-size: 10pt; }
    body.print-cashier-only .slip-kitchen { display: none !important; }
    body.print-kitchen-only .slip-cashier { display: none !important; }
}
</style>
@endpush
@section('content')
@php
    $r = $receipt;
    $idr = fn($n) => 'Rp '.number_format($n,0,',','.');
@endphp
<div class="dual-receipt">
    {{-- PRINTER #1: STRUK KASIR / PELANGGAN --}}
    <div class="slip-cashier">
        <div class="receipt-head-bar no-print">PRINTER #1 · KASIR (BUKTI &amp; CEK ORDER)</div>
        <article class="receipt">
            <div class="text-center">
                <div class="fw-bold fs-5">CAFE KANOVI · RESTART</div>
                <div class="small">STRUK KASIR / PELANGGAN</div>
                <div class="small mt-1">{{ \Carbon\Carbon::parse($r['confirmed_at'])->format('d/m/Y H:i') }} WITA</div>
                <div class="small">Kasir {{ $r['cashier'] }}</div>
            </div>
            <hr>
            <div class="d-flex justify-content-between"><span>No. Order</span><strong>{{ $r['order_code'] }}</strong></div>
            <div class="d-flex justify-content-between"><span>ID Transaksi</span><span>{{ $r['transaction_code'] }}</span></div>
            <div class="d-flex justify-content-between" id="c-cust-row" hidden><span>Customer</span><strong id="c-cust-val"></strong></div>
            <hr>
            @foreach($r['items'] as $item)
                <div class="fw-bold">{{ $item['name'] }}</div>
                <div class="d-flex justify-content-between gap-1 mb-2">
                    <span>{{ $item['qty'] }} × {{ $idr($item['unit_price']) }}</span><span>{{ $idr($item['subtotal']) }}</span>
                </div>
            @endforeach
            <hr>
            <strong class="d-flex justify-content-between fs-6"><span>Total</span><span>{{ $idr($r['total_amount']) }}</span></strong>
            @if($r['payment_method']==='cash')
                <div class="d-flex justify-content-between"><span>Tunai</span><span>{{ $idr($r['cash_received']) }}</span></div>
                <div class="d-flex justify-content-between"><span>Kembali</span><span>{{ $idr($r['change_amount']) }}</span></div>
            @else
                <div>Lunas · QRIS manual</div>
            @endif
            <hr><div class="text-center small">Terima kasih!<br>Ambil pesanan di Pusat.</div>
        </article>
    </div>

    {{-- PRINTER #2: STRUK ORDER KITCHEN (BILL HOLDER) --}}
    <div class="slip-kitchen">
        <div class="receipt-head-bar kitchen no-print">PRINTER #2 · KITCHEN (BILL HOLDER)</div>
        <article class="receipt">
            <div class="bill-holder-zone">▲ AREA JEPIT BILL HOLDER (12mm) ▲</div>
            <div class="text-center fw-bold small mb-2" id="kitchen-reprint-tag" hidden>[CETAK ULANG]</div>
            <div class="kitchen-ord-box">
                <div class="small" style="opacity:.8;">ORDER KITCHEN · LOC-RESTART</div>
                <div class="ord-num">{{ $r['order_code'] }}</div>
            </div>
            <div class="p-2 rounded border border-dark mb-3 d-flex justify-content-between align-items-center" style="background:var(--surface-muted);">
                <div>
                    <div style="font-size:10px;font-weight:700;">CUSTOMER</div>
                    <strong class="fs-6" id="k-cust-val">Walk-in</strong>
                </div>
                <div class="text-end">
                    <span class="badge text-bg-dark d-block mb-1" id="k-srv-val">TAKE AWAY</span>
                    <span class="small fw-bold">{{ \Carbon\Carbon::parse($r['confirmed_at'])->format('H:i') }} WITA</span>
                </div>
            </div>
            <div class="small fw-bold mb-1">ORDERAN</div>
            @foreach($r['items'] as $item)
                <div class="kitchen-item">
                    <span class="kitchen-qty">{{ $item['qty'] }}×</span>
                    <div>
                        <div>{{ strtoupper($item['name']) }}</div>
                        <div class="small fw-normal" data-kitchen-note="{{ $item['menu_code'] ?? '' }}" hidden></div>
                    </div>
                </div>
            @endforeach
            <div class="fw-bold mt-3">TOTAL ITEM: {{ collect($r['items'])->sum('qty') }} PORSI</div>
            <div class="border border-dark rounded p-2 text-center small fw-bold mt-2">[ ] SEDANG DIBUAT &nbsp;&nbsp; [ ] SIAP DIAMBIL</div>
        </article>
    </div>
</div>

<div class="no-print mt-4" style="max-width:820px;margin:auto;">
    @if(auth()->user()->role==='kasir')
        <div class="d-flex gap-2 flex-wrap">
            <button id="print" class="btn btn-dark flex-fill">Cetak struk kasir</button>
            <button id="print-kitchen" class="btn btn-espresso flex-fill">Cetak order kitchen</button>
            <button id="reprint" class="btn btn-light flex-fill">Cetak ulang</button>
        </div>
        <p id="print-status" class="small text-secondary mt-3" role="status">Pilih printer Kasir atau Kitchen pada dialog cetak.</p>
        <a class="btn btn-light w-100" href="{{ route('cashier.history') }}">Kembali ke riwayat</a>
    @else
        <a class="btn btn-light w-100" href="{{ route('owner.index') }}">Kembali ke laporan</a>
    @endif
</div>
@endsection
@push('scripts')
<script>
// Muat nama customer, tipe layanan, & catatan item dari sesi lokal bila tersedia
try {
    const slip = JSON.parse(sessionStorage.getItem('kanovi:slip:' + @json($r['transaction_code'])) || 'null');
    if (slip) {
        if (slip.customer) {
            document.getElementById('c-cust-row').hidden = false;
            document.getElementById('c-cust-val').textContent = slip.customer;
            document.getElementById('k-cust-val').textContent = slip.customer;
        }
        if (slip.service_type) {
            document.getElementById('k-srv-val').textContent = slip.service_type.toUpperCase();
        }
        if (slip.notes) {
            Object.entries(slip.notes).forEach(([code, note]) => {
                const el = document.querySelector(`[data-kitchen-note="${code}"]`);
                if (el && note) { el.hidden = false; el.textContent = 'Catatan: ' + note; }
            });
        }
    }
} catch {}
</script>
@if(auth()->user()->role==='kasir')
<script>
const statusText = document.getElementById('print-status');
async function printReceipt(repeat, mode) {
    const buttons = document.querySelectorAll('#print,#print-kitchen,#reprint');
    buttons.forEach(b => b.disabled = true);
    document.body.classList.remove('print-cashier-only', 'print-kitchen-only');
    if (mode === 'cashier') document.body.classList.add('print-cashier-only');
    if (mode === 'kitchen') document.body.classList.add('print-kitchen-only');
    document.getElementById('kitchen-reprint-tag').hidden = !repeat;
    try {
        const url = repeat ? @json(route('receipts.reprint',$r['transaction_code'])) : @json(route('receipts.data',$r['transaction_code']));
        const res = await fetch(url, {
            method: repeat ? 'POST' : 'GET',
            cache: 'no-store',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
        });
        if (!res.ok) {
            statusText.textContent = 'Status pembayaran tidak dapat diverifikasi. Periksa Riwayat sebelum mencetak.';
            return;
        }
        statusText.textContent = 'Periksa hasil cetak. Struk digital tetap tersedia.';
        window.print();
    } catch {
        statusText.textContent = 'Cetak gagal. Periksa koneksi lalu pilih Cetak ulang.';
    } finally {
        buttons.forEach(b => b.disabled = false);
    }
}
document.getElementById('print').onclick = () => printReceipt(false, 'cashier');
document.getElementById('print-kitchen').onclick = () => printReceipt(false, 'kitchen');
document.getElementById('reprint').onclick = () => printReceipt(true, 'all');
</script>
@endif
@endpush
