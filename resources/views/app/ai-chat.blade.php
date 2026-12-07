@extends('layouts.app')

@section('title', 'Ruang Kerja AI')

@section('content')
<style>
    .ws-grid { display: grid; grid-template-columns: 232px minmax(0, 1fr) 296px; gap: 14px; align-items: stretch; }
    .ws-pane { display: flex; flex-direction: column; gap: 10px; min-height: 0; }
    .ws-threads { max-height: 68vh; overflow-y: auto; }
    .ws-thread { display: block; width: 100%; text-align: left; padding: 8px 10px; border: 1px solid transparent; border-radius: var(--radius-sm); background: transparent; color: var(--text-muted); font-size: var(--text-sm); cursor: pointer; overflow-wrap: anywhere; }
    .ws-thread:hover { background: var(--surface-2); color: var(--text); }
    .ws-thread[aria-current="true"] { background: var(--brand-subtle); border-color: var(--border-strong); color: var(--text); }
    .ws-thread-time { display: block; font-size: var(--text-xs); color: var(--text-subtle); margin-top: 2px; }
    .ws-chat { min-height: 58vh; max-height: 68vh; overflow-y: auto; padding: 4px 2px; display: flex; flex-direction: column; gap: 14px; }
    .ws-msg { max-width: 92%; padding: 10px 13px; border: 1px solid var(--border); border-radius: var(--radius-md); font-size: var(--text-sm); overflow-wrap: anywhere; }
    .ws-msg.user { align-self: flex-end; background: var(--surface-2); white-space: pre-wrap; }
    .ws-msg.assistant { align-self: flex-start; background: var(--surface); }
    .ws-msg.assistant > :first-child { margin-top: 0; }
    .ws-msg.assistant > :last-child { margin-bottom: 0; }
    .ws-msg.assistant p { margin: 0 0 8px; line-height: 1.6; }
    .ws-msg.assistant ul, .ws-msg.assistant ol { margin: 0 0 8px; padding-left: 20px; }
    .ws-msg.assistant h3, .ws-msg.assistant h4, .ws-msg.assistant h5 { margin: 10px 0 6px; font-size: var(--text-md); }
    .ws-msg.assistant code { font-family: var(--font-mono); font-size: .8125rem; background: var(--surface-3); padding: 1px 4px; border-radius: 4px; }
    .ws-msg.assistant a { color: var(--brand); text-decoration: underline; }
    .ai-code { position: relative; margin: 8px 0; padding: 10px 12px; background: var(--input-bg); border: 1px solid var(--border); border-radius: var(--radius-sm); overflow-x: auto; }
    .ai-code code { background: none; padding: 0; white-space: pre; }
    .ai-code-lang { display: block; font-size: var(--text-xs); color: var(--text-subtle); margin-bottom: 6px; text-transform: uppercase; letter-spacing: .04em; }
    .ws-cost { margin-top: 8px; font-size: var(--text-xs); color: var(--text-subtle); }
    .ws-error { align-self: flex-start; border-color: rgba(239,68,68,.4); color: var(--danger-500); background: rgba(239,68,68,.06); }
    .ws-compose { display: flex; gap: 10px; align-items: flex-end; margin-top: 10px; }
    .ws-compose .textarea { flex: 1; min-height: 46px; max-height: 180px; resize: vertical; }
    .ws-rail { gap: 12px; }
    .ws-rail-num { font-size: 1.5rem; font-weight: 650; letter-spacing: -.02em; }
    .ws-rail-sub { font-size: var(--text-xs); color: var(--text-muted); }
    .ws-ledger-row { display: flex; justify-content: space-between; gap: 8px; padding: 7px 0; border-bottom: 1px solid var(--border); font-size: var(--text-xs); }
    .ws-ledger-row:last-child { border-bottom: 0; }
    .ws-ledger-desc { color: var(--text-muted); overflow-wrap: anywhere; }
    .ws-fill { flex: 1; }
    @media (max-width: 1180px) {
        .ws-grid { grid-template-columns: 200px minmax(0, 1fr); }
        .ws-rail { grid-column: 1 / -1; flex-direction: row; flex-wrap: wrap; }
        .ws-rail > .card { flex: 1 1 260px; }
    }
    @media (max-width: 900px) {
        .ws-grid { grid-template-columns: 1fr; }
        .ws-threads { max-height: 180px; }
        .ws-chat { max-height: none; min-height: 46vh; }
        .ws-compose { flex-direction: column; align-items: stretch; }
        .ws-compose .btn { width: 100%; }
    }
</style>

