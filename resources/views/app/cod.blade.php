@extends('layouts.app')

@section('title', 'COD')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">COD — Bayar Semasa Terima</h1>
        <p class="page-desc">Tetapan COD, pesanan, kutipan dan reconciliation kurier.</p>
    </div>
    <button class="btn btn-sm" onclick="loadAll()">Muat Semula</button>
</div>

<div class="grid grid-4 mb-5">
    <div class="stat"><div class="stat-label">Pesanan COD</div><div class="stat-value" id="sOrders">—</div></div>
    <div class="stat"><div class="stat-label">Dikutip (senarai)</div><div class="stat-value" id="sCollected">—</div></div>
    <div class="stat"><div class="stat-label">Kadar Gagal</div><div class="stat-value" id="sFailure">—</div></div>
    <div class="stat"><div class="stat-label">Status COD</div><div class="stat-value" id="sEnabled">—</div></div>
</div>

<div class="tabs" role="tablist">
    <button class="tab" role="tab" aria-selected="true" data-tab="orders">Pesanan</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="settings">Tetapan</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="collections">Kutipan &amp; Reconciliation</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="analysis">Analisis</button>
</div>

<section data-panel="orders">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Semak Kelayakan Pesanan</h2>
                <p class="card-subtitle">Uji nilai pesanan sebelum dicipta</p>
            </div>
        </div>
        <div class="row">
            <div class="field" style="flex:1;min-width:160px">
                <label class="label" for="checkAmount">Nilai Pesanan (RM)</label>
                <input class="input" id="checkAmount" type="number" min="0" step="0.01" placeholder="120.00">
            </div>
            <div class="field" style="flex:1;min-width:160px">
                <label class="label" for="checkState">Negeri</label>
                <input class="input" id="checkState" type="text" placeholder="Selangor">
            </div>
            <div class="field" style="flex:1;min-width:160px">
                <label class="label" for="checkCourier">Kurier</label>
                <input class="input" id="checkCourier" type="text" placeholder="J&amp;T">
            </div>
            <div class="field" style="align-self:flex-end">
                <button class="btn btn-primary" onclick="checkEligibility()">Semak</button>
            </div>
        </div>
        <div id="checkOut" class="mt-3"></div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <div>
                <h2 class="card-title">Senarai Pesanan COD</h2>
                <p class="card-subtitle">Tapis ikut status atau cari nombor / pelanggan</p>
            </div>
        </div>
        <div class="row">
            <div class="field" style="min-width:180px">
                <label class="label" for="codStatus">Status</label>
                <select class="select" id="codStatus" onchange="loadOrders()">
                    <option value="">Semua</option>
                    <option value="pending">Menunggu</option>
                    <option value="confirmed">Disahkan</option>
                    <option value="dispatched">Dihantar</option>
                    <option value="delivered">Telah Sampai</option>
                    <option value="collected">Dikutip</option>
                    <option value="failed">Gagal</option>
                    <option value="cancelled">Dibatalkan</option>
                    <option value="refunded">Dikembalikan</option>
                </select>
            </div>
            <div class="field" style="flex:1;min-width:220px">
                <label class="label" for="codSearch">Cari</label>
                <input class="input" id="codSearch" type="search" placeholder="COD-2026-00001 / nama / telefon" onkeydown="if(event.key==='Enter')loadOrders()">
            </div>
            <div class="field" style="align-self:flex-end">
                <button class="btn" onclick="loadOrders()">Tapis</button>
            </div>
        </div>
        <div class="table-wrap mt-3">
            <table class="table">
                <thead>
                    <tr><th>No. COD</th><th>Pelanggan</th><th>Negeri</th><th class="table-num">Perlu Kutip</th><th>Kurier</th><th>Status</th><th>Tindakan</th></tr>
                </thead>
                <tbody id="codTable"><tr><td colspan="7"><div class="empty"><div class="empty-text">Memuat…</div></div></td></tr></tbody>
            </table>
        </div>
        <p class="text-xs text-muted mt-3" id="codMeta"></p>
    </div>
</section>

