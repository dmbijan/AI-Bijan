@extends('layouts.app')

@section('title', 'Brain Hub')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Brain Hub</h1>
        <p class="page-desc">Insight, ramalan dan cadangan AI.</p>
    </div>
    <button class="btn btn-sm" onclick="loadAll()">Muat Semula</button>
</div>

<div class="tabs" role="tablist">
    <button class="tab" role="tab" aria-selected="true" data-tab="insights">Insight</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="forecast">Ramalan</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="recs">Cadangan</button>
    <button class="tab" role="tab" aria-selected="false" data-tab="brain">Business Brain</button>
</div>

<section data-panel="insights">
    <div class="grid grid-2" id="insightGrid"><div class="skeleton" style="height:120px"></div></div>
</section>

<section data-panel="forecast" hidden>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Jana Ramalan</h2>
                <p class="card-subtitle">Masukkan ID metrik</p>
            </div>
        </div>
        <div class="row">
            <input class="input" id="metricId" type="number" placeholder="ID metrik" aria-label="ID metrik" style="max-width:200px">
            <button class="btn btn-primary" onclick="generateForecast()">Jana</button>
        </div>
        <div id="forecastOut" class="mt-4"></div>
    </div>
</section>

<section data-panel="recs" hidden>
    <div class="grid grid-2" id="recGrid"><div class="skeleton" style="height:120px"></div></div>
</section>

<section data-panel="brain" hidden>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Business Brain</h2>
                <p class="card-subtitle">What every AI call knows about this business. Fill this in once — all agents use it.</p>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="field">
                <label class="label" for="brainName">Business name</label>
                <input class="input" id="brainName" maxlength="200" placeholder="e.g. Kedai Bunga Melati">
            </div>
            <div class="field">
                <label class="label" for="brainIndustry">Industry</label>
                <input class="input" id="brainIndustry" maxlength="80" placeholder="e.g. florist">
            </div>
            <div class="field">
                <label class="label" for="brainModel">Business model</label>
                <input class="input" id="brainModel" maxlength="80" placeholder="e.g. retail / online / services">
            </div>
            <div class="field">
                <label class="label" for="brainTone">Tone</label>
                <input class="input" id="brainTone" maxlength="40" placeholder="e.g. friendly / formal">
            </div>
        </div>

        <div class="field">
            <label class="label" for="brainProducts">Products or services (one per line)</label>
            <textarea class="textarea" id="brainProducts" rows="3" placeholder="Ros merah&#10;Bunga kahwin"></textarea>
        </div>

        <div class="field">
            <label class="label" for="brainInstructions">Standing instructions for AI</label>
            <textarea class="textarea" id="brainInstructions" rows="3" maxlength="3000" placeholder="e.g. Always quote prices in RM. Never promise delivery dates."></textarea>
        </div>

        <div class="row">
            <button class="btn btn-primary" id="brainSave">Save</button>
            <button class="btn" id="brainPreviewBtn">Preview what AI sees</button>
        </div>

        <div id="brainPreview" class="mt-4"></div>
    </div>
</section>
@endsection

@push('scripts')
<script>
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
    await Promise.all([loadInsights(), loadRecommendations(), loadBrainProfile()]);
}

// ===== Business Brain (T-251) =====

async function loadBrainProfile() {
    try {
        const r = await App.api.get('/api/v1/ai-gateway/brain');
        const block = r.data?.data?.block ?? '';
        if (!block) return;

        // Profil dipaparkan sebagai teks blok; isi medan dari profil tersimpan.
        const p = await App.api.get('/api/v1/ai-agents/business-profile').catch(() => null);
        const d = p?.data?.data ?? {};
        App.$('#brainName').value = d.business_name ?? '';
        App.$('#brainIndustry').value = d.industry_code ?? '';
        App.$('#brainModel').value = d.business_model ?? '';
        App.$('#brainTone').value = d.tone_pref ?? '';
        App.$('#brainProducts').value = (d.products ?? []).join('\n');
        App.$('#brainInstructions').value = d.custom_instructions ?? '';
        renderBrainPreview(r.data?.data);
    } catch { /* panel kekal kosong */ }
}

