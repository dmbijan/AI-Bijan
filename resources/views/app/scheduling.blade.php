@extends('layouts.app')

@section('title', 'Penjadualan')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Penjadualan</h1>
        <p class="page-desc">Pautan tempahan awam, slot tersedia dan routing pasukan.</p>
    </div>
    <button class="btn btn-sm" onclick="loadAll()">Muat Semula</button>
</div>

<div class="grid grid-4 mb-5">
    <div class="stat"><div class="stat-label">Pautan</div><div class="stat-value" id="sLinks">—</div></div>
    <div class="stat"><div class="stat-label">Aktif</div><div class="stat-value" id="sActive">—</div></div>
    <div class="stat"><div class="stat-label">Jumlah Tempahan</div><div class="stat-value" id="sBookings">—</div></div>
    <div class="stat"><div class="stat-label">Strategi Lalai</div><div class="stat-value" id="sStrategy">—</div></div>
</div>

<div class="tabs" role="tablist">
    <button class="tab" role="tab" aria-selected="true" data-tab="links">Pautan</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="create">Cipta Pautan</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="slots">Slot Tersedia</button>
</div>

<section data-panel="links">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pautan Penjadualan</h2>
                <p class="card-subtitle">Halaman tempahan yang boleh dikongsi dengan pelanggan</p>
            </div>
            <div class="field" style="margin:0;max-width:180px">
                <label class="label" for="linkFilter">Tapis</label>
                <select class="select" id="linkFilter" onchange="loadLinks()">
                    <option value="">Semua</option>
                    <option value="1">Aktif sahaja</option>
                    <option value="0">Tidak aktif</option>
                </select>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Tajuk</th><th>Slug</th><th class="table-num">Tempoh</th><th>Zon Masa</th><th>Routing</th><th class="table-num">Tempahan</th><th>Status</th></tr>
                </thead>
                <tbody id="linkTable"><tr><td colspan="7"><div class="empty"><div class="empty-text">Memuat…</div></div></td></tr></tbody>
            </table>
        </div>
    </div>
</section>

<section data-panel="create" hidden>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Cipta Pautan Baharu</h2>
                <p class="card-subtitle">Tetapan asas — jadual ketersediaan boleh dikemas kini kemudian</p>
            </div>
        </div>
        <div class="grid grid-2">
            <div class="field">
                <label class="label" for="newTitle">Tajuk</label>
                <input class="input" id="newTitle" type="text" placeholder="Sesi Perundingan 30 Minit">
            </div>
            <div class="field">
                <label class="label" for="newDescription">Penerangan</label>
                <input class="input" id="newDescription" type="text" placeholder="Sesi dalam talian melalui video">
            </div>
            <div class="field">
                <label class="label" for="newDuration">Tempoh (minit)</label>
                <input class="input" id="newDuration" type="number" min="5" max="480" value="30">
            </div>
            <div class="field">
                <label class="label" for="newInterval">Selang Slot (minit)</label>
                <input class="input" id="newInterval" type="number" min="5" max="240" value="30">
            </div>
            <div class="field">
                <label class="label" for="newNotice">Notis Minimum (minit)</label>
                <input class="input" id="newNotice" type="number" min="0" value="120">
            </div>
            <div class="field">
                <label class="label" for="newTimezone">Zon Masa</label>
                <select class="select" id="newTimezone">
                    <option value="Asia/Kuala_Lumpur" selected>Asia/Kuala Lumpur</option>
                    <option value="Asia/Singapore">Asia/Singapore</option>
                    <option value="Asia/Jakarta">Asia/Jakarta</option>
                    <option value="UTC">UTC</option>
                </select>
            </div>
            <div class="field">
                <label class="label" for="newStrategy">Strategi Routing</label>
                <select class="select" id="newStrategy">
                    <option value="round_robin">Giliran Beratur</option>
                    <option value="least_loaded">Beban Paling Rendah</option>
                    <option value="random">Rawak</option>
                    <option value="skill_match">Padanan Kemahiran</option>
                </select>
            </div>
            <div class="field">
                <label class="label" for="newMaxBooking">Maks Tempahan / Hari</label>
                <input class="input" id="newMaxBooking" type="number" min="1" max="50" value="8">
            </div>
        </div>
        <div class="checkbox">
            <input type="checkbox" id="newRequireName" checked>
            <label for="newRequireName">Wajibkan nama</label>
        </div>
        <div class="checkbox">
            <input type="checkbox" id="newRequirePhone" checked>
            <label for="newRequirePhone">Wajibkan telefon</label>
        </div>
        <div class="checkbox">
            <input type="checkbox" id="newRequireConfirm">
            <label for="newRequireConfirm">Perlu pengesahan sebelum tempahan disahkan</label>
        </div>
        <button class="btn btn-primary mt-3" onclick="createLink()">Cipta Pautan</button>
        <div id="createOut" class="mt-3"></div>
    </div>
