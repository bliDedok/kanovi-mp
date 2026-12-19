(() => {
    'use strict';
    const byId = id => document.getElementById(id);
    const form = byId('sale'), pay = byId('checkout'), input = byId('given');
    const list = byId('lines'), controls = byId('controls'), notice = byId('notice');
    const money = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    const storage = 'kanovi:checkout:' + form.dataset.account;
    const menu = [...document.querySelectorAll('.product')];
    const cart = new Map();
    let group = document.querySelector('.categories .btn-dark')?.dataset.category || 'Semua';
    let total = 0, sending = false, currentStep = 1;
    let pending = null;

    try {
        pending = JSON.parse(sessionStorage.getItem(storage) || 'null');
    } catch {
        notice.hidden = false;
        notice.textContent = 'Aktifkan penyimpanan sesi agar pesanan bisa dikirim ulang dengan aman.';
        return;
    }

    const genOrderId = () => 'ORD-' + Array.from(crypto.getRandomValues(new Uint8Array(4)), b => b.toString(16).padStart(2, '0')).join('').toUpperCase();
    let orderId = pending?.payload.client_order_id || genOrderId();

    function setStep(step) {
        currentStep = step;
        byId('pos-step-1').hidden = step !== 1;
        byId('pos-step-2').hidden = step !== 2;
        byId('pos-step-3').hidden = step !== 3;
        byId('btn-back-step1').hidden = step !== 2 || !!pending;
        [1, 2, 3].forEach(n => {
            const pill = byId('step-pill-' + n);
            pill.classList.toggle('is-active', n === step);
            pill.classList.toggle('is-done', n < step);
        });
        if (step === 2) renderStep2Summary();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function filter() {
        const term = byId('search').value.trim().toLowerCase();
        menu.forEach(el => {
            el.hidden = (group !== 'Semua' && group !== el.dataset.group) ||
                !(el.dataset.name + ' ' + el.dataset.code).toLowerCase().includes(term);
        });
        byId('empty').hidden = menu.some(el => !el.hidden);
    }

    document.querySelectorAll('[data-category]').forEach(btn => btn.onclick = () => {
        group = btn.dataset.category;
        document.querySelectorAll('[data-category]').forEach(el => {
            el.className = el === btn ? 'btn btn-dark' : 'btn btn-light';
            el.setAttribute('aria-pressed', String(el === btn));
        });
        filter();
    });
    byId('search').oninput = filter;
    filter();

    function getServiceType() {
        return form.querySelector('input[name="service_type"]:checked')?.value || 'Take Away';
    }

    function renderStep2Summary() {
        byId('summary-order-id').textContent = orderId;
        byId('summary-total').textContent = money(total);
        byId('pay-hero-total').textContent = money(total);
        const cust = byId('customer-name').value.trim();
        byId('summary-meta').textContent = (cust ? 'Customer: ' + cust + ' · ' : '') + getServiceType();
        const box = byId('summary-lines');
        box.replaceChildren();
        for (const [, row] of cart) {
            const div = document.createElement('div');
            div.className = 'd-flex justify-content-between py-2 border-top small';
            div.innerHTML = '<div><strong></strong><div class="text-secondary"></div></div><strong></strong>';
            div.querySelectorAll('strong')[0].textContent = row.qty + '× ' + row.name;
            div.querySelector('.text-secondary').textContent = row.note ? 'Catatan: ' + row.note : '';
            div.querySelectorAll('strong')[1].textContent = money(row.qty * row.price);
            box.append(div);
        }
    }

    function update() {
        const cash = byId('tunai').checked;
        const given = Number(input.value || 0);
        const change = given - total;
        byId('cash').hidden = !cash;
        input.disabled = !cash;
        byId('manual').hidden = cash;
        const changeBox = byId('change-box');
        changeBox.classList.toggle('is-short', cash && change < 0 && !!input.value);
        byId('change').textContent = change < 0 ? 'Kurang ' + money(-change) : money(change);
        pay.disabled = sending || (!pending && (!total || (cash && change < 0)));
        pay.textContent = sending ? 'Menyimpan…' : pending ? 'Kirim Ulang Pesanan' : cash ? 'Konfirmasi Bayar · ' + money(total) : 'Simpan QRIS · ' + money(total);
        controls.disabled = sending;
    }

    function draw() {
        byId('order-id').textContent = orderId;
        list.replaceChildren();
        total = 0;
        let count = 0;

        menu.forEach(el => {
            const qty = cart.get(el.dataset.code)?.qty || 0;
            el.classList.toggle('is-selected', qty > 0);
            const badge = el.querySelector('[data-qty-badge]');
            if (badge) {
                badge.hidden = qty === 0;
                badge.textContent = qty + '×';
            }
        });

        for (const [code, row] of cart) {
            const line = document.createElement('div');
            line.className = 'line';
            line.innerHTML =
                '<div class="line-head"><strong></strong><strong></strong></div>' +
                '<div class="line-controls">' +
                    '<div class="stepper">' +
                        '<button type="button" class="btn btn-minus">−</button>' +
                        '<output></output>' +
                        '<button type="button" class="btn btn-plus">+</button>' +
                    '</div>' +
                    '<button type="button" class="note-chip"></button>' +
                '</div>';
            line.querySelectorAll('strong')[0].textContent = row.name;
            line.querySelectorAll('strong')[1].textContent = money(row.qty * row.price);
            line.querySelector('output').textContent = row.qty;
            const btns = line.querySelectorAll('.stepper button');
            btns[0].setAttribute('aria-label', 'Kurangi ' + row.name);
            btns[1].setAttribute('aria-label', 'Tambah ' + row.name);
            btns[0].onclick = () => adjust(code, row, -1);
            btns[1].onclick = () => adjust(code, row, 1);

            const noteBtn = line.querySelector('.note-chip');
            noteBtn.textContent = row.note ? 'Catatan: ' + row.note : '+ Catatan';
            noteBtn.classList.toggle('has-note', !!row.note);
            noteBtn.onclick = () => {
                const next = window.prompt('Catatan untuk ' + row.name + ' (mis. Less sugar, less ice):', row.note || '');
                if (next !== null) {
                    row.note = next.trim();
                    draw();
                }
            };
            list.append(line);
            count += row.qty;
            total += row.qty * row.price;
        }

        if (!count) list.innerHTML = '<p class="text-secondary py-4 text-center small mb-0">Ketuk menu untuk menambah pesanan.</p>';
        byId('item-count-label').textContent = count + ' item';
        byId('total').textContent = money(total);
        byId('btn-clear-cart').hidden = !count;
        byId('btn-to-step2').disabled = !count;
        byId('btn-to-step2').textContent = count ? 'Lanjut Bayar · ' + money(total) : 'Lanjut Bayar';
        byId('jump').hidden = !count;
        byId('jump').textContent = 'Lihat pesanan · ' + count + ' item · ' + money(total);
        update();
    }

    function adjust(code, item, delta) {
        if (pending || sending) return;
        const prev = cart.get(code);
        const qty = (prev?.qty || 0) + delta;
        if (qty > 999) return;
        if (qty > 0) cart.set(code, { name: item.name, price: Number(item.price), qty, note: prev?.note || '' });
        else cart.delete(code);
        input.value = '';
        notice.hidden = true;
        draw();
    }

    menu.forEach(el => el.onclick = () => adjust(el.dataset.code, el.dataset, 1));
    byId('btn-clear-cart').onclick = () => { cart.clear(); input.value = ''; draw(); };
    byId('btn-to-step2').onclick = () => { if (total > 0) setStep(2); };
    byId('btn-back-step1').onclick = () => setStep(1);

    document.querySelectorAll('[data-value]').forEach(el => el.onclick = () => {
        input.value = Number(el.dataset.value) || total;
        update();
    });

    document.querySelectorAll('[data-key]').forEach(el => el.onclick = () => {
        if (!byId('tunai').checked) return;
        const k = el.dataset.key;
        const cur = String(input.value || '');
        input.value = k === '⌫' ? cur.slice(0, -1) : (cur + k).replace(/^0+(?=\d)/, '');
        update();
    });

    input.oninput = update;
    byId('tunai').onchange = byId('qris').onchange = update;

    byId('btn-repeat-order').onclick = () => {
        cart.clear();
        byId('customer-name').value = '';
        input.value = '';
        byId('tunai').checked = true;
        orderId = genOrderId();
        notice.hidden = true;
        draw();
        setStep(1);
    };

    function warn(text) {
        notice.hidden = false;
        notice.textContent = text;
    }

    if (pending) {
        pending.rows.forEach(([key, row]) => cart.set(key, row));
        byId(pending.payload.payment_method === 'cash' ? 'tunai' : 'qris').checked = true;
        input.value = pending.payload.cash_received || '';
        warn('Periksa Riwayat atau kirim ulang dengan ID yang sama.');
        draw();
        setStep(2);
    } else {
        draw();
    }

    form.onsubmit = async event => {
        event.preventDefault();
        if (pay.disabled || sending) return;
        const payload = pending?.payload || {
            client_order_id: orderId,
            location_code: 'LOC-RESTART',
            payment_method: form.elements.method.value,
            cash_received: byId('tunai').checked ? Number(input.value) : null,
            items: [...cart].map(([menu_code, line]) => ({ menu_code, qty: line.qty }))
        };
        pending = { payload, rows: [...cart] };
        try {
            sessionStorage.setItem(storage, JSON.stringify(pending));
        } catch {
            pending = null;
            warn('Pesanan belum dikirim. Penyimpanan sesi tidak tersedia.');
            return;
        }
        sending = true;
        update();
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 12000);
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                signal: controller.signal,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (res.status === 422 || res.status === 409) {
                pending = null;
                sessionStorage.removeItem(storage);
                warn(data.message);
                return;
            }
            if (!res.ok || !data.success) {
                if ([401, 419].includes(res.status)) return warn('Sesi berakhir. Muat ulang dan masuk kembali.');
                throw Error();
            }

            // Simpan metadata cetak lokal (nama customer, tipe layanan, catatan item) untuk Struk 2 Printer
            const txCode = data.data.transaction_code;
            try {
                sessionStorage.setItem('kanovi:slip:' + txCode, JSON.stringify({
                    customer: byId('customer-name').value.trim(),
                    service_type: getServiceType(),
                    notes: Object.fromEntries([...cart].filter(([, r]) => r.note).map(([c, r]) => [c, r.note]))
                }));
            } catch {}

            sessionStorage.removeItem(storage);
            pending = null;

            // Tampilkan Step 3: Order Tercatat & Repeat
            const d = data.data;
            const isPaid = d.payment_status === 'paid';
            byId('done-meta').textContent = `${txCode} · ${d.order_code} · ${d.payment_method === 'cash' ? 'Tunai' : 'QRIS Manual'}`;
            byId('done-total').textContent = money(d.total_amount);
            byId('done-change').textContent = d.payment_method === 'cash' ? money(d.change_amount || 0) : 'QRIS Manual';
            byId('done-status-badge').textContent = isPaid ? 'Terkonfirmasi' : 'Menunggu QRIS';
            byId('done-status-badge').className = 'k-badge ' + (isPaid ? 'k-badge-ok' : 'k-badge-amber');
            byId('done-receipt-link').hidden = !isPaid;
            byId('done-receipt-link').href = form.dataset.receiptBase + '/' + encodeURIComponent(txCode);
            byId('done-history-link').href = form.dataset.history + '?q=' + encodeURIComponent(txCode);

            const cust = byId('customer-name').value.trim() || 'Walk-in';
            const itemLines = [...cart].map(([, r]) => `${r.qty}x ${r.name}${r.note ? ' (' + r.note + ')' : ''}  ${money(r.qty * r.price)}`).join('\n');
            byId('done-receipt-preview').textContent =
`CAFE KANOVI · RESTART
------------------------------
Order    : ${d.order_code} (${getServiceType()})
Transaksi: ${txCode}
Customer : ${cust}
------------------------------
${itemLines}
------------------------------
TOTAL    : ${money(d.total_amount)}`;

            setStep(3);
        } catch {
            warn('Belum ada jawaban dari server. Periksa Wi-Fi lalu kirim ulang dengan ID yang sama.');
        } finally {
            clearTimeout(timer);
            sending = false;
            update();
        }
    };
})();
