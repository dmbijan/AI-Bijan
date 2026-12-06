@extends('layouts.app')

@section('title', 'Pesanan')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Pesanan Bersepadu</h1>
        <p class="page-desc">Semua pesanan dari marketplace, POS, laman dan COD dalam satu tempat.</p>
    </div>
    <button class="btn btn-sm" onclick="loadAll()">Muat Semula</button>
</div>

<div class="grid grid-4 mb-5">
    <div class="stat"><div class="stat-label">Jumlah Pesanan</div><div class="stat-value" id="sOrders">—</div></div>
    <div class="stat"><div class="stat-label">Jualan Bulan Ini</div><div class="stat-value" id="sSales">—</div></div>
    <div class="stat"><div class="stat-label">Belum Bayar</div><div class="stat-value" id="sUnpaid">—</div></div>
    <div class="stat"><div class="stat-label">Perlu Tindakan</div><div class="stat-value" id="sNeeds">—</div></div>
</div>

<div class="tabs" role="tablist">
    <button class="tab" role="tab" aria-selected="true" data-tab="needs">Perlu Tindakan</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="all">Semua Pesanan</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="channels">Saluran &amp; Sinkronisasi</button>
</div>

<section data-panel="needs">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pesanan Perlu Tindakan</h2>
                <p class="card-subtitle">Lama tidak diproses — tukar status atau semak timeline</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>No. Pesanan</th><th>Platform</th><th class="table-num">Jumlah</th><th>Status</th><th>Lama</th><th>Tindakan</th></tr>
                </thead>
                <tbody id="needsTable"><tr><td colspan="6"><div class="empty"><div class="empty-text">Memuat…</div></div></td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="card mt-4" id="timelineCard" hidden>
        <div class="card-header">
            <div>
                <h2 class="card-title" id="timelineTitle">Timeline Pesanan</h2>
                <p class="card-subtitle">Sejarah perubahan status dan peristiwa</p>
            </div>
        </div>
        <div id="timelineOut"><div class="empty"><div class="empty-text">Pilih pesanan untuk melihat timeline.</div></div></div>
    </div>
</section>

<section data-panel="all" hidden>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Senarai Pesanan</h2>
                <p class="card-subtitle">Tapis ikut status atau cari no. pesanan / pelanggan</p>
            </div>
        </div>
        <div class="row">
            <div class="field" style="min-width:180px">
                <label class="label" for="orderStatus">Status</label>
                <select class="select" id="orderStatus" onchange="loadOrderList()">
                    <option value="">Semua</option>
                    <option value="pending">Menunggu</option>
                    <option value="confirmed">Disahkan</option>
                    <option value="paid">Dibayar</option>
                    <option value="processing">Sedang Diproses</option>
                    <option value="packed">Dibungkus</option>
                    <option value="shipped">Dihantar</option>
                    <option value="delivered">Telah Sampai</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
            <div class="field" style="flex:1;min-width:220px">
                <label class="label" for="orderSearch">Cari</label>
                <input class="input" id="orderSearch" type="search" placeholder="ORD-2026-0001 / nama" onkeydown="if(event.key==='Enter')loadOrderList()">
            </div>
            <div class="field" style="align-self:flex-end">
                <button class="btn" onclick="loadOrderList()">Tapis</button>
            </div>
        </div>
        <div class="table-wrap mt-3">
            <table class="table">
                <thead>
                    <tr><th>No. Pesanan</th><th>Pelanggan</th><th>Sumber</th><th class="table-num">Jumlah</th><th>Bayaran</th><th>Status</th><th>Tindakan</th></tr>
                </thead>
                <tbody id="orderTable"><tr><td colspan="7"><div class="empty"><div class="empty-text">Memuat…</div></div></td></tr></tbody>
            </table>
        </div>
        <p class="text-xs text-muted mt-3" id="orderMeta"></p>
    </div>
</section>

