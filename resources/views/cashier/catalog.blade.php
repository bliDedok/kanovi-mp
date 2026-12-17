@extends('layouts.app')

@section('title', 'Katalog & Pesanan Kasir — KANOVI POS')

@push('styles')
<style>
    .menu-card { transition: border-color .15s ease; }
    .menu-card.is-unavailable { opacity: 0.65; background-color: #f8f5f2; border-style: dashed !important; }
    .menu-price { font-size: 1.25rem; font-weight: 800; color: #9a4b12; font-variant-numeric: tabular-nums; }
    .qty-btn { min-width: 44px; min-height: 44px; font-weight: 700; }
</style>
@endpush

@section('content')
<div class="row g-4">
    <div class="col-12">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="badge text-bg-warning mb-1">LOC-RESTART · Kasir</span>
                <h1 class="h4 fw-bold mb-0">Katalog Menu &amp; Penyusunan Pesanan</h1>
            </div>
            <form method="GET" action="{{ route('cashier.index') }}" class="d-flex gap-2">
                @if ($selectedCategory)
                    <input type="hidden" name="category" value="{{ $selectedCategory }}">
                @endif
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Cari nama atau kode menu..."
                    style="min-height:48px;min-width:220px;"
                >
                <button type="submit" class="btn btn-dark btn-touch">Cari</button>
            </form>
        </div>
    </div>

    <div class="col-12">
        <div class="d-flex flex-wrap gap-2" role="navigation" aria-label="Filter kategori menu">
            <a
                href="{{ route('cashier.index', array_filter(['q' => $search])) }}"
                class="btn btn-touch {{ ! $selectedCategory ? 'btn-dark' : 'btn-outline-dark' }}"
            >
                Semua
            </a>
            @foreach ($categories as $category)
                <a
                    href="{{ route('cashier.index', array_filter(['category' => $category, 'q' => $search])) }}"
                    class="btn btn-touch {{ $selectedCategory === $category ? 'btn-dark' : 'btn-outline-dark' }}"
                >
                    {{ $category }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="col-lg-7">
        <div class="row g-3" id="catalog-grid">
            @forelse ($menus as $menu)
                <div class="col-sm-6">
                    <div class="card h-100 border shadow-sm menu-card {{ $menu['effectively_available'] ? '' : 'is-unavailable' }}">
                        <div class="card-body d-flex flex-column justify-content-between gap-3 p-3">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <span class="small text-muted text-uppercase fw-semibold">
                                        {{ $menu['category'] }} · {{ $menu['code'] }}
                                    </span>
                                    <span class="badge {{ $menu['effectively_available'] ? 'text-bg-success' : 'text-bg-danger' }}">
                                        {{ $menu['availability_label'] }}
                                    </span>
                                </div>
                                <h2 class="h5 fw-bold mb-1">{{ $menu['name'] }}</h2>
                                <div class="menu-price">{{ $menu['price_formatted'] }}</div>
                            </div>

                            @if ($menu['effectively_available'])
                                <button
                                    type="button"
                                    class="btn btn-dark btn-touch w-100 fw-semibold js-select-menu"
                                    data-code="{{ $menu['code'] }}"
                                    data-name="{{ $menu['name'] }}"
                                    data-price="{{ $menu['price'] }}"
                                >
                                    + Tambah ke Pesanan
                                </button>
                            @else
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary btn-touch w-100 fw-semibold"
                                    disabled
                                    aria-disabled="true"
                                >
                                    Menu Habis — Tidak Dapat Ditambahkan
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-light border">Tidak ada menu yang cocok dengan filter pencarian.</div>
                </div>
            @endforelse
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm sticky-top" style="top: 1rem;">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h5 fw-bold mb-0">Rincian Pesanan</h2>
                    <span class="badge text-bg-secondary" id="client-order-badge"></span>
                </div>

                <div id="order-feedback" class="alert d-none py-2 small" role="alert"></div>

                <ul class="list-group list-group-flush mb-3" id="selected-list">
                    <li class="list-group-item px-0 text-muted small">Belum ada menu dipilih.</li>
                </ul>

                <div class="d-flex justify-content-between align-items-center bg-light rounded p-3 mb-3">
                    <span class="fw-semibold">Total Pesanan</span>
                    <span class="fs-4 fw-bold" style="color:#9a4b12;" id="selected-total">Rp 0</span>
                </div>

                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-dark btn-touch fw-semibold" id="btn-save-order" disabled>
                        Simpan Pesanan (Lanjut ke Pembayaran)
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-touch" id="btn-clear-selection" disabled>
                        Kosongkan Pesanan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const csrfToken = @json(csrf_token());
    const storeOrderUrl = @json(route('cashier.orders.store'));
    const selectedItems = new Map();
    const formatRp = n => 'Rp ' + n.toLocaleString('id-ID');

    function generateOrderId() {
        const now = new Date();
        const pad = v => String(v).padStart(2, '0');
        return `ORD-${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}-${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`;
    }

    let currentOrderId = generateOrderId();
    document.getElementById('client-order-badge').textContent = currentOrderId;

    function showFeedback(type, msg) {
        const el = document.getElementById('order-feedback');
        el.className = `alert alert-${type} py-2 small`;
        el.textContent = msg;
    }

    function renderSelection() {
        const list = document.getElementById('selected-list');
        const totalEl = document.getElementById('selected-total');
        const saveBtn = document.getElementById('btn-save-order');
        const clearBtn = document.getElementById('btn-clear-selection');

        if (selectedItems.size === 0) {
            list.innerHTML = '<li class="list-group-item px-0 text-muted small">Belum ada menu dipilih.</li>';
            totalEl.textContent = 'Rp 0';
            saveBtn.disabled = true;
            clearBtn.disabled = true;
            return;
        }

        let total = 0;
        list.innerHTML = Array.from(selectedItems.values()).map(item => {
            const sub = item.price * item.qty;
            total += sub;
            return `<li class="list-group-item px-0">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="fw-semibold">${item.name}</div>
                        <small class="text-muted">${formatRp(item.price)} × ${item.qty} = <strong>${formatRp(sub)}</strong></small>
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeItem('${item.code}')">Hapus</button>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-dark qty-btn" onclick="updateQty('${item.code}', -1)" aria-label="Kurangi">−</button>
                    <span class="fw-bold px-2">${item.qty}</span>
                    <button type="button" class="btn btn-outline-dark qty-btn" onclick="updateQty('${item.code}', 1)" aria-label="Tambah">+</button>
                </div>
            </li>`;
        }).join('');

        totalEl.textContent = formatRp(total);
        saveBtn.disabled = false;
        clearBtn.disabled = false;
    }

    window.updateQty = function(code, delta) {
        const item = selectedItems.get(code);
        if (!item) return;
        item.qty += delta;
        if (item.qty <= 0) selectedItems.delete(code);
        renderSelection();
    };

    window.removeItem = function(code) {
        selectedItems.delete(code);
        renderSelection();
    };

    document.querySelectorAll('.js-select-menu').forEach(btn => {
        btn.addEventListener('click', () => {
            const code = btn.dataset.code;
            const name = btn.dataset.name;
            const price = parseInt(btn.dataset.price, 10);
            const current = selectedItems.get(code) || { code, name, price, qty: 0 };
            current.qty += 1;
            selectedItems.set(code, current);
            renderSelection();
        });
    });

    document.getElementById('btn-clear-selection').addEventListener('click', () => {
        selectedItems.clear();
        renderSelection();
    });

    document.getElementById('btn-save-order').addEventListener('click', async () => {
        if (selectedItems.size === 0) return;

        const payload = {
            client_order_id: currentOrderId,
            location_code: 'LOC-RESTART',
            items: Array.from(selectedItems.values()).map(i => ({ menu_code: i.code, qty: i.qty })),
        };

        try {
            const res = await fetch(storeOrderUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (!res.ok) {
                showFeedback('danger', json.message || 'Gagal menyimpan pesanan.');
                return;
            }
            showFeedback('success', `${json.message} ID: ${json.data.order_code} · Total: ${formatRp(json.data.total_amount)}`);
            selectedItems.clear();
            currentOrderId = generateOrderId();
            document.getElementById('client-order-badge').textContent = currentOrderId;
            renderSelection();
        } catch (err) {
            showFeedback('danger', 'Gagal menghubungi server lokal. Tekan Simpan Pesanan lagi dengan ID yang sama.');
        }
    });
</script>
@endpush
