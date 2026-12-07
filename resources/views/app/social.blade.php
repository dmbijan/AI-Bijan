@extends('layouts.app')

@section('title', 'Social Accounts')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Social Accounts</h1>
        <p class="page-desc">Connect your Facebook Pages, Instagram business accounts and TikTok in one click. Manual tokens remain under Advanced.</p>
    </div>
    <button class="btn btn-sm" onclick="loadAll()">Refresh</button>
</div>

<div id="banner" hidden></div>

<div class="grid grid-3 mb-5" id="connectGrid">
    <div class="card" data-platform="instagram">
        <div class="card-header">
            <div>
                <h2 class="card-title">Instagram</h2>
                <p class="card-subtitle">Business accounts linked to a Facebook Page</p>
            </div>
        </div>
        <button class="btn btn-primary btn-block" data-connect="instagram">Connect Instagram</button>
    </div>
    <div class="card" data-platform="facebook">
        <div class="card-header">
            <div>
                <h2 class="card-title">Facebook</h2>
                <p class="card-subtitle">Pages you manage</p>
            </div>
        </div>
        <button class="btn btn-primary btn-block" data-connect="facebook">Connect Facebook</button>
    </div>
    <div class="card" data-platform="tiktok">
        <div class="card-header">
            <div>
                <h2 class="card-title">TikTok</h2>
                <p class="card-subtitle">Video publishing</p>
            </div>
        </div>
        <button class="btn btn-primary btn-block" data-connect="tiktok">Connect TikTok</button>
    </div>
</div>

<div class="card mb-5">
    <div class="card-header">
        <div>
            <h2 class="card-title">Connected accounts</h2>
            <p class="card-subtitle">Platform connections for this company</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Platform</th><th>Account</th><th>Handle</th><th>Status</th><th>Expires</th><th></th></tr>
            </thead>
            <tbody id="accountTable">
                <tr><td colspan="6"><div class="empty"><div class="empty-text">Loading…</div></div></td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Advanced: paste an access token</h2>
            <p class="card-subtitle">For platforms without OAuth (X, LinkedIn, YouTube, Bluesky, Threads, Pinterest, Google Business).</p>
        </div>
    </div>
    <form id="manualForm" class="grid grid-2" style="align-items:end">
        <label>Platform
            <select class="input" name="platform" required>
                <option value="x">X (Twitter)</option>
                <option value="linkedin">LinkedIn</option>
                <option value="youtube">YouTube</option>
                <option value="bluesky">Bluesky</option>
                <option value="threads">Threads</option>
                <option value="pinterest">Pinterest</option>
                <option value="google_business">Google Business</option>
            </select>
        </label>
        <label>Account name
            <input class="input" name="account_name" required maxlength="120" placeholder="e.g. Bijan Studio">
        </label>
        <label>Handle
            <input class="input" name="handle" maxlength="80" placeholder="@bijantudio">
        </label>
        <label>External ID
            <input class="input" name="external_id" maxlength="120" placeholder="Platform account id">
        </label>
        <label>Access token
            <input class="input" name="access_token" type="password" maxlength="2000" autocomplete="off">
        </label>
        <div>
            <button class="btn btn-sm" type="submit">Save account</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const SUPPORTED_OAUTH = ['instagram', 'facebook', 'tiktok'];
let oauthConfigured = {};

const ERROR_MESSAGES = {
    denied: 'You cancelled the connection at the provider.',
    invalid_state: 'The connection link expired or was already used. Please try again.',
    missing_code: 'The provider did not return a code. Please try again.',
    not_configured: 'OAuth is not configured yet for this platform.',
    exchange_failed: 'The provider rejected the token exchange. Please try again.',
    no_accounts: 'No publishable accounts were found. Make sure your page/account allows posting.',
    unsupported_platform: 'This platform does not support one-click connect.',
};

function showBanner(type, text) {
    const el = App.$('#banner');
    el.hidden = false;
    el.innerHTML = `<div class="alert alert-${type} mb-4" role="alert">${App.escapeHtml(text)}</div>`;
}

