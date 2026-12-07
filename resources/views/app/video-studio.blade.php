@extends('layouts.app')

@section('title', 'Video Studio')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Video Studio</h1>
        <p class="page-desc">Render from supplied material, or generate a video from a written brief.</p>
    </div>
</div>

<section>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">AI video from a brief</h2>
                <p class="card-subtitle">Describe the video you want. We queue it and show it here when it is ready.</p>
            </div>
        </div>

        <div class="field">
            <label class="label" for="aiPrompt">Brief</label>
            <textarea class="textarea" id="aiPrompt" rows="4" placeholder="A 5-second product teaser for a floral shop, warm morning light, slow push-in on a rose bouquet."></textarea>
        </div>

        <div class="field">
            <label class="label" for="aiFormat">Format</label>
            <select class="select" id="aiFormat">
                <option value="9:16">9:16 — Vertical (Reels / TikTok)</option>
                <option value="16:9">16:9 — Landscape (YouTube)</option>
                <option value="1:1">1:1 — Square (Feed)</option>
            </select>
        </div>

        <button class="btn btn-primary" id="aiBtn" onclick="generateVideo()">Generate</button>
        <p class="field-hint mt-3" id="aiNotice" hidden></p>
    </div>

    <div class="card mt-4" id="aiResult" hidden>
        <div class="card-header">
            <div>
                <h2 class="card-title">Result</h2>
                <p class="card-subtitle" id="aiStatusText">—</p>
            </div>
            <span class="badge badge-neutral" id="aiBadge">queued</span>
        </div>
        <div id="aiPreview"></div>
    </div>
</section>
@endsection

@push('scripts')
<script>
let aiProjectId = null;
let aiTimer = null;

async function generateVideo() {
    const prompt = App.$('#aiPrompt').value.trim();
    const format = App.$('#aiFormat').value;

    if (!prompt) {
        App.toast('Please write a brief first.', 'error');
        return;
    }

    const btn = App.$('#aiBtn');
    App.$('#aiNotice').hidden = true;

    await App.withLoading(btn, async () => {
        try {
            const res = await App.api.post('/api/v1/video-studio/ai', { prompt, format });
            aiProjectId = res.data?.project_id;
            App.$('#aiNotice').hidden = false;
            App.$('#aiNotice').textContent = res.message || 'Queued — we\'ll have it ready shortly.';
            App.$('#aiResult').hidden = false;
            renderAi({ status: 'queued', progress: 0 });
            schedulePoll();
        } catch (e) {
            App.toast(e.message, 'error');
        }
    });
}

function schedulePoll() {
    if (aiTimer) clearTimeout(aiTimer);
    if (!aiProjectId) return;
    aiTimer = setTimeout(pollAi, 4000);
}

async function pollAi() {
    if (!aiProjectId) return;
    try {
        const res = await App.api.get('/api/v1/video-studio/ai/' + aiProjectId);
        const data = res.data || {};
        renderAi(data);

        if (['completed', 'failed'].includes(data.status)) {
            aiProjectId = null;
            return;
        }
        schedulePoll();
    } catch (e) {
        App.toast(e.message, 'error');
    }
}

function renderAi(data) {
    const status = data.status || 'queued';
    const badge = App.$('#aiBadge');
    badge.textContent = status;
    badge.className = 'badge ' + (
        status === 'completed' ? 'badge-success'
        : status === 'failed' ? 'badge-danger'
        : 'badge-warning'
    );

    App.$('#aiStatusText').textContent =
        status === 'completed' ? 'Ready'
        : status === 'failed' ? (data.error_message || 'Generation failed')
        : 'Rendering… ' + (data.progress || 0) + '%';

    const preview = App.$('#aiPreview');
    if (status === 'completed' && data.url) {
        preview.innerHTML = `<div class="video-wrap" style="margin-top:1rem"><video src="${App.escapeHtml(data.url)}" controls playsinline style="width:100%;max-height:520px;border-radius:12px"></video></div>
            <a class="btn btn-sm mt-3" href="${App.escapeHtml(data.url)}" target="_blank" rel="noopener">Open / download</a>`;
    } else if (status === 'failed') {
        preview.innerHTML = `<div class="empty"><div class="empty-text">${App.escapeHtml(data.error_message || 'Generation failed.')}</div></div>`;
    } else {
        preview.innerHTML = '<div class="empty"><div class="empty-text">Queued — we\'ll have it ready shortly.</div></div>';
    }
}

(async function init() {
    const ok = await App.loadSession();
    if (!ok) { location.href = '/login'; }
})();
</script>
@endpush