</section>

<section data-panel="slots" hidden>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Slot Tersedia</h2>
                <p class="card-subtitle">Lihat slot untuk satu pautan pada tarikh tertentu</p>
            </div>
        </div>
        <div class="row">
            <div class="field" style="min-width:200px">
                <label class="label" for="slotLink">Pautan</label>
                <select class="select" id="slotLink"><option value="">Pilih pautan…</option></select>
            </div>
            <div class="field" style="min-width:180px">
                <label class="label" for="slotDate">Tarikh</label>
                <input class="input" id="slotDate" type="date">
            </div>
            <div class="field" style="align-self:flex-end">
                <button class="btn" onclick="loadSlots()">Lihat Slot</button>
            </div>
        </div>
        <div id="slotOut" class="mt-3"><div class="empty"><div class="empty-text">Pilih pautan dan tarikh.</div></div></div>
    </div>
</section>
@endsection

@push('scripts')
<script>
const ROUTING = {
    round_robin: 'Giliran Beratur', least_loaded: 'Beban Paling Rendah',
    random: 'Rawak', skill_match: 'Padanan Kemahiran',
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
    await loadLinks();
    if (!App.$('#slotDate').value) App.$('#slotDate').value = new Date().toISOString().slice(0, 10);
}

async function loadLinks() {
    const filter = App.$('#linkFilter').value;
    const params = filter ? '?is_active=' + filter : '';
    try {
        const r = await App.api.get('/api/v1/scheduling/links' + params);
        const rows = r.data?.data ?? r.data ?? [];
        const meta = r.data?.meta ?? {};

        App.$('#sLinks').textContent = App.number(rows.length);
        App.$('#sActive').textContent = App.number(rows.filter(l => l.is_active).length);
        App.$('#sBookings').textContent = App.number(rows.reduce((s, l) => s + Number(l.booking_count ?? 0), 0));
        App.$('#sStrategy').textContent = ROUTING[rows[0]?.routing_strategy] ?? '—';

        App.$('#linkTable').innerHTML = rows.length ? rows.map(l => `
            <tr>
                <td class="text-sm">${App.escapeHtml(l.title ?? '—')}</td>
                <td class="mono text-xs">${App.escapeHtml(l.slug ?? '—')}</td>
                <td class="table-num">${App.number(l.duration_minutes ?? 0)} min</td>
                <td class="text-xs">${App.escapeHtml(l.timezone ?? '—')}</td>
                <td class="text-xs">${App.escapeHtml(ROUTING[l.routing_strategy] ?? l.routing_strategy ?? '—')}</td>
                <td class="table-num">${App.number(l.booking_count ?? 0)}</td>
                <td><span class="badge badge-${l.is_active ? 'success' : 'neutral'}">${l.is_active ? 'Aktif' : 'Tidak'}</span></td>
            </tr>`).join('') : '<tr><td colspan="7"><div class="empty"><div class="empty-title">Tiada pautan</div><div class="empty-text">Cipta pautan pertama di tab Cipta Pautan.</div></div></td></tr>';

        const slotOptions = rows.map(l => `<option value="${l.id}">${App.escapeHtml(l.title ?? l.slug)}</option>`).join('');
        const current = App.$('#slotLink').value;
        App.$('#slotLink').innerHTML = '<option value="">Pilih pautan…</option>' + slotOptions;
        if (current) App.$('#slotLink').value = current;
    } catch (e) {
        App.$('#linkTable').innerHTML = `<tr><td colspan="7"><div class="empty"><div class="empty-text">${App.escapeHtml(e.message)}</div></div></td></tr>`;
    }
}

