// T-248 fasa 4 — markdown untuk respons AI.
//
// Respons model ialah teks tidak dipercayai. Semua kandungan DILEPASKAN
// (escapeHtml) SEBELUM apa-apa penanda markdown diproses, jadi tiada HTML
// daripada model boleh sampai ke DOM sebagai elemen. Pautan hanya dibenarkan
// untuk http:, https: dan mailto: — javascript:/data: dibuang, label kekal.

const ESCAPES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
const SAFE_SCHEME = /^(https?:|mailto:)/i;
const FENCE = /```([A-Za-z0-9_+-]*)\r?\n?([\s\S]*?)```/g;

export function escapeHtml(input) {
    return String(input ?? '').replace(/[&<>"']/g, (c) => ESCAPES[c]);
}

export function safeHref(raw) {
    const url = String(raw ?? '').trim();
    if (!SAFE_SCHEME.test(url)) return null;
    return url;
}

function inline(escaped) {
    return escaped
        .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[\s(])\*([^*\n]+)\*/g, '$1<em>$2</em>')
        .replace(/`([^`\n]+)`/g, '<code>$1</code>')
        .replace(/\[([^\]\n]+)\]\(([^)\s]+)\)/g, (whole, label, href) => {
            const safe = safeHref(href);
            if (!safe) return label;
            return `<a href="${safe}" target="_blank" rel="noopener noreferrer nofollow">${label}</a>`;
        });
}

export function renderMarkdown(text) {
    const codeBlocks = [];
    const escaped = escapeHtml(text).replace(FENCE, (_m, lang, body) => {
        const label = lang ? `<span class="ai-code-lang">${lang}</span>` : '';
        codeBlocks.push(`<pre class="ai-code">${label}<code>${body}</code></pre>`);
        return `\u0000${codeBlocks.length - 1}\u0000`;
    });

    const out = [];
    let list = null;
    let para = [];

    const flushPara = () => {
        if (para.length) out.push(`<p>${inline(para.join('<br>'))}</p>`);
        para = [];
    };
    const closeList = () => {
        if (list) out.push(`</${list}>`);
        list = null;
    };

    for (const line of escaped.split(/\r?\n/)) {
        if (/^\u0000\d+\u0000$/.test(line.trim())) {
            flushPara();
            closeList();
            out.push(codeBlocks[Number(line.trim().slice(1, -1))]);
            continue;
        }
        if (line.trim() === '') {
            flushPara();
            closeList();
            continue;
        }
        const heading = line.match(/^(#{1,3})\s+(.*)$/);
        if (heading) {
            flushPara();
            closeList();
            const depth = heading[1].length + 2;
            out.push(`<h${depth}>${inline(heading[2])}</h${depth}>`);
            continue;
        }
        const bullet = line.match(/^\s*[-*]\s+(.*)$/);
        if (bullet) {
            flushPara();
            if (list !== 'ul') {
                closeList();
                out.push('<ul>');
                list = 'ul';
            }
            out.push(`<li>${inline(bullet[1])}</li>`);
            continue;
        }
        const numbered = line.match(/^\s*\d+\.\s+(.*)$/);
        if (numbered) {
            flushPara();
            if (list !== 'ol') {
                closeList();
                out.push('<ol>');
                list = 'ol';
            }
            out.push(`<li>${inline(numbered[1])}</li>`);
            continue;
        }
        closeList();
        para.push(line);
    }

    flushPara();
    closeList();

    return out.join('');
}

export function conversationTitle(text, max = 48) {
    const flat = String(text ?? '').replace(/\s+/g, ' ').trim();
    if (!flat) return 'Chat baharu';
    return flat.length > max ? `${flat.slice(0, max - 1)}…` : flat;
}
