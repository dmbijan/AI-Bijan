@extends('layouts.app')

@section('title', 'Sales Copilot')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Sales Copilot</h1>
        <p class="page-desc">Brief prospek, analisis balasan dan cadangan susulan.</p>
    </div>
    <button class="btn btn-sm" onclick="loadAll()">Muat Semula</button>
</div>

<div class="grid grid-3 mb-5">
    <div class="stat"><div class="stat-label">Perlu Perhatian</div><div class="stat-value" id="sAttention">—</div></div>
    <div class="stat"><div class="stat-label">Antrian Susulan</div><div class="stat-value" id="sQueue">—</div></div>
    <div class="stat"><div class="stat-label">Brief Dibuka</div><div class="stat-value" id="sBrief">—</div></div>
</div>

<div class="tabs" role="tablist">
    <button class="tab" role="tab" aria-selected="true" data-tab="attention">Perlu Perhatian</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="queue">Antrian Susulan</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="analyze">Analisis Balasan</button>
</div>

<section data-panel="attention">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Prospek Panas Perlu Perhatian</h2>
                <p class="card-subtitle">Skor tinggi tetapi lama tidak dihubungi</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama</th><th>Syarikat</th><th class="table-num">Skor</th><th>Status</th><th>Sentuhan Akhir</th><th>Tindakan</th></tr></thead>
                <tbody id="attentionTable"><tr><td colspan="6"><div class="empty"><div class="empty-text">Memuat…</div></div></td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="card mt-4" id="briefCard" hidden>
        <div class="card-header">
            <div>
                <h2 class="card-title" id="briefTitle">Brief Prospek</h2>
                <p class="card-subtitle">Ringkasan satu halaman</p>
            </div>
        </div>
        <div id="briefOut"></div>
    </div>
</section>

<section data-panel="queue" hidden>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Cadangan Follow-Up</h2>
                <p class="card-subtitle">Prospek dengan kebenaran bersetuju yang layak dihubungi semula</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama</th><th>Syarikat</th><th class="table-num">Skor</th><th>Diam (hari)</th><th>Cadangan Saluran</th><th>Urgensi</th></tr></thead>
                <tbody id="queueTable"><tr><td colspan="6"><div class="empty"><div class="empty-text">Memuat…</div></div></td></tr></tbody>
            </table>
        </div>
    </div>
</section>

<section data-panel="analyze" hidden>
    <div class="grid grid-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Analisis Balasan</h2>
                    <p class="card-subtitle">Uji balasan tanpa mengemas kini rekod prospek</p>
                </div>
            </div>
            <div class="field">
                <label class="label" for="replyText">Teks Balasan</label>
                <textarea class="textarea" id="replyText" placeholder="Terima kasih, saya berminat. Boleh hantar sebut harga?"></textarea>
            </div>
            <button class="btn btn-primary" onclick="analyzeReply()">Analisis</button>
            <div id="analyzeOut" class="mt-3"></div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Panduan Kategori</h2>
                    <p class="card-subtitle">Kategori yang dikenal pasti oleh enjin</p>
                </div>
            </div>
            <p class="text-sm text-muted">
                Analisis membezakan minat, tidak berminat, minta maklumat, tarik diri dan
                perlu campur tangan manusia. Negasi diutamakan supaya "not interested"
                tidak disalah anggap sebagai minat.
            </p>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
const ATTENTION_BADGE = { approved: 'info', contacted: 'warning', scored: 'brand' };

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
    await Promise.all([loadAttention(), loadQueue()]);
}

async function loadAttention() {
    try {
        const r = await App.api.get('/api/v1/sales-copilot/requires-attention?limit=20');
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#sAttention').textContent = App.number(rows.length);

        App.$('#attentionTable').innerHTML = rows.length ? rows.map(p => {
            const nama = [p.first_name, p.last_name].filter(Boolean).join(' ');
            return `
            <tr>
                <td class="text-sm">${App.escapeHtml(nama || '—')}</td>
                <td class="text-sm text-muted">${App.escapeHtml(p.company ?? '—')}</td>
                <td class="table-num">${App.number(p.score ?? 0)}</td>
                <td><span class="badge badge-${ATTENTION_BADGE[p.status] ?? 'neutral'}">${App.escapeHtml(p.status ?? '—')}</span></td>
                <td class="text-xs">${App.date(p.last_touched_at)}</td>
                <td><button class="btn btn-sm" onclick="showBrief(${p.id})">Brief</button></td>
            </tr>`;
        }).join('') : '<tr><td colspan="6"><div class="empty"><div class="empty-title">Tiada prospek menunggu</div><div class="empty-text">Semua prospek panas telah dihubungi baru-baru ini.</div></div></td></tr>';
    } catch (e) {
        App.$('#attentionTable').innerHTML = `<tr><td colspan="6"><div class="empty"><div class="empty-text">${App.escapeHtml(e.message)}</div></div></td></tr>`;
    }
}