async function createLink() {
    const title = App.$('#newTitle').value.trim();
    if (!title) { App.toast('Tajuk diperlukan', 'error'); return; }
    try {
        const r = await App.api.post('/api/v1/scheduling/links', {
            title,
            description: App.$('#newDescription').value.trim() || null,
            duration_minutes: Number(App.$('#newDuration').value || 30),
            interval_minutes: Number(App.$('#newInterval').value || 30),
            minimum_notice_minutes: Number(App.$('#newNotice').value || 0),
            timezone: App.$('#newTimezone').value,
            routing_strategy: App.$('#newStrategy').value,
            max_bookings_per_day: Number(App.$('#newMaxBooking').value || 1),
            require_name: App.$('#newRequireName').checked,
            require_phone: App.$('#newRequirePhone').checked,
            requires_confirmation: App.$('#newRequireConfirm').checked,
            is_active: true,
        });
        const d = r.data?.data ?? r.data ?? {};
        const url = r.data?.meta?.url ?? '';
        App.$('#createOut').innerHTML = `<div class="alert alert-success">
            Pautan dicipta: <span class="mono">${App.escapeHtml(d.slug ?? '')}</span>
            ${url ? `<div class="mt-2"><a class="btn btn-sm" href="${App.escapeHtml(url)}" target="_blank" rel="noopener">Buka Pautan</a></div>` : ''}
        </div>`;
        App.toast('Pautan dicipta', 'success');
        App.$('#newTitle').value = '';
        loadLinks();
    } catch (e) {
        App.$('#createOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function loadSlots() {
    const id = App.$('#slotLink').value;
    const date = App.$('#slotDate').value;
    if (!id || !date) { App.toast('Pilih pautan dan tarikh', 'error'); return; }
    App.$('#slotOut').innerHTML = '<div class="empty"><div class="empty-text">Memuat…</div></div>';
    try {
        const r = await App.api.get(`/api/v1/scheduling/links/${id}/slots?date=${encodeURIComponent(date)}`);
        const rows = r.data?.data ?? r.data ?? [];
        const meta = r.data?.meta ?? {};
        App.$('#slotOut').innerHTML = rows.length
            ? `<p class="text-sm text-muted mb-4">${App.number(meta.jumlah ?? rows.length)} slot · ${App.escapeHtml(meta.timezone ?? '')}</p>
               <div class="grid grid-4">${rows.map(s => `
                   <div class="stat">
                       <div class="stat-label">${App.escapeHtml(new Date(s.starts_at).toLocaleTimeString('ms-MY', { hour: '2-digit', minute: '2-digit' }))}</div>
                       <div class="stat-value text-sm">${App.escapeHtml(new Date(s.ends_at).toLocaleTimeString('ms-MY', { hour: '2-digit', minute: '2-digit' }))}</div>
                   </div>`).join('')}</div>`
            : '<div class="empty"><div class="empty-title">Tiada slot tersedia</div><div class="empty-text">Tiada ketersediaan pada tarikh ini, atau semua slot telah ditempah.</div></div>';
    } catch (e) {
        App.$('#slotOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

loadAll();
</script>
@endpush