function renderBrainPreview(d) {
    if (!d) return;
    const src = (d.sources ?? []).map(s => `${s.type}${s.items ? ` (${s.items})` : ''}`).join(', ') || 'nothing yet';
    App.$('#brainPreview').innerHTML = `
        <div class="alert ${d.has_context ? 'alert-info' : 'alert-warning'}">
            ${d.has_context
                ? `AI currently receives ${d.chars} characters (~${d.tokens} tokens) of business context: ${App.escapeHtml(src)}.`
                : 'No business context yet — fill the fields above so AI answers with your business in mind.'}
        </div>
        ${d.block ? `<pre class="mono" style="max-height:320px;overflow:auto;white-space:pre-wrap">${App.escapeHtml(d.block)}</pre>` : ''}`;
}

App.$('#brainSave')?.addEventListener('click', async () => {
    const body = {
        business_name: App.$('#brainName').value.trim(),
        industry_code: App.$('#brainIndustry').value.trim(),
        business_model: App.$('#brainModel').value.trim(),
        tone_pref: App.$('#brainTone').value.trim(),
        products: App.$('#brainProducts').value.split('\n').map(s => s.trim()).filter(Boolean),
        custom_instructions: App.$('#brainInstructions').value.trim(),
    };

    try {
        await App.api.put('/api/v1/ai-gateway/brain/profile', body);
        App.toast('Business Brain saved', 'success');
        const r = await App.api.get('/api/v1/ai-gateway/brain');
        renderBrainPreview(r.data?.data);
    } catch (e) {
        App.toast(e.message, 'error');
    }
});

App.$('#brainPreviewBtn')?.addEventListener('click', async () => {
    try {
        const q = App.$('#brainInstructions').value.slice(0, 200);
        const r = await App.api.get(`/api/v1/ai-gateway/brain?query=${encodeURIComponent(q)}`);
        renderBrainPreview(r.data?.data);
    } catch (e) {
        App.toast(e.message, 'error');
    }
});

async function loadInsights() {
    try {
        const r = await App.api.get('/api/v1/brainhub/insights');
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#insightGrid').innerHTML = rows.length ? rows.map(i => `
            <div class="card card-hover">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">${App.escapeHtml(i.title ?? i.insight_type ?? '—')}</h3>
                        <p class="card-subtitle">${App.escapeHtml(i.category ?? '')}</p>
                    </div>
                    <span class="badge badge-${i.impact_level === 'high' || i.impact_level === 'critical' ? 'danger' : 'info'}">${App.escapeHtml(i.impact_level ?? 'info')}</span>
                </div>
                <p class="card-body text-sm">${App.escapeHtml((i.description ?? '').slice(0, 160))}</p>
                <div class="card-footer">
                    <span class="badge badge-neutral">Kepastian: ${(Number(i.confidence_score ?? 0) * 100).toFixed(0)}%</span>
                </div>
            </div>
        `).join('') : '<div class="card"><div class="empty"><div class="empty-title">Tiada insight</div><div class="empty-text">AI akan menjana insight daripada data anda.</div></div></div>';
    } catch (e) {
        App.$('#insightGrid').innerHTML = `<div class="card"><div class="empty"><div class="empty-text">${App.escapeHtml(e.message)}</div></div></div>`;
    }
}

async function loadRecommendations() {
    try {
        const r = await App.api.get('/api/v1/brainhub/recommendations');
        const rows = r.data?.data ?? r.data ?? [];
        App.$('#recGrid').innerHTML = rows.length ? rows.map(x => `
            <div class="card card-hover">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">${App.escapeHtml(x.title ?? '—')}</h3>
                        <p class="card-subtitle">${App.escapeHtml(x.category ?? '')}</p>
                    </div>
                </div>
                <p class="card-body text-sm">${App.escapeHtml((x.description ?? x.action ?? '').slice(0, 160))}</p>
            </div>
        `).join('') : '<div class="card"><div class="empty"><div class="empty-text">Tiada cadangan.</div></div></div>';
    } catch { /* abaikan */ }
}

async function generateForecast() {
    const id = App.$('#metricId').value;
    if (!id) { App.toast('ID metrik diperlukan', 'error'); return; }

    try {
        const r = await App.api.post(`/api/v1/brainhub/forecasts/metric/${id}/generate`);
        App.$('#forecastOut').innerHTML = `<pre class="mono" style="max-height:300px;overflow:auto">${App.escapeHtml(JSON.stringify(r.data, null, 2))}</pre>`;
        App.toast('Ramalan dijana', 'success');
    } catch (e) {
        App.$('#forecastOut').innerHTML = `<div class="alert alert-danger">${App.escapeHtml(e.message)}</div>`;
    }
}

loadAll();
</script>
@endpush