<section data-panel="channels" hidden>
    <div class="grid grid-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Saluran Disambung</h2>
                    <p class="card-subtitle">Platform marketplace dan status sinkronisasi</p>
                </div>
            </div>
            <div id="channelList"><div class="empty"><div class="empty-text">Memuat…</div></div></div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Tambah / Kemas Kini Saluran</h2>
                    <p class="card-subtitle">Daftar platform untuk tarik pesanan</p>
                </div>
            </div>
            <div class="field">
                <label class="label" for="chPlatform">Platform</label>
                <select class="select" id="chPlatform">
                    <option value="shopify">Shopify</option>
                    <option value="lazada">Lazada</option>
                    <option value="shopee">Shopee</option>
                    <option value="tiktok">TikTok Shop</option>
                    <option value="amazon">Amazon</option>
                    <option value="pos">POS</option>
                    <option value="site">Laman Sendiri</option>
                    <option value="booking">Booking</option>
                </select>
            </div>
            <div class="field">
                <label class="label" for="chName">Nama Paparan</label>
                <input class="input" id="chName" type="text" placeholder="Shopee Bijan">
            </div>
            <div class="field">
                <label class="label" for="chInterval">Selang Sinkron (minit)</label>
                <input class="input" id="chInterval" type="number" min="1" max="1440" value="15">
            </div>
            <div class="checkbox">
                <input type="checkbox" id="chActive" checked>
                <label for="chActive">Aktif</label>
            </div>
            <div class="checkbox">
                <input type="checkbox" id="chStockSync" checked>
                <label for="chStockSync">Sinkron stok</label>
            </div>
            <button class="btn btn-primary mt-3" onclick="saveChannel()">Simpan Saluran</button>
            <div id="channelOut" class="mt-3"></div>
        </div>
    </div>

    <div class="grid grid-2 mt-4">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Jalankan Sinkronisasi</h2>
                    <p class="card-subtitle">Tarik pesanan dari platform terpilih</p>
                </div>
            </div>
            <div class="field">
                <label class="label" for="syncPlatform">Platform</label>
                <input class="input" id="syncPlatform" type="text" placeholder="shopee">
            </div>
            <button class="btn btn-primary" onclick="runSync()">Sinkron Sekarang</button>
            <div id="syncOut" class="mt-3"></div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Log Sinkronisasi</h2>
                    <p class="card-subtitle">100 rekod terkini</p>
                </div>
                <button class="btn btn-sm" onclick="loadSyncLogs()">Muat</button>
            </div>
            <div class="table-wrap" style="max-height:340px;overflow:auto">
                <table class="table">
                    <thead><tr><th>Platform</th><th>Arah</th><th>Status</th><th class="table-num">Berjaya</th><th class="table-num">Gagal</th></tr></thead>
                    <tbody id="syncLogTable"><tr><td colspan="5"><div class="empty"><div class="empty-text">Tekan Muat untuk log.</div></div></td></tr></tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
const ORDER_BADGE = {
    draft: 'neutral', pending: 'warning', confirmed: 'info', paid: 'success',
    processing: 'info', packed: 'info', shipped: 'brand', out_for_delivery: 'brand',
    delivered: 'success', cancelled: 'danger', refunded: 'neutral',
    partially_refunded: 'warning', on_hold: 'warning', failed: 'danger',
};
const ORDER_ACTIONS = ['confirmed', 'processing', 'packed', 'shipped', 'delivered', 'cancelled'];

document.querySelectorAll('[data-tab]').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('[data-tab]').forEach(t => t.setAttribute('aria-selected', 'false'));
        tab.setAttribute('aria-selected', 'true');
        document.querySelectorAll('[data-panel]').forEach(p => p.hidden = p.dataset.panel !== tab.dataset.tab);
    });
});

async function loadAll() {
    const ok = await App.loadSession();
    if (!ok) { location.href = '/login'; return; }
    await Promise.all([loadNeeds(), loadSummary(), loadChannels(), loadSyncLogs()]);
}

async function loadSummary() {
    try {
        const r = await App.api.get('/api/v1/orders/summary');
        const d = r.data?.data ?? r.data ?? {};
        App.$('#sOrders').textContent = App.number(d.jumlah_pesanan ?? 0);
        App.$('#sSales').textContent = App.rupiah(d.jumlah_jualan ?? 0);
        App.$('#sUnpaid').textContent = App.rupiah(d.belum_bayar ?? 0);
    } catch (e) {
        App.toast(e.message, 'error');
    }
}