(function handleQuery() {
    const p = new URLSearchParams(location.search);
    if (p.has('connected')) {
        const n = p.get('count');
        const platform = p.get('connected');
        showBanner('success', `${platform.charAt(0).toUpperCase() + platform.slice(1)} connected${n ? ' (' + n + ' account' + (n === '1' ? '' : 's') + ')' : ''}.`);
        // Clean the query so a refresh does not repeat the banner.
        history.replaceState(null, '', location.pathname);
    } else if (p.has('oauth_error')) {
        showBanner('danger', ERROR_MESSAGES[p.get('oauth_error')] || 'The connection failed. Please try again.');
        history.replaceState(null, '', location.pathname);
    }
})();

document.querySelectorAll('[data-connect]').forEach(btn => {
    btn.addEventListener('click', async () => {
        const platform = btn.dataset.connect;
        btn.disabled = true;
        btn.dataset.loading = 'true';
        try {
            const r = await App.api.get(`/api/v1/social-bridge/oauth/${platform}/start?redirect=/app/social`);
            window.location.href = r.url;
        } catch (e) {
            btn.disabled = false;
            btn.dataset.loading = 'false';
            showBanner('danger', e.message);
        }
    });
});

async function loadAll() {
    const ok = await App.loadSession();
    if (!ok) { location.href = '/login'; return; }
    await loadAccounts();
}

async function loadAccounts() {
    try {
        const r = await App.api.get('/api/v1/social-bridge/accounts');
        const rows = r.data ?? [];
        oauthConfigured = r.meta?.oauth ?? {};

        SUPPORTED_OAUTH.forEach(p => {
            const btn = document.querySelector(`[data-connect="${p}"]`);
            if (!btn) return;
            if (oauthConfigured[p]) {
                btn.disabled = false;
                btn.textContent = `Connect ${p.charAt(0).toUpperCase() + p.slice(1)}`;
            } else {
                btn.disabled = true;
                btn.textContent = 'Not configured yet';
                btn.title = 'Set the OAuth app credentials in .env to enable one-click connect.';
            }
        });

        App.$('#accountTable').innerHTML = rows.length ? rows.map(a => {
            const expiry = a.token_expires_at ? new Date(a.token_expires_at) : null;
            const days = expiry ? Math.ceil((expiry - new Date()) / 86400000) : null;
            const near = days !== null && days <= 7;
            const status = a.status === 'active' ? 'success' : (a.status === 'expired' ? 'warning' : 'neutral');
            const reconnect = near && SUPPORTED_OAUTH.includes(a.platform)
                ? `<button class="btn btn-sm" data-reconnect="${App.escapeHtml(a.platform)}">Reconnect</button>`
                : '';
            return `<tr>
                <td><span class="badge badge-neutral">${App.escapeHtml(a.platform)}</span></td>
                <td class="text-sm">${App.escapeHtml(a.account_name ?? '—')}</td>
                <td class="text-sm mono">${App.escapeHtml(a.handle ?? '—')}</td>
                <td><span class="badge badge-${status}">${App.escapeHtml(a.status ?? '—')}</span></td>
                <td class="text-sm">${expiry ? App.date(a.token_expires_at) : '—'}</td>
                <td>${reconnect}</td>
            </tr>`;
        }).join('') : '<tr><td colspan="6"><div class="empty"><div class="empty-title">No accounts yet</div><div class="empty-text">Use a Connect button above to link your first account.</div></div></td></tr>';

        document.querySelectorAll('[data-reconnect]').forEach(btn => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                try {
                    const r = await App.api.get(`/api/v1/social-bridge/oauth/${btn.dataset.reconnect}/start?redirect=/app/social`);
                    window.location.href = r.url;
                } catch (e) { btn.disabled = false; showBanner('danger', e.message); }
            });
        });
    } catch (e) {
        App.$('#accountTable').innerHTML = `<tr><td colspan="6"><div class="empty"><div class="empty-text">${App.escapeHtml(e.message)}</div></div></td></tr>`;
    }
}

App.$('#manualForm').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const form = ev.target;
    const body = Object.fromEntries(new FormData(form).entries());
    Object.keys(body).forEach(k => { if (body[k] === '') delete body[k]; });
    try {
        await App.api.post('/api/v1/social-bridge/accounts', body);
        form.reset();
        App.toast('Account saved.', 'success');
        await loadAccounts();
    } catch (e) {
        showBanner('danger', e.message);
    }
});

loadAll();
</script>
@endpush
