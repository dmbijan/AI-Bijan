@extends('layouts.app')

@section('title', 'Peringatan')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Peringatan</h1>
        <p class="page-desc">Kotak masuk AI, ringkasan, jadual berulang dan katalog jenis.</p>
    </div>
    <button class="btn btn-sm" onclick="loadAll()">Muat Semula</button>
</div>

<div class="grid grid-4 mb-5">
    <div class="stat"><div class="stat-label">Aktif</div><div class="stat-value" id="sActive">—</div></div>
    <div class="stat"><div class="stat-label">Lewat</div><div class="stat-value" id="sLate">—</div></div>
    <div class="stat"><div class="stat-label">Belum Dibaca</div><div class="stat-value" id="sUnread">—</div></div>
    <div class="stat"><div class="stat-label">Selesai</div><div class="stat-value" id="sDone">—</div></div>
</div>

<div class="tabs" role="tablist">
    <button class="tab" role="tab" aria-selected="true" data-tab="inbox">Kotak Masuk</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="list">Semua Peringatan</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="schedules">Jadual</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="types">Jenis</button>
</div>

<section data-panel="inbox">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Kotak Masuk AI</h2>
                <p class="card-subtitle">Peringatan paling penting yang dikumpul oleh AI</p>
            </div>
            <div class="checkbox" style="margin:0">
                <input type="checkbox" id="inboxUnread" checked onchange="loadInbox()">
                <label for="inboxUnread">Belum dibaca sahaja</label>
            </div>
        </div>
        <div id="inboxOut"><div class="empty"><div class="empty-text">Memuat…</div></div></div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <div>
                <h2 class="card-title">Eskalasi</h2>
                <p class="card-subtitle">Naik taraf peringatan lewat dan hantar semula</p>
            </div>
            <button class="btn btn-sm btn-primary" onclick="runEscalate()">Eskalasi Lewat</button>
        </div>
        <div id="escalateOut"></div>
    </div>
</section>

<section data-panel="list" hidden>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Semua Peringatan</h2>
                <p class="card-subtitle">Tapis ikut status, keutamaan atau jenis</p>
            </div>
        </div>
        <div class="row">
            <div class="field" style="min-width:160px">
                <label class="label" for="remStatus">Status</label>
                <select class="select" id="remStatus" onchange="loadReminders()">
                    <option value="">Semua</option>
                    <option value="pending">Menunggu</option>
                    <option value="snoozed">Ditunda</option>
                    <option value="sent">Dihantar</option>
                    <option value="acknowledged">Disahkan</option>
                    <option value="completed">Selesai</option>
                    <option value="dismissed">Dibuang</option>
                </select>
            </div>
            <div class="field" style="min-width:160px">
                <label class="label" for="remPriority">Keutamaan</label>
                <select class="select" id="remPriority" onchange="loadReminders()">
                    <option value="">Semua</option>
                    <option value="low">Rendah</option>
                    <option value="normal">Biasa</option>
                    <option value="high">Tinggi</option>
                    <option value="urgent">Segera</option>
                </select>
            </div>
            <div class="field" style="flex:1;min-width:160px">
                <label class="label" for="remType">Jenis</label>
                <input class="input" id="remType" type="text" placeholder="cth. invoice_overdue" onkeydown="if(event.key==='Enter')loadReminders()">
            </div>
            <div class="field" style="align-self:flex-end">
                <button class="btn" onclick="loadReminders()">Tapis</button>
            </div>
        </div>
        <div class="table-wrap mt-3">
            <table class="table">
                <thead>
                    <tr><th>Tajuk</th><th>Jenis</th><th>Keutamaan</th><th>Tarikh Akhir</th><th>Status</th><th>Tindakan</th></tr>
                </thead>
                <tbody id="remTable"><tr><td colspan="6"><div class="empty"><div class="empty-text">Memuat…</div></div></td></tr></tbody>
            </table>
        </div>
    </div>
</section>

<section data-panel="schedules" hidden>
    <div class="grid grid-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Jadual Berulang</h2>
                    <p class="card-subtitle">Peringatan yang dijana mengikut jadual</p>
                </div>
                <button class="btn btn-sm" onclick="runSchedules()">Jalankan Sekarang</button>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nama</th><th>Jenis</th><th>Kekerapan</th><th>Masa</th><th>Status</th></tr></thead>
                    <tbody id="schedTable"><tr><td colspan="5"><div class="empty"><div class="empty-text">Memuat…</div></div></td></tr></tbody>
                </table>
            </div>
            <div id="schedOut" class="mt-3"></div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Cipta Jadual</h2>
                    <p class="card-subtitle">Jana peringatan secara automatik</p>
                </div>
            </div>
            <div class="field">
                <label class="label" for="schName">Nama Jadual</label>
                <input class="input" id="schName" type="text" placeholder="Semakan Tunai Harian">
            </div>
            <div class="field">
                <label class="label" for="schType">Jenis Peringatan (key)</label>
                <input class="input" id="schType" type="text" placeholder="cth. payment_due">
            </div>
            <div class="field">
                <label class="label" for="schFrequency">Kekerapan</label>
                <select class="select" id="schFrequency">
                    <option value="once">Sekali</option>
                    <option value="daily" selected>Harian</option>
                    <option value="weekly">Mingguan</option>
                    <option value="monthly">Bulanan</option>
                    <option value="quarterly">Suku Tahunan</option>
                    <option value="annually">Tahunan</option>
                </select>
            </div>
            <div class="field">
                <label class="label" for="schTime">Masa</label>
                <input class="input" id="schTime" type="time" value="09:00">
            </div>
            <button class="btn btn-primary" onclick="createSchedule()">Simpan Jadual</button>
            <div id="schCreateOut" class="mt-3"></div>
        </div>
    </div>
