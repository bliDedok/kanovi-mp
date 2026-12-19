@extends('layouts.app')
@section('title','Kasir Restart · Kanovi')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="pos-stepper" aria-label="Tahap transaksi kasir">
        <span class="pos-step-pill is-active" id="step-pill-1">1. Pilih Order</span>
        <span class="text-secondary">→</span>
        <span class="pos-step-pill" id="step-pill-2">2. Pembayaran</span>
        <span class="text-secondary">→</span>
        <span class="pos-step-pill" id="step-pill-3">3. Tercatat</span>
    </div>
    <button type="button" class="btn btn-light btn-sm px-3" id="btn-back-step1" hidden>← Ubah Order</button>
</div>

<form id="sale" method="POST" action="{{ route('cashier.orders.store') }}" data-history="{{ route('cashier.history') }}" data-receipt-base="{{ url('/receipts') }}" data-account="{{ auth()->id() }}">
    @csrf
    <noscript>Aktifkan JavaScript untuk membuat pesanan.</noscript>
    <fieldset id="controls">

        {{-- ==================== STEP 1: PILIH ORDER (LOYVERSE, TANPA GAMBAR) ==================== --}}
        <div id="pos-step-1" class="workspace">
            <section>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="categories">
                        @foreach(collect(['Semua'])->merge($categories) as $category)
                            <button type="button" class="btn {{ ($selectedCategory?:'Semua')===$category?'btn-dark':'btn-light' }}" data-category="{{ $category }}">{{ $category }}</button>
                        @endforeach
                    </div>
                    <input type="search" class="form-control" style="max-width:300px;" id="search" placeholder="Cari menu..." value="{{ $search }}" aria-label="Cari menu">
                </div>

                <div class="shelf">
                    @foreach($menus as $m)
                        <button type="button" class="product" data-code="{{ $m['code'] }}" data-name="{{ $m['name'] }}" data-group="{{ $m['category'] }}" data-price="{{ $m['price'] }}" @disabled(!$m['effectively_available'])>
                            <span class="product-top">
                                <span class="product-code">{{ $m['code'] }}</span>
                                @if($m['effectively_available'])
                                    <span class="visually-hidden">Tersedia · Tambah</span>
                                    <span class="product-qty" data-qty-badge="{{ $m['code'] }}" hidden></span>
                                @else
                                    <span class="k-badge k-badge-danger">Habis</span>
                                    <span class="visually-hidden">Menu Habis — Tidak Dapat Ditambahkan</span>
                                @endif
                            </span>
                            <span class="product-name">{{ $m['name'] }}</span>
                            <span class="product-price">{{ $m['price_formatted'] }}</span>
                        </button>
                    @endforeach
                </div>
                <p id="empty" class="panel text-center mt-3" hidden>Menu tidak ditemukan. <a href="{{ route('cashier.index') }}">Lihat semua</a></p>
            </section>

            <a href="#bill" class="btn btn-dark mobile-bill" id="jump" hidden></a>

            <aside class="panel bill" id="bill">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <h2 class="m-0">Ticket Order</h2>
                        <span class="k-badge k-badge-amber" id="order-id"></span>
                    </div>
                    <button type="button" class="btn btn-link text-danger text-decoration-none p-0 small" id="btn-clear-cart" hidden>Hapus</button>
                </div>

                <div id="lines"></div>

                <div class="mt-3">
                    <label for="customer-name" class="form-label small fw-semibold mb-1">Nama Customer (opsional)</label>
                    <input id="customer-name" type="text" class="form-control" maxlength="60" placeholder="Nama customer (opsional)">
                </div>

                <div class="segmented mt-2 mb-3" role="group" aria-label="Tipe layanan">
                    <input type="radio" id="srv-dinein" name="service_type" value="Dine-In">
                    <label for="srv-dinein">Dine-In</label>
                    <input type="radio" id="srv-takeaway" name="service_type" value="Take Away" checked>
                    <label for="srv-takeaway">Take Away</label>
                </div>

                <div class="d-flex justify-content-between align-items-baseline py-3 border-top">
                    <div>
                        <div class="small text-secondary" id="item-count-label">0 item</div>
                        <strong>Total Tagihan</strong>
                    </div>
                    <strong class="fs-3" style="color:var(--amber);" id="total" aria-live="polite">Rp 0</strong>
                </div>

                <button type="button" class="btn btn-dark w-100" id="btn-to-step2" disabled>Lanjut Bayar</button>
            </aside>
        </div>

        {{-- ==================== STEP 2: KONFIRMASI PEMBAYARAN ==================== --}}
        <div id="pos-step-2" class="pay-grid" hidden>
            <aside class="panel">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="m-0">Ringkasan Order</h2>
                    <span class="k-badge k-badge-amber" id="summary-order-id"></span>
                </div>
                <div id="summary-lines" class="mb-3"></div>
                <div class="d-flex justify-content-between align-items-baseline py-3 border-top">
                    <strong>Total Tagihan</strong>
                    <strong class="fs-3" id="summary-total">Rp 0</strong>
                </div>
                <div class="k-badge k-badge-neutral w-100 py-2 mt-2" id="summary-meta">Take Away</div>
            </aside>

            <section class="panel">
                <div class="text-center mb-3">
                    <div class="eyebrow">Total yang harus dibayar</div>
                    <div class="display-5 fw-bold" id="pay-hero-total">Rp 0</div>
                </div>

                <div class="segmented mb-4" role="group" aria-label="Metode pembayaran">
                    <input id="tunai" type="radio" name="method" value="cash" checked>
                    <label for="tunai">Tunai</label>
                    <input id="qris" type="radio" name="method" value="qris_manual">
                    <label for="qris">QRIS Manual</label>
                </div>

                <div id="cash" class="pay-body mb-4">
                    <div>
                        <label for="given" class="form-label small fw-semibold mb-1">Uang Diterima (Rp)</label>
                        <input id="given" type="number" inputmode="numeric" min="0" max="999999999" class="form-control mb-3" placeholder="0">
                        <div class="row g-2 mb-3">
                            @foreach([0=>'Uang Pas',50000=>'Rp 50.000',100000=>'Rp 100.000',150000=>'Rp 150.000'] as $value=>$label)
                                <div class="col-6"><button class="btn btn-light w-100" type="button" data-value="{{ $value }}">{{ $label }}</button></div>
                            @endforeach
                        </div>
                        <div class="change-box" id="change-box">
                            <div class="eyebrow" style="color:inherit;">Kembalian Pelanggan</div>
                            <div class="fs-3 fw-bold" id="change">Rp 0</div>
                        </div>
                    </div>
                    <div class="numpad" aria-label="Keypad nominal tunai">
                        @foreach(['1','2','3','4','5','6','7','8','9','000','0','⌫'] as $key)
                            <button type="button" data-key="{{ $key }}">{{ $key }}</button>
                        @endforeach
                    </div>
                </div>

                <div id="manual" class="text-center p-4 rounded-3 mb-4" style="background:var(--paper);border:1px solid var(--line);" hidden>
                    <h2 class="h5 fw-bold mb-2">Periksa Bukti Pembayaran QRIS</h2>
                    <p class="small text-secondary mb-0">Pesanan masuk ke antrean setelah kasir memeriksa pembayaran dan mengonfirmasi QRIS di Riwayat.</p>
                </div>

                <p id="notice" role="alert" class="alert alert-danger py-2 small" hidden></p>
                <button type="submit" class="btn btn-dark w-100" id="checkout" disabled>Konfirmasi Bayar</button>
            </section>
        </div>

        {{-- ==================== STEP 3: ORDER TERCATAT & REPEAT ==================== --}}
        <div id="pos-step-3" class="done-grid" hidden>
            <section class="panel text-center p-4">
                <div class="done-check">✓</div>
                <h1 class="mb-1">Order Tercatat</h1>
                <p class="small text-secondary mb-4" id="done-meta"></p>

                <div class="row g-3 text-start mb-4">
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 border" style="background:var(--paper);">
                            <div class="eyebrow">Total Dibayar</div>
                            <div class="fs-3 fw-bold" id="done-total">Rp 0</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="change-box h-100">
                            <div class="eyebrow" style="color:inherit;">Kembalian</div>
                            <div class="fs-3 fw-bold" id="done-change">Rp 0</div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 mb-4 flex-wrap">
                    <a id="done-receipt-link" href="#" class="btn btn-espresso flex-fill">Cetak Struk (Kasir &amp; Kitchen)</a>
                    <a id="done-history-link" href="{{ route('cashier.history') }}" class="btn btn-light flex-fill">Lihat Riwayat</a>
                </div>

                <button type="button" class="btn btn-dark w-100" id="btn-repeat-order">+ Order Baru</button>
            </section>

            <aside class="panel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="m-0">Ringkasan Struk</h2>
                    <span class="k-badge k-badge-ok" id="done-status-badge">Terkonfirmasi</span>
                </div>
                <div id="done-receipt-preview" class="p-3 rounded-3 small" style="background:var(--paper);border:1px dashed var(--line-strong);font-family:ui-monospace,monospace;"></div>
            </aside>
        </div>

    </fieldset>
</form>
@endsection
@push('scripts')
<script src="{{ asset('js/cashier.js') }}"></script>
@endpush