async function loadNeeds() {
    try {
        const r = await App.api.get('/api/v1/orders/needs-action?limit=50');
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#sNeeds').textContent = App.number(rows.length);

        App.$('#needsTable').innerHTML = rows.length ? rows.map(o => `
            <tr>
                <td class="mono text-xs">${App.escapeHtml(o.order_no ?? ('#' + o.id))}</td>
                <td class="text-xs">${App.escapeHtml(o.platform ?? '—')}</td>
                <td class="table-num">${App.rupiah(o.jumlah ?? 0)}</td>
                <td><span class="badge badge-${ORDER_BADGE[o.status] ?? 'neutral'}">${App.escapeHtml(o.status ?? '—')}</span></td>
                <td class="text-xs text-muted">${App.escapeHtml(o.lama ?? '—')}</td>
                <td>
                    <button class="btn btn-sm" onclick="showTimeline(${o.id}, '${App.escapeHtml(o.order_no ?? '')}')">Timeline</button>
                    <button class="btn btn-sm" onclick="quickStatus(${o.id}, 'confirmed')">Sahkan</button>
                </td>
            </tr>
        `).join('') : '<tr><td colspan="6"><div class="empty"><div class="empty-title">Tiada tindakan tertunggak</div><div class="empty-text">Semua pesanan telah diproses.</div></div></td></tr>';
    } catch (e) {
        App.$('#needsTable').innerHTML = `<tr><td colspan="6"><div class="empty"><div class="empty-text">${App.escapeHtml(e.message)}</div></div></td></tr>`;
    }
}

async function loadOrderList() {
    const params = new URLSearchParams({ per_page: '40' });
    const status = App.$('#orderStatus').value;
    const search = App.$('#orderSearch').value.trim();
    if (status) params.set('status', status);
    if (search) params.set('search', search);

    try {
        const r = await App.api.get('/api/v1/orders?' + params.toString());
        const rows = r.data?.data ?? r.data ?? [];
        const meta = r.data?.meta ?? {};
        App.$('#orderMeta').textContent = rows.length ? `Halaman ${meta.current_page ?? 1} · ${rows.length} daripada ${meta.total ?? rows.length} pesanan.` : '';

        App.$('#orderTable').innerHTML = rows.length ? rows.map(o => `
            <tr>
                <td class="mono text-xs">${App.escapeHtml(o.order_no ?? ('#' + o.id))}</td>
                <td class="text-sm">${App.escapeHtml(o.customer_name ?? '—')}<div class="text-xs text-muted">${App.escapeHtml(o.customer_phone ?? o.customer_email ?? '')}</div></td>
                <td class="text-xs">${App.escapeHtml(o.source_platform ?? o.source ?? '—')}</td>
                <td class="table-num">${App.rupiah(o.total_amount ?? 0)}</td>
                <td><span class="badge badge-${o.payment_status === 'paid' ? 'success' : o.payment_status === 'failed' ? 'danger' : 'warning'}">${App.escapeHtml(o.payment_status ?? '—')}</span></td>
                <td><span class="badge badge-${ORDER_BADGE[o.status] ?? 'neutral'}">${App.escapeHtml(o.status ?? '—')}</span></td>
                <td>
                    <button class="btn btn-sm" onclick="showTimeline(${o.id}, '${App.escapeHtml(o.order_no ?? '')}')">Timeline</button>
                    <select class="select" style="max-width:150px;display:inline-block" aria-label="Tukar status ${App.escapeHtml(o.order_no ?? o.id)}" onchange="changeStatus(${o.id}, this.value)">
                        <option value="">Tukar…</option>
                        ${ORDER_ACTIONS.map(s => `<option value="${s}">${s}</option>`).join('')}
                    </select>
                </td>
            </tr>
        `).join('') : '<tr><td colspan="7"><div class="empty"><div class="empty-title">Tiada pesanan</div><div class="empty-text">Pesanan akan muncul selepas disinkron atau dicipta.</div></div></td></tr>';
    } catch (e) {
        App.$('#orderTable').innerHTML = `<tr><td colspan="7"><div class="empty"><div class="empty-text">${App.escapeHtml(e.message)}</div></div></td></tr>`;
    }
}

async function changeStatus(id, status) {
    if (!status) return;
    try {
        await App.api.post(`/api/v1/orders/${id}/status`, { status });
        App.toast('Status dikemas kini ke ' + status, 'success');
        loadNeeds();
        loadOrderList();
        showTimeline(id, '');
    } catch (e) { App.toast(e.message, 'error'); }
}

async function quickStatus(id, status) {
    try {
        await App.api.post(`/api/v1/orders/${id}/status`, { status });
        App.toast('Pesanan disahkan', 'success');
        loadNeeds();
    } catch (e) { App.toast(e.message, 'error'); }
}

