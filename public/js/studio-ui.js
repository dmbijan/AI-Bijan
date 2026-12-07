// T-253 — Studio AI Bijan, interaksi UI (tanpa rangka kerja).
//
// Skop: tab alat, kunci segmen, preset, suis, kaunter teks, julat, muat naik
// imej (pratonton sahaja, tiada muat naik ke pelayan dalam fasa ini), dan
// sembang Pembantu AI yang memanggil /api/v1/ai-gateway/chat (kredit wallet).
//
// Teks yang dipaparkan ditulis oleh kami sebagai atribut data-*, bukan HTML mentah.
// Jawapan model masuk melalui App.escapeHtml + pemformatan selamat di bawah.

import './studio-css.mjs';

const ChatPath = '/api/v1/ai-gateway/chat';
const PREF_KUNCI = 'aibijan-studio-chat';

const el = (id) => document.getElementById(id);
const qsa = (root, sel) => Array.from(root.querySelectorAll(sel));

function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

/** Markdown kecil yang SELAMAT: semua teks di-escape dulu, baris jadi <br>. */
function teksSelamat(raw) {
    return String(raw ?? '')
        .split(/\r?\n/)
        .map((l) => esc(l))
        .join('<br>');
}

// ---------- Kumpulan butang pilih-satu ----------
function pasangToggle(root, itemSel, attr) {
    root.addEventListener('click', (e) => {
        const b = e.target.closest(itemSel);
        if (!b || !root.contains(b)) return;
        qsa(root, itemSel).forEach((x) => x.setAttribute(attr, 'false'));
        b.setAttribute(attr, 'true');
    });
}

// ---------- Imej: pratonton & buang ----------
function tambahThumb(box, file) {
    if (!file || !file.type.startsWith('image/')) return;
    const url = URL.createObjectURL(file);
    const wrap = document.createElement('div');
    wrap.className = 'st-thumb';
    const img = document.createElement('img');
    img.src = url;
    img.alt = file.name;
    const nm = document.createElement('span');
    nm.className = 'st-nm';
    nm.textContent = file.name;
    const x = document.createElement('button');
    x.type = 'button';
    x.className = 'st-x';
    x.setAttribute('aria-label', 'Buang ' + file.name);
    x.textContent = '×';
    x.addEventListener('click', () => { URL.revokeObjectURL(url); wrap.remove(); });
    wrap.append(img, nm, x);
    box.append(wrap);
}

function sambungUpload() {
    qsa(document, '[data-upload]').forEach((input) => {
        const boxId = input.getAttribute('data-upload');
        input.addEventListener('change', () => {
            const box = el(boxId);
            if (!box) return;
            Array.from(input.files || []).forEach((f) => tambahThumb(box, f));
            input.value = '';
        });
    });
    qsa(document, 'label.st-upload').forEach((label) => {
        const input = label.querySelector('input[type="file"]');
        if (!input) return;
        ['dragover', 'dragenter'].forEach((ev) => label.addEventListener(ev, (e) => { e.preventDefault(); label.classList.add('is-over'); }));
        ['dragleave', 'drop'].forEach((ev) => label.addEventListener(ev, () => label.classList.remove('is-over')));
        label.addEventListener('drop', (e) => {
            e.preventDefault();
            const box = el(input.getAttribute('data-upload'));
            if (box) Array.from(e.dataTransfer?.files || []).forEach((f) => tambahThumb(box, f));
        });
    });
}

// ---------- Kaunter teks ----------
function sambungKaunter() {
    qsa(document, 'textarea[data-count]').forEach((t) => {
        const out = el(t.getAttribute('data-count'));
        const max = Number(t.getAttribute('maxlength')) || 0;
        const kemas = () => { if (out) out.textContent = max ? `${t.value.length}/${max}` : String(t.value.length); };
        t.addEventListener('input', kemas);
        kemas();
    });
}

// ---------- Julat ----------
function sambungJulat() {
    qsa(document, 'input[type="range"][data-out]').forEach((r) => {
        const out = el(r.getAttribute('data-out'));
        const unit = r.getAttribute('data-unit') || '';
        const kemas = () => { if (out) out.textContent = r.value + unit; };
        r.addEventListener('input', kemas);
        kemas();
    });
}

// ---------- Tab alat ----------
function sambungTab() {
    qsa(document, '.st-tabs').forEach((tabs) => {
        tabs.addEventListener('click', (e) => {
            const b = e.target.closest('button[data-pane]');
            if (!b) return;
            qsa(tabs, 'button').forEach((x) => x.setAttribute('aria-selected', 'false'));
            b.setAttribute('aria-selected', 'true');
            const id = b.getAttribute('data-pane');
            qsa(document, '.st-pane').forEach((p) => { p.hidden = p.id !== id; });
        });
    });
}