</section>

<section data-panel="types" hidden>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Katalog Jenis Peringatan</h2>
                <p class="card-subtitle">Jenis lalai boleh dijana automatik</p>
            </div>
            <button class="btn btn-sm" onclick="generateTypes()">Jana Katalog Lalai</button>
        </div>
        <div id="typesOut"><div class="empty"><div class="empty-text">Memuat…</div></div></div>
      </div>
</section>
@endsection

@push('scripts')
<script>
const REM_BADGE = {
    pending: 'warning', snoozed: 'info', sent: 'info', acknowledged: 'brand',
    completed: 'success', cancelled: 'neutral', dismissed: 'neutral',
};
const PRIORITY_BADGE = { low: 'neutral', normal: 'info', high: 'warning', urgent: 'danger' };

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
    await Promise.all([loadSummary(), loadInbox(), loadReminders(), loadSchedules(), loadTypes()]);
}

async function loadSummary() {
    try {
        const r = await App.api.get('/api/v1/reminders/summary');
        const d = r.data?.data ?? r.data ?? {};
        App.$('#sActive').textContent = App.number(d.aktif ?? 0);
        App.$('#sLate').textContent = App.number(d.lewat ?? 0);
        App.$('#sUnread').textContent = App.number(d.kotak_masuk_belum_dibaca ?? 0);
        App.$('#sDone').textContent = App.number(d.selesai ?? 0);
    } catch (e) {
        App.toast(e.message, 'error');
    }
}

