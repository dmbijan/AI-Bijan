@extends('layouts.app')

@section('title', 'Content Studio')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Content Studio</h1>
        <p class="page-desc">Write posts, generate AI images and schedule across every platform.</p>
    </div>
    <button class="btn btn-sm" onclick="loadPieces()">Refresh</button>
</div>

<div id="csError" class="alert alert-warning" hidden></div>

<div class="grid" style="grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr); gap: 16px; align-items: start">
    <div class="card">
        <div class="card-header">
            <div><h2 class="card-title">Content</h2><p class="card-subtitle">Pick a piece to generate an image</p></div>
        </div>
        <div class="table-wrap" style="max-height: 520px">
            <table class="table">
                <thead><tr><th>Title</th><th>Status</th><th class="table-num">Images</th></tr></thead>
                <tbody id="csTable"><tr><td colspan="3"><div class="empty"><div class="empty-text">Loading…</div></div></td></tr></tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="card" id="csDetail" hidden>
            <div class="card-header">
                <div>
                    <h2 class="card-title" id="csTitle">—</h2>
                    <p class="card-subtitle" id="csMeta">—</p>
                </div>
            </div>

            <div class="field">
                <label class="label" for="csFormat">Image format</label>
                <select class="select" id="csFormat">
                    <option value="ig_post">Post — 1:1 (1024×1024)</option>
                    <option value="story">Story — 9:16 (768×1344)</option>
                    <option value="fb_link">Link — 1.91:1 (1344×704)</option>
                </select>
            </div>

            <button class="btn btn-primary" id="csGenerateBtn" onclick="generateImage()">Generate image</button>
            <p class="field-hint mt-2">Each image is billed to your AI budget. Text is added later, so the image never renders words.</p>

            <div id="csBudget" class="text-xs text-muted mt-3" hidden></div>
            <div id="csImage" class="mt-4" hidden></div>

            <hr style="border:0;border-top:1px solid var(--border);margin:16px 0">

            <h3 class="card-title">Media</h3>
            <div id="csAssets" class="row mt-3" style="flex-wrap:wrap;gap:10px"></div>
        </div>

        <div class="card" id="csEmpty">
            <div class="empty"><div class="empty-title">No piece selected</div><div class="empty-text">Select a content piece on the left.</div></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const CS = { pieces: [], selected: null };

function csError(msg) {
    const el = App.$('#csError');
    el.textContent = msg;
    el.hidden = !msg;
}

function imageCount(piece) {
    return Array.isArray(piece.media_assets) ? piece.media_assets.filter(a => a && a.type === 'image').length : 0;
}

async function loadPieces() {
    const ok = await App.loadSession();
    if (!ok) { location.href = '/login'; return; }
    try {
        const r = await App.api.get('/api/v1/content/pieces');
        CS.pieces = r.data ?? [];
        csError('');
        renderPieces();
    } catch (e) {
        if (e.status === 403) {
            csError('You do not have access to Content Studio in this workspace.');
        } else {
            csError(e.message);
        }
        App.$('#csTable').innerHTML = '<tr><td colspan="3"><div class="empty"><div class="empty-text">Could not load content.</div></div></td></tr>';
    }
}

function renderPieces() {
    const rows = CS.pieces;
    App.$('#csTable').innerHTML = rows.length ? rows.map(p => `
        <tr style="cursor:pointer" onclick="selectPiece(${p.id})">
            <td class="text-sm">${App.escapeHtml(p.title ?? '—')}</td>
            <td><span class="badge badge-neutral">${App.escapeHtml(p.status ?? '—')}</span></td>
            <td class="table-num">${imageCount(p)}</td>
        </tr>
    `).join('') : '<tr><td colspan="3"><div class="empty"><div class="empty-text">No content yet.</div></div></td></tr>';
}

function selectPiece(id) {
    CS.selected = CS.pieces.find(p => Number(p.id) === Number(id)) ?? null;
    renderDetail();
}

function renderAssets(piece) {
    const assets = Array.isArray(piece.media_assets) ? piece.media_assets.filter(a => a && a.type === 'image') : [];
    App.$('#csAssets').innerHTML = assets.length ? assets.map(a => `
        <a href="${App.escapeHtml(a.url)}" target="_blank" rel="noopener">
            <img src="${App.escapeHtml(a.url)}" alt="Generated image"
                 style="width:120px;height:120px;object-fit:cover;border-radius:10px;border:1px solid var(--border)">
        </a>
    `).join('') : '<div class="text-xs text-muted">No images yet.</div>';
}

function renderDetail() {
    const p = CS.selected;
    if (!p) {
        App.$('#csDetail').hidden = true;
        App.$('#csEmpty').hidden = false;
        return;
    }
    App.$('#csEmpty').hidden = true;
    App.$('#csDetail').hidden = false;
    App.$('#csTitle').textContent = p.title ?? 'Untitled';
    App.$('#csMeta').textContent = `${p.content_type ?? 'post'} · ${p.status ?? 'draft'}`;
    App.$('#csImage').hidden = true;
    App.$('#csBudget').hidden = true;
    renderAssets(p);
}

async function generateImage() {
    if (!CS.selected) return;

    const btn = App.$('#csGenerateBtn');
    const format = App.$('#csFormat').value;
    csError('');

    await App.withLoading(btn, async () => {
        try {
            const r = await App.api.post(`/api/v1/content/pieces/${CS.selected.id}/image`, { format });
            const data = r.data ?? {};

            CS.selected.media_assets = data.media_assets ?? CS.selected.media_assets;
            renderAssets(CS.selected);
            renderPieces();

            const box = App.$('#csImage');
            box.hidden = false;
            box.innerHTML = `
                <img src="${App.escapeHtml(data.url)}" alt="Generated image"
                     style="width:100%;border-radius:12px;border:1px solid var(--border)">
            `;

            const budget = App.$('#csBudget');
            budget.hidden = false;
            budget.textContent = `This image used ${App.rupiah(data.cost_rm ?? 0)} of your AI budget. ${App.number(data.cap_left ?? 0)} images left this month.`;

            App.toast('Image generated.', 'success');
        } catch (e) {
            csError(e.message ?? 'Image generation failed.');
        }
    });
}

loadPieces();
</script>
@endpush
