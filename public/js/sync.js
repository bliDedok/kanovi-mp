(() => {
    const board = document.getElementById('board');
    const notice = document.getElementById('sync-status');
    const changes = document.getElementById('sync-changes');
    const tickets = root => [...root.querySelectorAll('[data-order]')];
    const states = root => new Map(tickets(root).map(el => [el.dataset.order,el.dataset.state]));
    let previous = board ? states(board) : null;
    let timer, running = false, clear;
    function notify(text) {
        clearTimeout(clear);
        changes.textContent = text;
        clear = setTimeout(() => changes.textContent='',10000);
    }
    function refreshBoard(doc) {
        const fresh = doc.getElementById('board');
        if (!fresh) throw Error();
        const next = states(fresh);
        if (JSON.stringify([...next]) === JSON.stringify([...previous])) return;
        const incoming = [...next.keys()].filter(id => !previous.has(id) && next.get(id)!=='cancelled');
        const cancelled = [...next.keys()].filter(id => next.get(id)==='cancelled' && previous.get(id)!=='cancelled');
        const removed = [...previous.keys()].filter(id => !next.has(id));
        // Pertahankan pilihan barista. Ganti tiket hanya jika ada perubahan.
        const selected = board.querySelector('[aria-pressed=true]')?.dataset.filter || 'active';
        board.replaceChildren(...fresh.childNodes);
        showTickets(selected);
        previous = next;
        notify([cancelled.length ? 'Dibatalkan · ' + cancelled.join(', ') : '',
                incoming.length ? 'Masuk · ' + incoming.join(', ') : '',
                removed.length ? 'Keluar dari antrean · ' + removed.join(', ') : ''].filter(Boolean).join(' / '));
    }
    function refreshHistory(doc) {
        if(!doc.getElementById('sync-status')) throw Error();
        const orders = new Map(tickets(doc).map(row => [row.dataset.order,row]));
        const ready = [];
        for (const row of tickets(document)) {
            const updated = orders.get(row.dataset.order);
            if (!updated) {
                notify('Riwayat berubah. Muat ulang untuk melihat transaksi terbaru.');
                continue;
            }
            const label = row.querySelector('[data-state]');
            const state = updated.querySelector('[data-state]');
            if (state.dataset.state !== label.dataset.state) {
                if (state.dataset.state==='ready') ready.push(row.dataset.order);
                if (row.dataset.payment!==updated.dataset.payment) {
                    row.replaceWith(updated);
                } else {
                    label.replaceWith(state);
                }
            }
        }
        if (ready.length) notify('Siap diambil · ' + ready.join(', '));
    }
    async function sync() {
        if (running) return;
        clearTimeout(timer);
        if (document.hidden) return;
        running = true;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(),6000);
        try {
            const response = await fetch(location.href,{cache:'no-store',signal:controller.signal});
            if (response.redirected || response.status===401) {
                notice.textContent='Sesi berakhir. Masuk kembali.';
                return;
            }
            if (!response.ok) throw Error();
            const doc = new DOMParser().parseFromString(await response.text(),'text/html');
            board ? refreshBoard(doc) : refreshHistory(doc);
            notice.textContent='Tersambung · ' + new Date().toLocaleTimeString('id-ID',{timeZone:'Asia/Makassar'}) + ' WITA';
            notice.classList.remove('text-danger');
        } catch {
            notice.textContent='Koneksi terputus. Menampilkan data terakhir. Mencoba lagi…';
            notice.classList.add('text-danger');
        } finally {
            running = false;
            clearTimeout(timeout);
            timer = setTimeout(sync,2000);
        }
    }
    document.addEventListener('visibilitychange',sync);
    window.addEventListener('online',sync);
    sync();
})();