async function loadInbox() {
    const unread = App.$('#inboxUnread').checked ? 'true' : 'false';
    try {
        const r = await App.api.get('/api/v1/reminders/inbox/list?unread=' + unread);
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#inboxOut').innerHTML = rows.length ? rows.map(item => `
            <div class="card card-hover mb-4">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">${App.escapeHtml(item.headline ?? 'Peringatan')}</h3>
                        <p class="card-subtitle">${App.escapeHtml(item.summary ?? '')}</p>
                    </div>
                    <span class="badge badge-${PRIORITY_BADGE[item.urgency] ?? 'neutral'}">${App.escapeHtml(item.urgency ?? 'normal')}</span>
                </div>
                ${item.suggested_action ? `<p class="text-sm text-muted mt-2">Cadangan: ${App.escapeHtml(item.suggested_action)}</p>` : ''}
                <div class="row mt-3">
                    ${item.is_read
                        ? '<span class="badge badge-neutral">Telah dibaca</span>'
                        : `<button class="btn btn-sm btn-primary" onclick="markRead(${item.id})">Tanda Dibaca</button>`}
                </div>
            </div>`).join('')
            : '<div class="empty"><div class="empty-title">Kotak masuk kosong</div><div class="empty-text">Tiada peringatan belum dibaca.</div></div>';
    } catch (e) {
        App.$('#inboxOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function markRead(id) {
    try {
        await App.api.post(`/api/v1/reminders/inbox/${id}/read`);
        App.toast('Ditanda dibaca', 'success');
        loadInbox();
        loadSummary();
    } catch (e) { App.toast(e.message, 'error'); }
}

async function runEscalate() {
    try {
        const r = await App.api.post('/api/v1/reminders/escalate');
        const d = r.data?.data ?? r.data ?? {};
        App.$('#escalateOut').innerHTML = `<div class="alert alert-success">${App.number(d.dileskalakan ?? 0)} peringatan dinaik taraf.</div>`;
        loadSummary();
    } catch (e) {
        App.$('#escalateOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function loadReminders() {
    const params = new URLSearchParams();
    const status = App.$('#remStatus').value;
    const priority = App.$('#remPriority').value;
    const type = App.$('#remType').value.trim();
    if (status) params.set('status', status);
    if (priority) params.set('priority', priority);
    if (type) params.set('type_key', type);

    try {
        const r = await App.api.get('/api/v1/reminders?' + params.toString());
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#remTable').innerHTML = rows.length ? rows.map(rem => `
            <tr>
                <td class="text-sm">${App.escapeHtml(rem.title ?? rem.subject_label ?? '—')}</td>
                <td class="mono text-xs">${App.escapeHtml(rem.type_key ?? '—')}</td>
                <td><span class="badge badge-${PRIORITY_BADGE[rem.priority] ?? 'neutral'}">${App.escapeHtml(rem.priority ?? '—')}</span></td>
                <td class="text-xs">${App.date(rem.due_at)}</td>
                <td><span class="badge badge-${REM_BADGE[rem.status] ?? 'neutral'}">${App.escapeHtml(rem.status ?? '—')}</span></td>
                <td>
                    ${['pending', 'snoozed', 'sent'].includes(rem.status)
                        ? `<button class="btn btn-sm" onclick="completeReminder(${rem.id})">Selesai</button>
                           <button class="btn btn-sm" onclick="snoozeReminder(${rem.id})">Tunda 1j</button>`
                        : '—'}
                </td>
            </tr>`).join('') : '<tr><td colspan="6"><div class="empty"><div class="empty-title">Tiada peringatan</div><div class="empty-text">Tiada rekod sepadan dengan tapisan.</div></div></td></tr>';
    } catch (e) {
        App.$('#remTable').innerHTML = `<tr><td colspan="6"><div class="empty"><div class="empty-text">${App.escapeHtml(e.message)}</div></div></td></tr>`;
    }
}

async function completeReminder(id) {
    try {
        await App.api.post(`/api/v1/reminders/${id}/complete`);
        App.toast('Peringatan selesai', 'success');
        loadReminders();
        loadSummary();
    } catch (e) { App.toast(e.message, 'error'); }
}

async function snoozeReminder(id) {
    try {
        await App.api.post(`/api/v1/reminders/${id}/snooze`, { minutes: 60 });
        App.toast('Ditunda 1 jam', 'success');
        loadReminders();
    } catch (e) { App.toast(e.message, 'error'); }
}

async function loadSchedules() {
    try {
        const r = await App.api.get('/api/v1/reminders/schedules/list');
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#schedTable').innerHTML = rows.length ? rows.map(s => `
            <tr>
                <td class="text-sm">${App.escapeHtml(s.name ?? '—')}</td>
                <td class="mono text-xs">${App.escapeHtml(s.type_key ?? '—')}</td>
                <td class="text-xs">${App.escapeHtml(s.frequency ?? '—')}</td>
                <td class="text-xs">${App.escapeHtml(s.time_of_day ?? '—')}</td>
                <td><span class="badge badge-${s.is_active ? 'success' : 'neutral'}">${s.is_active ? 'Aktif' : 'Tidak'}</span></td>
            </tr>`).join('') : '<tr><td colspan="5"><div class="empty"><div class="empty-text">Tiada jadual.</div></div></td></tr>';
    } catch (e) {
        App.$('#schedTable').innerHTML = `<tr><td colspan="5"><div class="empty"><div class="empty-text">${App.escapeHtml(e.message)}</div></div></td></tr>`;
    }
}

async function createSchedule() {
    const name = App.$('#schName').value.trim();
    const type = App.$('#schType').value.trim();
    if (!name || !type) { App.toast('Nama dan jenis diperlukan', 'error'); return; }
    try {
        await App.api.post('/api/v1/reminders/schedules', {
            type_key: type,
            name,
            frequency: App.$('#schFrequency').value,
            time_of_day: App.$('#schTime').value || null,
        });
        App.$('#schCreateOut').innerHTML = '<div class="alert alert-success">Jadual disimpan.</div>';
        App.toast('Jadual disimpan', 'success');
        loadSchedules();
    } catch (e) {
        App.$('#schCreateOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function runSchedules() {
    try {
        const r = await App.api.post('/api/v1/reminders/schedules/run');
        App.$('#schedOut').innerHTML = `<div class="alert alert-success">Jadual dijalankan.</div>`;
        loadSchedules();
        loadSummary();
    } catch (e) {
        App.$('#schedOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function loadTypes() {
    try {
        const r = await App.api.get('/api/v1/reminders/types');
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#typesOut').innerHTML = rows.length ? `
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Nama</th><th>Key</th><th>Kategori</th><th>Keutamaan Lalai</th><th>Lead (jam)</th><th>Aktif</th></tr></thead>
                <tbody>${rows.map(t => `
                    <tr>
                        <td class="text-sm">${App.escapeHtml(t.name ?? '—')}</td>
                        <td class="mono text-xs">${App.escapeHtml(t.key ?? '—')}</td>
                        <td class="text-xs">${App.escapeHtml(t.category ?? '—')}</td>
                        <td><span class="badge badge-${PRIORITY_BADGE[t.default_priority] ?? 'neutral'}">${App.escapeHtml(t.default_priority ?? '—')}</span></td>
                        <td class="table-num">${App.number(t.default_lead_hours ?? 0)}</td>
                        <td>${t.is_active ? 'Ya' : 'Tidak'}</td>
                    </tr>`).join('')}</tbody>
            </table></div>` : '<div class="empty"><div class="empty-title">Katalog kosong</div><div class="empty-text">Tekan Jana Katalog Lalai untuk mula.</div></div>';
    } catch (e) {
        App.$('#typesOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function generateTypes() {
    try {
        const r = await App.api.post('/api/v1/reminders/types/generate');
        const d = r.data?.data ?? r.data ?? {};
        App.toast((d.dicipta ?? 0) + ' jenis dicipta', 'success');
        loadTypes();
    } catch (e) {
        App.$('#typesOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

loadAll();
</script>
@endpush
