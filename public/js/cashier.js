(() => {
    'use strict';
    const byId = id => document.getElementById(id);
    const form = byId('sale'), pay = byId('checkout'), input = byId('given');
    const list = byId('lines'), controls = byId('controls'), notice = byId('notice');
    const money = n => 'Rp ' + n.toLocaleString('id-ID');
    const storage = 'kanovi:checkout:' + form.dataset.account;
    const menu = [...document.querySelectorAll('.product')];
    const cart = new Map();
    let group = document.querySelector('.categories .btn-dark')?.dataset.category || 'Semua';
    let total = 0, sending = false;
    let pending = null;
    try {
        pending = JSON.parse(sessionStorage.getItem(storage) || 'null');
    } catch {
        notice.hidden = false;
        notice.textContent = 'Aktifkan penyimpanan sesi agar pesanan bisa dikirim ulang dengan aman.';
        return;
    }
    const orderId = pending?.payload.client_order_id ||
        'ORD-' + Array.from(crypto.getRandomValues(new Uint8Array(5)), b => b.toString(16).padStart(2,'0')).join('').toUpperCase();
    byId('order-id').textContent = orderId + '  ·  ke Pusat';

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
            el.setAttribute('aria-pressed',String(el===btn));
        });
        filter();
    });
    byId('search').oninput = filter;
    filter();

    function update() {
        const cash = byId('tunai').checked, change = Number(input.value) - total;
        byId('cash').hidden = !cash;
        input.disabled = !cash;
        byId('manual').hidden = cash;
        byId('change').textContent = change < 0 ? 'Kurang ' + money(-change) : 'Kembalian ' + money(change);
        byId('change').classList.toggle('text-danger',change < 0 && !!input.value);
        pay.disabled = sending || (!pending && (!total || (cash && change < 0)));
        pay.textContent = sending ? 'Menyimpan…' : pending ? 'Kirim ulang pesanan' : cash ? 'Bayar ' + money(total) : 'Simpan QRIS · ' + money(total);
        controls.disabled = sending || !!pending;
    }
    function draw() {
        list.replaceChildren();
        total = 0;
        let count = 0;
        for (const [code, row] of cart) {
            const line = document.createElement('div');
            line.className = 'line';
            line.innerHTML = '<div><strong></strong><div class="small text-secondary"></div></div><div class="stepper"><button type="button" class="btn">−</button><output></output><button type="button" class="btn">+</button></div>';
            line.querySelector('strong').textContent = row.name;
            line.querySelector('.small').textContent = money(row.qty * row.price);
            line.querySelector('output').textContent = row.qty;
            line.querySelectorAll('button').forEach((button,i) => {
                button.setAttribute('aria-label',(i ? 'Tambah ' : 'Kurangi ') + row.name);
                button.onclick = () => adjust(code,row,i ? 1 : -1);
            });
            list.append(line);
            count += row.qty;
            total += row.qty * row.price;
        }
        if (!count) list.innerHTML = '<p class="text-secondary py-4 text-center small">Ketuk menu untuk menambah pesanan.</p>';
        byId('total').textContent = money(total);
        byId('jump').hidden = !count;
        byId('jump').textContent = 'Lihat pesanan · ' + count + ' item · ' + money(total);
        update();
    }
    function adjust(code,item,delta) {
        if (pending || sending) return;
        const qty = (cart.get(code)?.qty || 0) + delta;
        if (qty > 999) return;
        if (qty) cart.set(code,{name:item.name,price:Number(item.price),qty});
        else cart.delete(code);
        input.value = '';
        notice.hidden = true;
        draw();
    }
    menu.forEach(el => el.onclick = () => adjust(el.dataset.code,el.dataset,1));
    document.querySelectorAll('[data-value]').forEach(el => el.onclick = () => {
        input.value = Number(el.dataset.value) || total;
        update();
    });
    input.oninput = update;
    byId('tunai').onchange = byId('qris').onchange = update;

    function warn(text) {
        notice.hidden = false;
        notice.textContent = text;
    }
    if (pending) {
        pending.rows.forEach(([key,row]) => cart.set(key,row));
        byId(pending.payload.payment_method === 'cash' ? 'tunai' : 'qris').checked = true;
        input.value = pending.payload.cash_received || '';
        warn('Periksa Riwayat atau kirim ulang dengan ID yang sama.');
    }
    draw();
    let completed = false;
    form.onsubmit = async event => {
        event.preventDefault();
        if (pay.disabled || sending) return;
        const payload = pending?.payload || {
            client_order_id:orderId,location_code:'LOC-RESTART',
            payment_method:form.elements.method.value,
            cash_received:byId('tunai').checked ? Number(input.value) : null,
            items:[...cart].map(([menu_code,line]) => ({menu_code,qty:line.qty}))
        };
        pending = {payload,rows:[...cart]};
        try {
            sessionStorage.setItem(storage,JSON.stringify(pending));
        } catch {
            pending = null;
            warn('Pesanan belum dikirim. Penyimpanan sesi tidak tersedia.');
            return;
        }
        sending = true;
        update();
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(),12000);
        try {
            const res = await fetch(form.action,{method:'POST',signal:controller.signal,
                headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
                body:JSON.stringify(payload)});
            const data = await res.json();
            if (res.status === 422 || res.status === 409) {
                pending = null;
                sessionStorage.removeItem(storage);
                warn(data.message);
                return;
            }
            if (!res.ok || !data.success) {
                if ([401,419].includes(res.status)) return warn('Sesi berakhir. Muat ulang dan masuk kembali.');
                throw Error();
            }
            sessionStorage.removeItem(storage);
            completed = true;
            window.location.replace(form.dataset.history + '?q=' + encodeURIComponent(data.data.transaction_code));
        } catch {
            warn('Belum ada jawaban dari server. Periksa Wi-Fi lalu kirim ulang dengan ID yang sama.');
        } finally {
            clearTimeout(timer);
            if (!completed) {
                sending = false;
                update();
            }
        }
    };
})();