// ---------- Senarai alat: cari + tapis ----------
function sambungCari() {
    const input = el('stCari');
    const chips = el('stChips');
    if (!input) return;
    let kategori = 'semua';
    const tapis = () => {
        const q = input.value.trim().toLowerCase();
        qsa(document, '.st-tool').forEach((t) => {
            const teks = (t.dataset.nama || '').toLowerCase() + ' ' + t.textContent.toLowerCase();
            const kategoriOk = kategori === 'semua' || (t.dataset.kategori || '') === kategori;
            t.hidden = !(kategoriOk && (!q || teks.includes(q)));
        });
        qsa(document, '.st-sectlabel').forEach((h) => {
            const grid = h.nextElementSibling;
            if (!grid || !grid.classList.contains('st-tools')) return;
            h.hidden = qsa(grid, '.st-tool').every((t) => t.hidden);
        });
        const kosong = el('stTiada');
        if (kosong) kosong.hidden = qsa(document, '.st-tool').some((t) => !t.hidden);
    };
    input.addEventListener('input', tapis);
    if (chips) {
        chips.addEventListener('click', (e) => {
            const b = e.target.closest('button[data-kategori]');
            if (!b) return;
            qsa(chips, 'button').forEach((x) => x.setAttribute('aria-pressed', 'false'));
            b.setAttribute('aria-pressed', 'true');
            kategori = b.getAttribute('data-kategori');
            tapis();
        });
    }
}

// ---------- Sembang Pembantu AI ----------
function sambungSembang() {
    const kawasan = el('stChat');
    const input = el('stMesej');
    if (!kawasan || !input) return;
    const hantarBtn = el('stHantar');
    let sibuk = false;

    let sejarah = [];
    try {
        const simpan = JSON.parse(localStorage.getItem(PREF_KUNCI) || '[]');
        if (Array.isArray(simpan)) sejarah = simpan.filter((m) => m && typeof m.content === 'string' && (m.role === 'user' || m.role === 'assistant')).slice(-12);
    } catch { /* simpanan rosak — mula baru */ }

    const kunci = () => { try { localStorage.setItem(PREF_KUNCI, JSON.stringify(sejarah.slice(-12))); } catch { /* storan penuh */ } };

    function gelembung(role, html) {
        const wrap = document.createElement('div');
        wrap.className = 'st-msg' + (role === 'user' ? ' st-me' : '');
        const av = document.createElement('span');
        av.className = 'st-av';
        av.setAttribute('aria-hidden', 'true');
        av.textContent = role === 'user' ? 'B' : 'AI';
        const bub = document.createElement('div');
        bub.className = 'st-bub';
        bub.innerHTML = html;
        wrap.append(av, bub);
        return wrap;
    }

    function lukisSejarah() {
        if (!sejarah.length) return;
        kawasan.querySelectorAll('.st-msg').forEach((n) => n.remove());
        sejarah.forEach((m) => kawasan.append(gelembung(m.role, teksSelamat(m.content))));
        kawasan.scrollTop = kawasan.scrollHeight;
    }

    async function hantar(teks) {
        const bersih = String(teks || '').trim();
        if (!bersih || sibuk) return;
        sibuk = true;
        if (hantarBtn) { hantarBtn.disabled = true; hantarBtn.dataset.loading = 'true'; }
        kawasan.append(gelembung('user', esc(bersih)));
        sejarah.push({ role: 'user', content: bersih });
        kunci();
        input.value = '';
        const menunggu = gelembung('assistant', '<span class="text-muted">Sedang menjana…</span>');
        kawasan.append(menunggu);
        kawasan.scrollTop = kawasan.scrollHeight;
        try {
            const res = await window.App.api.post(ChatPath, {
                messages: sejarah.slice(-10).map((m) => ({ role: m.role, content: m.content })),
                task_type: 'content_creator',
                source_module: 'studio_ai',
                max_output_tokens: 1200,
            });
            const jawapan = res.content || 'Model tidak memulangkan jawapan.';
            menunggu.remove();
            kawasan.append(gelembung('assistant', teksSelamat(jawapan)));
            sejarah.push({ role: 'assistant', content: jawapan });
            kunci();
        } catch (err) {
            menunggu.remove();
            const mesej = err?.data?.error || err?.message || 'Permintaan gagal.';
            kawasan.append(gelembung('assistant', '<span style="color:var(--danger-500)">' + esc(mesej) + '</span>'));
            if (!input.value) input.value = bersih;
        } finally {
            sibuk = false;
            if (hantarBtn) { hantarBtn.disabled = false; delete hantarBtn.dataset.loading; }
            kawasan.scrollTop = kawasan.scrollHeight;
        }
    }

    lukisSejarah();
    if (hantarBtn) hantarBtn.addEventListener('click', () => hantar(input.value));
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); hantar(input.value); }
    });
    document.querySelectorAll('[data-pantas]').forEach((b) => {
        b.addEventListener('click', () => { input.value = b.getAttribute('data-pantas'); input.focus(); });
    });
    input.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 160) + 'px';
    });
}