<section data-panel="settings" hidden>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Tetapan COD</h2>
                <p class="card-subtitle">Had nilai, surcaj dan liputan kurier</p>
            </div>
        </div>
        <div class="grid grid-2">
            <div class="checkbox">
                <input type="checkbox" id="codEnabled">
                <label for="codEnabled">Aktifkan COD</label>
            </div>
            <div class="checkbox">
                <input type="checkbox" id="codRequireConfirmation">
                <label for="codRequireConfirmation">Perlu pengesahan pesanan</label>
            </div>
            <div class="checkbox">
                <input type="checkbox" id="codRequireCall">
                <label for="codRequireCall">Perlu panggilan pengesahan</label>
            </div>
        </div>
        <div class="grid grid-2 mt-4">
            <div class="field">
                <label class="label" for="codSurcharge">Surcaj (RM)</label>
                <input class="input" id="codSurcharge" type="number" min="0" step="0.01">
            </div>
            <div class="field">
                <label class="label" for="codMin">Pesanan Minimum (RM)</label>
                <input class="input" id="codMin" type="number" min="0" step="0.01">
            </div>
            <div class="field">
                <label class="label" for="codMax">Pesanan Maksimum (RM)</label>
                <input class="input" id="codMax" type="number" min="0" step="0.01">
            </div>
            <div class="field">
                <label class="label" for="codCouriers">Kurier Dibenarkan (pisah koma)</label>
                <input class="input" id="codCouriers" type="text" placeholder="J&amp;T, Pos Laju, Ninja Van">
            </div>
            <div class="field">
                <label class="label" for="codRegions">Negeri Dikecualikan (pisah koma)</label>
                <input class="input" id="codRegions" type="text" placeholder="Sabah, Sarawak">
            </div>
        </div>
        <button class="btn btn-primary" onclick="saveSettings()">Simpan Tetapan</button>
        <div id="settingsOut" class="mt-3"></div>
    </div>
</section>

<section data-panel="collections" hidden>
    <div class="grid grid-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Rekod Kutipan Harian</h2>
                    <p class="card-subtitle">Batch kutipan daripada kurier</p>
                </div>
            </div>
            <div class="field">
                <label class="label" for="colDate">Tarikh Kutipan</label>
                <input class="input" id="colDate" type="date">
            </div>
            <div class="field">
                <label class="label" for="colCourier">Kurier</label>
                <input class="input" id="colCourier" type="text" placeholder="J&amp;T">
            </div>
            <div class="field">
                <label class="label" for="colCollected">Jumlah Dikutip (RM)</label>
                <input class="input" id="colCollected" type="number" min="0" step="0.01">
            </div>
            <div class="field">
                <label class="label" for="colExpected">Jumlah Dijangka (RM)</label>
                <input class="input" id="colExpected" type="number" min="0" step="0.01">
            </div>
            <div class="grid grid-2">
                <div class="field">
                    <label class="label" for="colOrders">Pesanan Dikutip</label>
                    <input class="input" id="colOrders" type="number" min="0">
                </div>
                <div class="field">
                    <label class="label" for="colFailed">Pesanan Gagal</label>
                    <input class="input" id="colFailed" type="number" min="0">
                </div>
            </div>
            <div class="field">
                <label class="label" for="colNote">Nota</label>
                <textarea class="textarea" id="colNote" placeholder="Catatan kutipan…"></textarea>
            </div>
            <button class="btn btn-primary" onclick="saveCollection()">Rekod Kutipan</button>
            <div id="collectionOut" class="mt-3"></div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Reconciliation</h2>
                    <p class="card-subtitle">Banding dijangka lawan dikutip</p>
                </div>
            </div>
            <div class="row">
                <div class="field" style="flex:1">
                    <label class="label" for="recDate">Tarikh</label>
                    <input class="input" id="recDate" type="date">
                </div>
                <div class="field" style="flex:1">
                    <label class="label" for="recCourier">Kurier (pilihan)</label>
                    <input class="input" id="recCourier" type="text" placeholder="Semua">
                </div>
                <div class="field" style="align-self:flex-end">
                    <button class="btn" onclick="loadReconcile()">Kira</button>
                </div>
            </div>
            <div id="reconcileOut" class="mt-3"><div class="empty"><div class="empty-text">Pilih tarikh untuk reconciliation.</div></div></div>
        </div>
    </div>
</section>