<div class="page-head">
    <div>
        <h1 class="page-title">Ruang Kerja AI</h1>
        <p class="page-desc">Tanya apa sahaja tentang perniagaan anda. Setiap permintaan menggunakan kredit wallet syarikat.</p>
    </div>
    <a class="btn btn-sm" href="/app/ai-gateway">Wallet &amp; Model</a>
</div>

<div id="wsLowBanner" class="card mb-5" hidden style="border-color: rgba(245,158,11,.45); background: rgba(245,158,11,.06);">
    <div class="row-between" style="gap:12px;flex-wrap:wrap">
        <div>
            <div class="text-sm"><strong id="wsLowTitle">Baki kredit rendah</strong></div>
            <div class="text-xs text-muted" id="wsLowText">—</div>
        </div>
        <button class="btn btn-sm btn-primary" type="button" id="wsLowBtn">Tambah kredit</button>
    </div>
</div>

<div class="ws-grid">
    <aside class="ws-pane" aria-label="Perbualan">
        <div class="card" style="padding:10px">
            <button class="btn btn-sm btn-block" type="button" id="wsNew">+ Perbualan baharu</button>
        </div>
        <div class="card ws-threads" style="padding:8px">
            <div id="wsThreads" class="stack"></div>
        </div>
    </aside>

    <section class="card ws-pane" aria-label="Chat">
        <div class="card-header" style="margin-bottom:0">
            <div style="min-width:0">
                <h2 class="card-title" id="wsTitle" style="overflow-wrap:anywhere">Chat baharu</h2>
                <p class="card-subtitle" id="wsSub">Model dipilih ikut jenis tugasan</p>
            </div>
            <button class="btn btn-sm" type="button" id="wsClear">Kosongkan</button>
        </div>

        <div class="ws-chat" id="wsChat" role="log" aria-live="polite" aria-label="Mesej">
            <div class="empty" id="wsEmpty">
                <div class="empty-title">Mulakan dengan satu soalan</div>
                <div class="empty-text">Contoh: "Ringkaskan prestasi jualan bulan ini dan cadangkan tiga tindakan."</div>
            </div>
        </div>

        <form class="ws-compose" id="wsForm">
            <label class="sr-only" for="wsInput">Mesej</label>
            <textarea class="textarea" id="wsInput" rows="2" maxlength="12000" placeholder="Tulis mesej… (Ctrl+Enter untuk hantar)" required></textarea>
            <button class="btn btn-primary" id="wsSend" type="submit">Hantar</button>
        </form>
        <p class="field-hint mt-3" id="wsHint">Kredit ditolak selepas jawapan dijana. Baki ditunjukkan di kanan.</p>
    </section>

    <aside class="ws-pane ws-rail" aria-label="Wallet">
        <div class="card">
            <div class="card-header"><div><h2 class="card-title">Baki kredit</h2></div></div>
            <div class="ws-rail-num" id="wsBalance">—</div>
            <div class="ws-rail-sub" id="wsBalanceSub">—</div>
        </div>
        <div class="card">
            <div class="card-header"><div><h2 class="card-title">Bulan ini</h2></div></div>
            <div class="ws-ledger-row"><span class="ws-ledger-desc">Permintaan</span><span id="wsRequests">—</span></div>
            <div class="ws-ledger-row"><span class="ws-ledger-desc">Token</span><span id="wsTokens">—</span></div>
            <div class="ws-ledger-row"><span class="ws-ledger-desc">Kredit</span><span id="wsCredits">—</span></div>
        </div>
        <div class="card">
            <div class="card-header">
                <div><h2 class="card-title">Transaksi terkini</h2></div>
                <a class="btn btn-sm btn-ghost" href="/app/ai-gateway">Semua</a>
            </div>
            <div id="wsLedger"><div class="skeleton" style="height:56px"></div></div>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script type="module">
import { renderMarkdown, conversationTitle } from '{{ asset('js/ai-chat.js') }}?v={{ @filemtime(public_path('js/ai-chat.js')) }}';

const App = window.App;
const KEY = 'aibijan-ai-chat';
const MAX_THREADS = 20;
const MAX_TURNS = 30;

const el = (id) => document.getElementById(id);
const state = { threads: [], active: null, models: [], busy: false, wallet: null };

function load() {
    try {
        const raw = JSON.parse(localStorage.getItem(KEY) || '{}');
        state.threads = Array.isArray(raw.threads) ? raw.threads.slice(0, MAX_THREADS) : [];
        state.active = raw.active ?? state.threads[0]?.id ?? null;
    } catch {
        state.threads = [];
        state.active = null;
    }
    if (!state.threads.length) newThread(false);
    if (!state.threads.some((t) => t.id === state.active)) state.active = state.threads[0].id;
}