async function showBrief(id) {
    App.$('#briefCard').hidden = false;
    App.$('#briefOut').innerHTML = '<div class="empty"><div class="empty-text">Memuat…</div></div>';
    try {
        const r = await App.api.get(`/api/v1/sales-copilot/brief/${id}`);
        const d = r.data?.data ?? r.data ?? {};
        const p = d.prospect ?? {};
        const skor = d.skor ?? {};
        const consent = d.consent ?? {};
        const signals = d.isyarat ?? [];
        const timeline = d.timeline ?? [];
        App.$('#briefTitle').textContent = 'Brief — ' + (p.nama || 'Prospek');
        App.$('#sBrief').textContent = App.number((Number(App.$('#sBrief').textContent) || 0) + 1);

        App.$('#briefOut').innerHTML = `
            <div class="grid grid-3 mb-4">
                <div class="stat"><div class="stat-label">Skor</div><div class="stat-value">${App.number(skor.nilai ?? 0)}</div></div>
                <div class="stat"><div class="stat-label">Label</div><div class="stat-value text-sm">${App.escapeHtml(skor.label ?? '—')}</div></div>
                <div class="stat"><div class="stat-label">Status</div><div class="stat-value text-sm">${App.escapeHtml(p.status ?? '—')}</div></div>
            </div>
            <div class="table-wrap mb-4"><table class="table">
                <tbody>
                    <tr><td class="text-xs text-muted">Syarikat</td><td>${App.escapeHtml(p.syarikat ?? '—')}</td></tr>
                    <tr><td class="text-xs text-muted">Jawatan</td><td>${App.escapeHtml(p.jawatapan ?? '—')}</td></tr>
                    <tr><td class="text-xs text-muted">E-mel</td><td class="mono text-xs">${App.escapeHtml(p.email ?? '—')}</td></tr>
                    <tr><td class="text-xs text-muted">Telefon</td><td class="mono text-xs">${App.escapeHtml(p.telefon ?? '—')}</td></tr>
                    <tr><td class="text-xs text-muted">Persetujuan</td><td>${App.escapeHtml(consent.status ?? '—')}</td></tr>
                </tbody>
            </table></div>
            <h3 class="card-title mb-4">Isyarat</h3>
            ${signals.length ? `<ul class="text-sm">${signals.map(s => `<li>${App.escapeHtml(s.label ?? s.jenis ?? '')}</li>`).join('')}</ul>` : '<p class="text-sm text-muted">Tiada isyarat terkumpul.</p>'}
            <h3 class="card-title mt-4 mb-4">Timeline Terkini</h3>
            ${timeline.length ? `<div class="table-wrap"><table class="table">
                <thead><tr><th>Tarikh</th><th>Kempen</th><th>Saluran</th><th>Dibuka</th><th>Dibalas</th></tr></thead>
                <tbody>${timeline.map(t => `
                    <tr>
                        <td class="text-xs">${App.date(t.tarikh)}</td>
                        <td class="text-xs">${App.escapeHtml(t.kempen ?? '—')}</td>
                        <td class="text-xs">${App.escapeHtml(t.channel ?? '—')}</td>
                        <td class="text-xs">${t.dibuka ? 'Ya' : 'Tidak'}</td>
                        <td class="text-xs">${t.dibalas ? 'Ya' : 'Tidak'}</td>
                    </tr>`).join('')}</tbody>
            </table></div>` : '<p class="text-sm text-muted">Tiada mesej dalam sejarah.</p>'}`;
        App.$('#briefCard').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } catch (e) {
        App.$('#briefOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

async function loadQueue() {
    try {
        const r = await App.api.get('/api/v1/sales-copilot/follow-up-queue?limit=20');
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#sQueue').textContent = App.number(rows.length);

        App.$('#queueTable').innerHTML = rows.length ? rows.map(q => `
            <tr>
                <td class="text-sm">${App.escapeHtml(q.nama ?? '—')}</td>
                <td class="text-sm text-muted">${App.escapeHtml(q.syarikat ?? '—')}</td>
                <td class="table-num">${App.number(q.skor ?? 0)}</td>
                <td class="table-num">${App.number(q.diam_sejak_hari ?? 0)}</td>
                <td class="text-xs">${App.escapeHtml(q.cadangan_saluran ?? '—')}</td>
                <td><span class="badge badge-${q.urgensi === 'tinggi' ? 'danger' : q.urgensi === 'sederhana' ? 'warning' : 'neutral'}">${App.escapeHtml(q.urgensi ?? '—')}</span></td>
            </tr>`).join('') : '<tr><td colspan="6"><div class="empty"><div class="empty-title">Antrian kosong</div><div class="empty-text">Tiada prospek yang perlu disusuli hari ini.</div></div></td></tr>';
    } catch (e) {
        App.$('#queueTable').innerHTML = `<tr><td colspan="6"><div class="empty"><div class="empty-text">${App.escapeHtml(e.message)}</div></div></td></tr>`;
    }
}

async function analyzeReply() {
    const reply = App.$('#replyText').value.trim();
    if (!reply) { App.toast('Teks balasan diperlukan', 'error'); return; }
    try {
        const r = await App.api.post('/api/v1/sales-copilot/analyze-reply', { reply });
        const d = r.data?.data ?? r.data ?? {};
        App.$('#analyzeOut').innerHTML = `
            <div class="grid grid-2">
                <div class="stat"><div class="stat-label">Kategori</div><div class="stat-value text-sm">${App.escapeHtml(d.category ?? '—')}</div></div>
                <div class="stat"><div class="stat-label">Keyakinan</div><div class="stat-value">${Math.round(Number(d.confidence ?? 0) * 100)}%</div></div>
            </div>
            <p class="text-sm text-muted mt-3">${d.needs_human ? 'Perlu campur tangan manusia.' : 'Boleh diproses automatik.'}</p>
            ${(d.matched ?? []).length ? `<p class="text-xs mt-2">Padanan: ${d.matched.map(m => App.escapeHtml(m)).join(', ')}</p>` : ''}`;
    } catch (e) {
        App.$('#analyzeOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

loadAll();
</script>
@endpush