<section data-panel="analysis" hidden>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Analisis Kegagalan COD</h2>
                <p class="card-subtitle">Punca gagal dan prestasi kurier</p>
            </div>
        </div>
        <div class="row">
            <div class="field" style="max-width:180px">
                <label class="label" for="analysisDays">Tempoh (hari)</label>
                <select class="select" id="analysisDays" onchange="loadAnalysis()">
                    <option value="7">7 hari</option>
                    <option value="30" selected>30 hari</option>
                    <option value="90">90 hari</option>
                    <option value="365">365 hari</option>
                </select>
            </div>
        </div>
        <div id="analysisOut" class="mt-3"><div class="empty"><div class="empty-text">Memuat…</div></div></div>
    </div>
</section>
@endsection

@push('scripts')
<script>
const COD_FLOW = {
    pending: ['confirmed', 'cancelled'],
    confirmed: ['dispatched', 'cancelled', 'failed'],
    dispatched: ['delivered', 'failed', 'cancelled'],
    delivered: ['collected', 'failed', 'refunded'],
    collected: ['refunded'],
    failed: [],
    cancelled: [],
    refunded: [],
};
const COD_LABEL = {
    pending: 'Menunggu', confirmed: 'Disahkan', dispatched: 'Dihantar',
    delivered: 'Telah Sampai', collected: 'Dikutip', failed: 'Gagal',
    cancelled: 'Dibatalkan', refunded: 'Dikembalikan',
};
const COD_BADGE = {
    pending: 'warning', confirmed: 'info', dispatched: 'info', delivered: 'brand',
    collected: 'success', failed: 'danger', cancelled: 'neutral', refunded: 'neutral',
};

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
    await Promise.all([loadOrders(), loadSettings(), loadAnalysis()]);
    if (!App.$('#colDate').value) App.$('#colDate').value = new Date().toISOString().slice(0, 10);
    if (!App.$('#recDate').value) App.$('#recDate').value = new Date().toISOString().slice(0, 10);
}

async function loadOrders() {
    const params = new URLSearchParams();
    const status = App.$('#codStatus').value;
    const search = App.$('#codSearch').value.trim();
    if (status) params.set('status', status);
    if (search) params.set('search', search);

    try {
        const r = await App.api.get('/api/v1/cod/orders?' + params.toString());
        const rows = r.data?.data ?? r.data ?? [];
        const total = r.data?.meta?.total ?? rows.length;
        const collected = rows.reduce((sum, o) => sum + Number(o.amount_collected ?? 0), 0);
        App.$('#sOrders').textContent = App.number(total);
        App.$('#sCollected').textContent = App.rupiah(collected);
        App.$('#codMeta').textContent = rows.length ? `Menunjukkan ${rows.length} daripada ${total} pesanan.` : '';

        App.$('#codTable').innerHTML = rows.length ? rows.map(o => {
            const next = COD_FLOW[o.status] ?? [];
            const actions = next.map(s =>
                `<button class="btn btn-sm" onclick="changeCodStatus(${o.id}, '${s}')">${COD_LABEL[s] ?? s}</button>`
            ).join(' ');
            return `
            <tr>
                <td class="mono text-xs">${App.escapeHtml(o.cod_no ?? o.reference_no ?? ('#' + o.id))}</td>
                <td class="text-sm">${App.escapeHtml(o.customer_name ?? '—')}<div class="text-xs text-muted">${App.escapeHtml(o.customer_phone ?? '')}</div></td>
                <td class="text-xs">${App.escapeHtml(o.state ?? '—')}</td>
                <td class="table-num">${App.rupiah(o.amount_to_collect ?? o.total_amount ?? 0)}</td>
                <td class="text-xs">${App.escapeHtml(o.courier ?? '—')}</td>
                <td><span class="badge badge-${COD_BADGE[o.status] ?? 'neutral'}">${App.escapeHtml(COD_LABEL[o.status] ?? o.status ?? '—')}</span></td>
                <td>${actions || '—'}</td>
            </tr>`;
        }).join('') : '<tr><td colspan="7"><div class="empty"><div class="empty-title">Tiada pesanan COD</div><div class="empty-text">Pesanan akan muncul di sini selepas dicipta melalui API atau marketplace.</div></div></td></tr>';
    } catch (e) {
        App.$('#codTable').innerHTML = `<tr><td colspan="7"><div class="empty"><div class="empty-text">${App.escapeHtml(e.message)}</div></div></td></tr>`;
    }
}