function save() {
    try {
        localStorage.setItem(KEY, JSON.stringify({ threads: state.threads.slice(0, MAX_THREADS), active: state.active }));
    } catch { /* storan penuh — chat hanya disimpan dalam tab ini */ }
}

function current() {
    return state.threads.find((t) => t.id === state.active) ?? null;
}

function newThread(render = true) {
    const id = 'c' + Date.now().toString(36) + Math.floor(Math.random() * 1e4).toString(36);
    state.threads.unshift({ id, title: 'Chat baharu', at: Date.now(), messages: [] });
    state.threads = state.threads.slice(0, MAX_THREADS);
    state.active = id;
    save();
    if (render) { renderThreads(); renderChat(); el('wsInput').focus(); }
}

function renderThreads() {
    el('wsThreads').innerHTML = state.threads.map((t) => `
        <button class="ws-thread" type="button" data-thread="${t.id}" aria-current="${t.id === state.active}">
            ${App.escapeHtml(t.title)}
            <span class="ws-thread-time">${App.date(new Date(t.at).toISOString())}</span>
        </button>
    `).join('');
}

function messageEl(role, html, extra = '') {
    const node = document.createElement('div');
    node.className = `ws-msg ${role}` + (extra ? ' ' + extra : '');
    if (role === 'assistant') node.innerHTML = html;
    else node.textContent = html;
    return node;
}

function renderChat() {
    const thread = current();
    const box = el('wsChat');
    box.replaceChildren();
    el('wsTitle').textContent = thread?.title ?? 'Chat baharu';

    if (!thread || !thread.messages.length) {
        const empty = document.createElement('div');
        empty.className = 'empty';
        empty.id = 'wsEmpty';
        empty.innerHTML = '<div class="empty-title">Mulakan dengan satu soalan</div>'
            + '<div class="empty-text">Contoh: "Ringkaskan prestasi jualan bulan ini dan cadangkan tiga tindakan."</div>';
        box.append(empty);
        return;
    }

    for (const m of thread.messages) {
        if (m.role === 'assistant') {
            box.append(messageEl('assistant', renderMarkdown(m.content)));
            if (m.credits !== undefined) {
                const cost = document.createElement('div');
                cost.className = 'ws-cost';
                cost.textContent = `${m.model ?? ''} · ${App.number(m.tokens ?? 0)} token · ${App.number(m.credits)} kredit`;
                box.lastElementChild.append(cost);
            }
        } else {
            box.append(messageEl('user', m.content));
        }
    }
    box.scrollTop = box.scrollHeight;
}

function renderBalance() {
    const w = state.wallet;
    if (!w) return;
    el('wsBalance').textContent = App.number(w.effective_balance);
    el('wsBalanceSub').textContent = `Efektif · top-up ${App.number(w.balance)} · kuota ${App.number(w.period_quota)} (${w.usage_percent}% guna)`;

    // Hanya baki efektif yang menentukan sama ada chat boleh berjalan.
    // Kuota 100% + top-up masih ada = masih boleh guna.
    const low = w.effective_balance < 1;
    el('wsLowBanner').hidden = !low;
    if (low) {
        el('wsLowText').textContent = (w.usage_percent ?? 0) >= 100
            ? 'Kuota plan dan top-up sudah habis. Tambah kredit untuk terus guna AI.'
            : 'Baki kurang daripada 1 kredit. Tambah kredit untuk terus guna AI.';
    }
}

async function loadWallet() {
    try {
        const r = await App.api.get('/api/v1/ai-gateway/wallet');
        state.wallet = r.data;
        renderBalance();
        if ((r.alerts ?? []).length) App.toast(r.alerts[0].message, 'error', 6000);
    } catch (e) {
        el('wsBalance').textContent = '—';
        el('wsBalanceSub').textContent = e.message;
    }

    try {
        const u = (await App.api.get('/api/v1/ai-gateway/usage/summary')).data;
        el('wsRequests').textContent = App.number(u.usage.total_requests);
        el('wsTokens').textContent = App.number(u.usage.total_tokens);
        el('wsCredits').textContent = App.number(u.usage.total_credits);
    } catch { /* biarkan — bukan kritikal */ }

    try {
        const rows = (await App.api.get('/api/v1/ai-gateway/wallet/ledger?limit=5')).data ?? [];
        el('wsLedger').innerHTML = rows.length ? rows.map((l) => `
            <div class="ws-ledger-row">
                <span class="ws-ledger-desc">${App.escapeHtml(l.description ?? l.type)}</span>
                <span class="mono">${Number(l.amount) >= 0 ? '+' : ''}${App.number(l.amount)}</span>
            </div>
        `).join('') : '<div class="text-xs text-muted">Tiada transaksi.</div>';
    } catch { /* biarkan */ }
}