// ---------- Butang "Jana" (fasa ini belum disambung ke penjana) ----------
function sambungJana() {
    document.querySelectorAll('[data-jana]').forEach((b) => {
        b.addEventListener('click', () => {
            window.App.toast('Penjana Studio belum disambung pada halaman ini — UI sahaja (T-253).', 'info');
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    qsa(document, '[data-pilih]').forEach((g) => pasangToggle(g, 'button', 'aria-pressed'));
    sambungTab();
    sambungUpload();
    sambungKaunter();
    sambungJulat();
    sambungCari();
    sambungSembang();
    sambungJana();
});

// ---------- Navigasi alat dalam satu halaman ----------
// Dulu ditulis inline dalam Blade, tetapi papan pemuka CMS menyuntik nonce ke
// <head> dan CSP (tanpa 'unsafe-inline') membuang skrip inline. Itu mematikan
// semua interaksi halaman. Sekarang semua skrip hidup di fail ini.
function sambungNavigasi() {
    const senarai = el('stSenarai');
    const alat = el('stAlat');
    if (!senarai || !alat) return;
    const tajuk = el('stTajuk');
    const sub = el('stSub');
    const crumb = el('stCrumb');

    const buka = (id) => {
        const pane = el('p-' + id);
        if (!pane) return;
        const btn = document.querySelector('.st-tool[data-alat="' + id + '"]');
        senarai.hidden = true;
        alat.hidden = false;
        qsa(document, '.st-pane').forEach((p) => { p.hidden = p !== pane; });
        if (tajuk) tajuk.textContent = btn ? btn.getAttribute('data-nama') : 'Studio';
        if (sub) sub.textContent = btn ? ((btn.querySelector('.st-desc') || {}).textContent || '') : '';
        if (crumb) crumb.textContent = tajuk ? tajuk.textContent : '';
        if (history.replaceState) history.replaceState(null, '', '#alat=' + id);
        window.scrollTo({ top: 0 });
        if (id === 'assistant') { const m = el('stMesej'); if (m) m.focus(); }
    };

    const pulang = () => {
        alat.hidden = true;
        senarai.hidden = false;
        qsa(document, '.st-pane').forEach((p) => { p.hidden = true; });
        if (history.replaceState) history.replaceState(null, '', location.pathname);
    };

    document.addEventListener('click', (e) => {
        const t = e.target.closest('[data-alat]');
        if (t) { e.preventDefault(); buka(t.getAttribute('data-alat')); return; }
        if (e.target.closest('[data-pulang]')) { e.preventDefault(); pulang(); }
    });
    window.addEventListener('hashchange', () => {
        const m = (location.hash || '').match(/^#alat=([a-z-]+)$/);
        if (m && el('p-' + m[1])) buka(m[1]); else if (!m) pulang();
    });
    const awal = (location.hash || '').match(/^#alat=([a-z-]+)$/);
    if (awal) buka(awal[1]);
}

// ---------- Kredit wallet ----------
function sambungKredit() {
    if (!window.App || !window.App.api) return;
    window.App.api.get('/api/v1/ai-gateway/wallet').then((r) => {
        const w = (r && r.data) || {};
        const fmt = (n) => new Intl.NumberFormat('en-MY', { maximumFractionDigits: 0 }).format(Number(n) || 0);
        const kredit = el('stKredit');
        if (kredit) kredit.textContent = fmt(w.effective_balance != null ? w.effective_balance : w.balance);
        const baki = el('stKreditSub');
        if (baki) baki.textContent = 'kredit baki · ' + (w.currency || 'RM');
        const bar = el('stKreditBar');
        if (bar) bar.style.width = Math.max(0, Math.min(100, Number(w.usage_percent) || 0)) + '%';
    }).catch(() => {
        const baki = el('stKreditSub');
        if (baki) baki.textContent = 'Kredit tidak dapat dimuatkan';
    });
}

document.addEventListener('DOMContentLoaded', () => {
    sambungNavigasi();
    sambungKredit();
});