async function showTimeline(id, label) {
    App.$('#timelineCard').hidden = false;
    App.$('#timelineTitle').textContent = 'Timeline Pesanan ' + (label || '#' + id);
    App.$('#timelineOut').innerHTML = '<div class="empty"><div class="empty-text">Memuat…</div></div>';
    try {
        const r = await App.api.get(`/api/v1/orders/${id}/timeline`);
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#timelineOut').innerHTML = rows.length ? `
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Masa</th><th>Peristiwa</th><th>Dari</th><th>Ke</th><th>Oleh</th></tr></thead>
                <tbody>${rows.map(e => `
                    <tr>
                        <td class="text-xs">${App.date(e.created_at)}</td>
                        <td class="text-sm">${App.escapeHtml(e.event_type ?? '—')}${e.description ? `<div class="text-xs text-muted">${App.escapeHtml(e.description)}</div>` : ''}</td>
                        <td class="text-xs">${App.escapeHtml(e.from_value ?? '—')}</td>
                        <td class="text-xs">${App.escapeHtml(e.to_value ?? '—')}</td>
                        <td class="text-xs">${App.escapeHtml(e.actor_type ?? '—')}</td>
                    </tr>`).join('')}</tbody>
            </table></div>` : '<div class="empty"><div class="empty-text">Tiada peristiwa timeline.</div></div>';
        App.$('#timelineCard').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } catch (e) {
        App.$('#timelineOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function loadChannels() {
    try {
        const r = await App.api.get('/api/v1/orders/channels/list');
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#channelList').innerHTML = rows.length ? `
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Platform</th><th>Nama</th><th>Aktif</th><th class="table-num">Selang</th><th>Tarikan Akhir</th></tr></thead>
                <tbody>${rows.map(c => `
                    <tr>
                        <td class="text-sm">${App.escapeHtml(c.platform ?? '—')}</td>
                        <td class="text-sm">${App.escapeHtml(c.display_name ?? '—')}</td>
                        <td><span class="badge badge-${c.is_active ? 'success' : 'neutral'}">${c.is_active ? 'Aktif' : 'Tidak'}</span></td>
                        <td class="table-num">${App.number(c.sync_interval_minutes ?? 0)} min</td>
                        <td class="text-xs">${App.date(c.last_pull_at)}</td>
                    </tr>`).join('')}</tbody>
            </table></div>` : '<div class="empty"><div class="empty-title">Tiada saluran</div><div class="empty-text">Tambah saluran di sebelah kanan.</div></div>';
    } catch (e) {
        App.$('#channelList').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function saveChannel() {
    try {
        await App.api.post('/api/v1/orders/channels', {
            platform: App.$('#chPlatform').value,
            display_name: App.$('#chName').value.trim() || null,
            sync_interval_minutes: Number(App.$('#chInterval').value || 15),
            is_active: App.$('#chActive').checked,
            stock_sync_enabled: App.$('#chStockSync').checked,
        });
        App.$('#channelOut').innerHTML = '<div class="alert alert-success">Saluran disimpan.</div>';
        App.toast('Saluran disimpan', 'success');
        loadChannels();
    } catch (e) {
        App.$('#channelOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function runSync() {
    const platform = App.$('#syncPlatform').value.trim();
    if (!platform) { App.toast('Platform diperlukan', 'error'); return; }
    try {
        const r = await App.api.post('/api/v1/orders/sync', { platform });
        const d = r.data?.data ?? r.data ?? {};
        App.$('#syncOut').innerHTML = `<div class="alert alert-${d.status === 'failed' ? 'danger' : 'success'}">
            Status: ${App.escapeHtml(d.status ?? '—')} · Berjaya ${App.number(d.synced ?? 0)} · Gagal ${App.number(d.failed ?? 0)}
        </div>`;
        loadSyncLogs();
    } catch (e) {
        App.$('#syncOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function loadSyncLogs() {
    try {
        const r = await App.api.get('/api/v1/orders/sync/logs');
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#syncLogTable').innerHTML = rows.length ? rows.map(l => `
            <tr>
                <td class="text-xs">${App.escapeHtml(l.platform ?? '—')}</td>
                <td class="text-xs">${App.escapeHtml(l.direction ?? '—')}</td>
                <td><span class="badge badge-${l.status === 'success' ? 'success' : l.status === 'failed' ? 'danger' : 'warning'}">${App.escapeHtml(l.status ?? '—')}</span></td>
                <td class="table-num">${App.number(l.records_synced ?? 0)}</td>
                <td class="table-num">${App.number(l.records_failed ?? 0)}</td>
            </tr>`).join('') : '<tr><td colspan="5"><div class="empty"><div class="empty-text">Tiada log.</div></div></td></tr>';
    } catch (e) {
        App.$('#syncLogTable').innerHTML = `<tr><td colspan="5"><div class="empty"><div class="empty-text">${App.escapeHtml(e.message)}</div></div></td></tr>`;
    }
}

loadAll();
loadOrderList();
</script>
@endpush