async function changeCodStatus(id, status) {
    try {
        await App.api.post(`/api/v1/cod/orders/${id}/status`, { status });
        App.toast('Status dikemas kini', 'success');
        loadOrders();
    } catch (e) { App.toast(e.message, 'error'); }
}

async function checkEligibility() {
    const amount = App.$('#checkAmount').value;
    if (amount === '') { App.toast('Nilai pesanan diperlukan', 'error'); return; }
    try {
        const r = await App.api.post('/api/v1/cod/check', {
            order_amount: Number(amount),
            state: App.$('#checkState').value.trim() || null,
            courier: App.$('#checkCourier').value.trim() || null,
        });
        const d = r.data?.data ?? r.data ?? {};
        const reasons = d.reasons ?? [];
        App.$('#checkOut').innerHTML = `
            <div class="alert alert-${d.allowed ? 'success' : 'danger'}">
                ${d.allowed ? 'COD dibenarkan untuk pesanan ini.' : 'COD tidak dibenarkan:'}
                ${reasons.length ? `<ul class="mt-2">${reasons.map(x => `<li>${App.escapeHtml(x)}</li>`).join('')}</ul>` : ''}
            </div>
            <div class="grid grid-3 mt-3">
                <div class="stat"><div class="stat-label">Surcaj</div><div class="stat-value">${App.rupiah(d.surcharge ?? 0)}</div></div>
                <div class="stat"><div class="stat-label">Perlu Pengesahan</div><div class="stat-value">${d.needs_confirmation ? 'Ya' : 'Tidak'}</div></div>
                <div class="stat"><div class="stat-label">Perlu Panggilan</div><div class="stat-value">${d.needs_call ? 'Ya' : 'Tidak'}</div></div>
            </div>`;
    } catch (e) {
        App.$('#checkOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function loadSettings() {
    try {
        const r = await App.api.get('/api/v1/cod/settings');
        const s = r.data?.data ?? r.data ?? {};
        App.$('#codEnabled').checked = !!s.enabled;
        App.$('#codRequireConfirmation').checked = !!s.require_confirmation;
        App.$('#codRequireCall').checked = !!s.require_call_confirmation;
        App.$('#codSurcharge').value = Number(s.surcharge ?? 0);
        App.$('#codMin').value = Number(s.min_order_amount ?? 0);
        App.$('#codMax').value = Number(s.max_order_amount ?? 0);
        App.$('#codCouriers').value = (s.allowed_couriers ?? []).join(', ');
        App.$('#codRegions').value = (s.excluded_regions ?? []).join(', ');
        App.$('#sEnabled').textContent = s.enabled ? 'Aktif' : 'Tidak Aktif';
    } catch (e) {
        App.$('#settingsOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

function splitList(value) {
    return value.split(',').map(x => x.trim()).filter(Boolean);
}

async function saveSettings() {
    try {
        await App.api.put('/api/v1/cod/settings', {
            enabled: App.$('#codEnabled').checked,
            require_confirmation: App.$('#codRequireConfirmation').checked,
            require_call_confirmation: App.$('#codRequireCall').checked,
            surcharge: Number(App.$('#codSurcharge').value || 0),
            min_order_amount: Number(App.$('#codMin').value || 0),
            max_order_amount: Number(App.$('#codMax').value || 0),
            allowed_couriers: splitList(App.$('#codCouriers').value),
            excluded_regions: splitList(App.$('#codRegions').value),
        });
        App.$('#settingsOut').innerHTML = '<div class="alert alert-success">Tetapan disimpan.</div>';
        App.toast('Tetapan COD disimpan', 'success');
        loadSettings();
    } catch (e) {
        App.$('#settingsOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function saveCollection() {
    const date = App.$('#colDate').value;
    const collected = App.$('#colCollected').value;
    if (!date || collected === '') { App.toast('Tarikh dan jumlah kutipan diperlukan', 'error'); return; }
    try {
        await App.api.post('/api/v1/cod/collections', {
            collection_date: date,
            courier: App.$('#colCourier').value.trim() || null,
            total_collected: Number(collected),
            total_expected: App.$('#colExpected').value === '' ? null : Number(App.$('#colExpected').value),
            orders_collected: App.$('#colOrders').value === '' ? null : Number(App.$('#colOrders').value),
            orders_failed: App.$('#colFailed').value === '' ? null : Number(App.$('#colFailed').value),
            note: App.$('#colNote').value.trim() || null,
        });
        App.$('#collectionOut').innerHTML = '<div class="alert alert-success">Kutipan direkod.</div>';
        App.toast('Kutipan direkod', 'success');
        loadReconcile();
    } catch (e) {
        App.$('#collectionOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function loadReconcile() {
    const date = App.$('#recDate').value || new Date().toISOString().slice(0, 10);
    const courier = App.$('#recCourier').value.trim();
    const params = new URLSearchParams({ date });
    if (courier) params.set('courier', courier);
    try {
        const r = await App.api.get('/api/v1/cod/reconcile?' + params.toString());
        const d = r.data?.data ?? r.data ?? {};
        App.$('#reconcileOut').innerHTML = `
            <div class="grid grid-2">
                <div class="stat"><div class="stat-label">Dijangka</div><div class="stat-value">${App.rupiah(d.dijangka ?? 0)}</div></div>
                <div class="stat"><div class="stat-label">Dikutip</div><div class="stat-value">${App.rupiah(d.dikutip ?? 0)}</div></div>
                <div class="stat"><div class="stat-label">Jurang</div><div class="stat-value">${App.rupiah(d.jurang ?? 0)}</div></div>
                <div class="stat"><div class="stat-label">Kadar Kutipan</div><div class="stat-value">${Number(d.kadar_kutipan ?? 0)}%</div></div>
                <div class="stat"><div class="stat-label">Pesanan</div><div class="stat-value">${App.number(d.jumlah_orders ?? 0)}</div></div>
                <div class="stat"><div class="stat-label">Gagal / Refund</div><div class="stat-value">${App.number(d.orders_gagal ?? 0)} / ${App.rupiah(d.jumlah_refund ?? 0)}</div></div>
            </div>
            <p class="text-xs text-muted mt-3">Tarikh ${App.escapeHtml(d.tarikh ?? date)}${d.courier ? ' · Kurier ' + App.escapeHtml(d.courier) : ''}</p>`;
    } catch (e) {
        App.$('#reconcileOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function loadAnalysis() {
    const days = App.$('#analysisDays').value || 30;
    try {
        const r = await App.api.get('/api/v1/cod/analysis?days=' + encodeURIComponent(days));
        const d = r.data?.data ?? r.data ?? {};
        App.$('#sFailure').textContent = Number(d.failure_rate ?? 0) + '%';
        const reasons = d.by_reason ?? {};
        const couriers = d.by_courier ?? {};
        const reasonRows = Object.keys(reasons).length
            ? Object.entries(reasons).map(([k, v]) => `<tr><td>${App.escapeHtml(k)}</td><td class="table-num">${App.number(v)}</td></tr>`).join('')
            : '<tr><td colspan="2"><div class="empty"><div class="empty-text">Tiada kegagalan direkod.</div></div></td></tr>';
        const courierRows = Object.keys(couriers).length
            ? Object.entries(couriers).map(([k, v]) => `<tr><td>${App.escapeHtml(k)}</td><td class="table-num">${App.number(v)}</td></tr>`).join('')
            : '<tr><td colspan="2"><div class="empty"><div class="empty-text">Tiada data kurier.</div></div></td></tr>';

        App.$('#analysisOut').innerHTML = `
            <div class="grid grid-4 mb-4">
                <div class="stat"><div class="stat-label">Selesai</div><div class="stat-value">${App.number(d.total ?? 0)}</div></div>
                <div class="stat"><div class="stat-label">Gagal</div><div class="stat-value">${App.number(d.failed ?? 0)}</div></div>
                <div class="stat"><div class="stat-label">Kadar Gagal</div><div class="stat-value">${Number(d.failure_rate ?? 0)}%</div></div>
                <div class="stat"><div class="stat-label">Tempoh</div><div class="stat-value">${App.number(d.periode_hari ?? days)} hari</div></div>
            </div>
            <div class="grid grid-2">
                <div class="table-wrap"><table class="table"><thead><tr><th>Punca Gagal</th><th class="table-num">Bilangan</th></tr></thead><tbody>${reasonRows}</tbody></table></div>
                <div class="table-wrap"><table class="table"><thead><tr><th>Kurier</th><th class="table-num">Gagal</th></tr></thead><tbody>${courierRows}</tbody></table></div>
            </div>`;
    } catch (e) {
        App.$('#analysisOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

loadAll();
</script>
@endpush