async function loadModels() {
    try {
        state.models = (await App.api.get('/api/v1/ai-gateway/models')).data ?? [];
    } catch {
        state.models = [];
    }
    const tasks = [
        ['quick', 'Pantas'], ['reasoning', 'Penaakulan'], ['deep_reasoning', 'Mendalam'],
        ['coding', 'Coding'], ['creative', 'Kreatif'], ['long_context', 'Konteks panjang'],
        ['multilingual', 'Multibahasa'],
    ];
    el('wsSub').innerHTML = '<label class="sr-only" for="wsTask">Jenis tugasan</label>'
        + '<select class="select" id="wsTask" style="max-width:240px;padding:4px 8px;font-size:var(--text-xs);height:auto">'
        + tasks.map(([v, t]) => `<option value="${v}">${t}</option>`).join('')
        + '</select>';
}

async function showPackages() {
    try {
        const rows = (await App.api.get('/api/v1/ai-gateway/credits/packages')).data ?? [];
        if (!rows.length) { App.toast('Tiada pakej kredit aktif. Hubungi kami.', 'error'); return; }
        const lines = rows.map((p) => `${p.name}: ${App.number(p.credits)} kredit — RM${p.price}`);
        App.toast(lines.join(' · '), 'info', 9000);
        window.location.href = '/app/ai-gateway';
    } catch (e) {
        App.toast(e.message, 'error');
    }
}

async function send() {
    const input = el('wsInput');
    const text = input.value.trim();
    const thread = current();
    if (!text || !thread || state.busy) return;

    state.busy = true;
    el('wsSend').dataset.loading = 'true';
    el('wsSend').disabled = true;

    thread.messages.push({ role: 'user', content: text });
    if (thread.messages.length === 1) {
        thread.title = conversationTitle(text);
        renderThreads();
    }
    thread.at = Date.now();
    input.value = '';
    renderChat();
    save();

    const pending = messageEl('assistant', '<span class="text-muted">Sedang menjana…</span>');
    el('wsChat').append(pending);
    el('wsChat').scrollTop = el('wsChat').scrollHeight;

    try {
        const history = thread.messages.slice(-MAX_TURNS).map((m) => ({ role: m.role, content: m.content }));
        const res = await App.api.post('/api/v1/ai-gateway/chat', {
            messages: history,
            task_type: el('wsTask')?.value ?? 'quick',
            source_module: 'ai_workspace',
            max_output_tokens: 1200,
        });

        const answer = res.content || 'Model tidak memulangkan jawapan.';
        const meta = {
            model: res.model ?? '',
            tokens: res.usage?.total_tokens ?? 0,
            credits: res.usage?.credits_charged ?? 0,
        };
        thread.messages.push({ role: 'assistant', content: answer, ...meta });
        thread.at = Date.now();
        save();
        renderChat();
        loadWallet();
    } catch (err) {
        pending.remove();
        const msg = err?.data?.error || err?.message || 'Permintaan gagal.';
        const node = messageEl('assistant', App.escapeHtml(msg), 'ws-error');
        if (/kredit/i.test(msg)) {
            const link = document.createElement('button');
            link.className = 'btn btn-sm mt-1';
            link.type = 'button';
            link.textContent = 'Lihat pakej kredit';
            link.addEventListener('click', showPackages);
            node.append(link);
        }
        el('wsChat').append(node);
        el('wsChat').scrollTop = el('wsChat').scrollHeight;
        // Teks yang gagal dihantar diletak semula supaya tidak hilang.
        if (!input.value) input.value = text;
        App.toast(msg, 'error');
    } finally {
        state.busy = false;
        delete el('wsSend').dataset.loading;
        el('wsSend').disabled = false;
        input.focus();
    }
}

function init() {
    load();
    renderThreads();
    renderChat();

    el('wsThreads').addEventListener('click', (e) => {
        const btn = e.target.closest('[data-thread]');
        if (!btn) return;
        state.active = btn.dataset.thread;
        save();
        renderThreads();
        renderChat();
    });

    el('wsNew').addEventListener('click', () => newThread());

    el('wsClear').addEventListener('click', () => {
        const thread = current();
        if (!thread || !thread.messages.length) return;
        thread.messages = [];
        thread.title = 'Chat baharu';
        thread.at = Date.now();
        save();
        renderThreads();
        renderChat();
    });

    el('wsForm').addEventListener('submit', (e) => { e.preventDefault(); send(); });
    el('wsInput').addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); send(); }
    });
    el('wsLowBtn').addEventListener('click', showPackages);

    App.loadSession().then((ok) => {
        if (!ok) { window.location.href = '/login'; return; }
        loadWallet();
        loadModels();
    });
}

init();
</script>
@endpush
