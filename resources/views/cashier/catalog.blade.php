@extends('layouts.app')
@section('title','Kasir Restart · Kanovi')
@section('content')
<div class="workspace">
    <section>
        <div class="d-flex justify-content-between align-items-end gap-2 mb-3">
            <div><div class="eyebrow mb-1">Kasir · Restart</div><h1 class="m-0">Pilih menu</h1></div>
            <input type="search" class="form-control w-50" id="search" placeholder="Cari menu atau kode" value="{{ $search }}" aria-label="Cari menu">
        </div>
        <div class="categories mb-3">
            @foreach(collect(['Semua'])->merge($categories) as $category)
                <button class="btn {{ ($selectedCategory?:'Semua')===$category?'btn-dark':'btn-light' }}" data-category="{{ $category }}">{{ $category }}</button>
            @endforeach
        </div>
        <div class="shelf">
            @foreach($menus as $m)
                <button class="product" data-code="{{ $m['code'] }}" data-name="{{ $m['name'] }}" data-group="{{ $m['category'] }}" data-price="{{ $m['price'] }}" @disabled(!$m['effectively_available'])>
                    @include('cashier.art',['code'=>$m['code']])
                    <span class="product-info">
                        <strong>{{ $m['name'] }}</strong>
                        <span class="mt-auto d-flex align-items-center justify-content-between">
                            {{ $m['price_formatted'] }}
                            @if($m['effectively_available'])
                                <span class="visually-hidden">Tersedia · Tambah</span><span class="add">+</span>
                            @else
                                <span class="text-danger small">Habis</span><span class="visually-hidden">Menu Habis — Tidak Dapat Ditambahkan</span>
                            @endif
                        </span>
                    </span>
                </button>
            @endforeach
        </div>
        <p id="empty" hidden>Menu tidak ditemukan. <a href="{{ route('cashier.index') }}">Lihat semua</a></p>
    </section>
    <a href="#bill" class="btn btn-dark mobile-bill" id="jump" hidden></a>
    <aside class="panel bill" id="bill">
        <h2 class="mb-1">Pesanan baru</h2>
        <p class="text-secondary small" id="order-id"></p>
        <form id="sale" method="POST" action="{{ route('cashier.orders.store') }}" data-history="{{ route('cashier.history') }}" data-account="{{ auth()->id() }}">
            @csrf
            <noscript>Aktifkan JavaScript untuk membuat pesanan.</noscript>
            <fieldset id="controls">
                <div id="lines"></div>
                <div class="d-flex justify-content-between align-items-baseline py-3 border-top"><strong>Total</strong><strong class="fs-3" id="total" aria-live="polite"></strong></div>
                <div class="btn-group method w-100 mb-3" role="group" aria-label="Metode pembayaran">
                    <input class="btn-check" id="tunai" type="radio" name="method" value="cash" checked><label class="btn" for="tunai">Tunai</label>
                    <input class="btn-check" id="qris" type="radio" name="method" value="qris_manual"><label class="btn" for="qris">QRIS manual</label>
                </div>
                <div id="cash">
                    <label for="given" class="mb-1 small">Uang diterima (Rp)</label>
                    <input id="given" type="number" inputmode="numeric" min="0" max="999999999" class="form-control" placeholder="0">
                    <div class="d-flex gap-1 my-2">
                        @foreach([0=>'Uang pas',50000=>'50.000',100000=>'100.000'] as $value=>$label)
                        <button class="btn btn-light flex-fill" type="button" data-value="{{ $value }}">{{ $label }}</button>
                        @endforeach
                    </div>
                    <p id="change" class="small"></p>
                </div>
                <p id="manual" hidden>Pesanan masuk ke antrean setelah kasir memeriksa pembayaran dan mengonfirmasi QRIS di Riwayat.</p>
            </fieldset>
            <p id="notice" role="alert" class="text-danger" hidden></p>
            <button class="btn btn-dark w-100" id="checkout" disabled>Bayar</button>
        </form>
    </aside>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/cashier.js') }}"></script>
@endpush
