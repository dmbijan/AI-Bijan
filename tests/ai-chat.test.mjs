import test from 'node:test';
import assert from 'node:assert/strict';
import { escapeHtml, safeHref, renderMarkdown, conversationTitle } from '../public/js/ai-chat.js';

test('model output cannot inject HTML', () => {
    const hostile = '<img src=x onerror="alert(1)"> **tebal** <script>alert(1)</script>';
    const html = renderMarkdown(hostile);
    assert.ok(!html.includes('<img'), html);
    assert.ok(!html.includes('<script'), html);
    assert.ok(html.includes('&lt;img'), html);
    assert.ok(html.includes('<strong>tebal</strong>'), html);
});

test('javascript and data links are stripped but their label survives', () => {
    assert.equal(safeHref('https://ai.bijan.my/x'), 'https://ai.bijan.my/x');
    assert.equal(safeHref('mailto:hello@bijan.my'), 'mailto:hello@bijan.my');
    assert.equal(safeHref('javascript:alert(1)'), null);
    assert.equal(safeHref('JavaScript:alert(1)'), null);
    assert.equal(safeHref('data:text/html,<b>x</b>'), null);
    assert.equal(safeHref(' //evil.test '), null);

    const html = renderMarkdown('[klik](javascript:alert(1)) and [ok](https://bijan.my)');
    assert.ok(!html.includes('javascript:alert'), html);
    assert.ok(html.includes('<a href="https://bijan.my"'), html);
    assert.ok(html.includes('klik'), html);
});

test('quotes in a link href cannot break out of the attribute', () => {
    const html = renderMarkdown('[x](https://a.test/"onmouseover="alert(1))');
    assert.ok(!html.includes('"onmouseover'), html);
});

test('code fences are preserved verbatim and not parsed as markdown', () => {
    const html = renderMarkdown('awal\n```js\nconst a = "*bukan*";\n```\nakhir');
    assert.ok(html.includes('<pre class="ai-code"><span class="ai-code-lang">js</span><code>const a = &quot;*bukan*&quot;;'), html);
    assert.ok(!html.includes('<em>bukan</em>'), html);
    assert.ok(html.includes('<p>awal</p>'), html);
    assert.ok(html.includes('<p>akhir</p>'), html);
});

test('lists, headings and inline code render as markup', () => {
    const html = renderMarkdown('## Tajuk\n- satu\n- `dua`\n1. tiga\n**tebal**');
    assert.ok(html.includes('<h4>Tajuk</h4>'), html);
    assert.ok(html.includes('<ul><li>satu</li><li><code>dua</code></li></ul>'), html);
    assert.ok(html.includes('<ol><li>tiga</li></ol>'), html);
    assert.ok(html.includes('<strong>tebal</strong>'), html);
});

test('escapeHtml covers the five characters', () => {
    assert.equal(escapeHtml(`a&b<c>"d"'e'`), 'a&amp;b&lt;c&gt;&quot;d&quot;&#39;e&#39;');
    assert.equal(escapeHtml(null), '');
});

test('conversation titles are flattened and clipped', () => {
    assert.equal(conversationTitle('  buat   ringkasan\njualan  '), 'buat ringkasan jualan');
    assert.equal(conversationTitle(''), 'Chat baharu');
    assert.equal(conversationTitle('a'.repeat(80)).length, 48);
    assert.ok(conversationTitle('a'.repeat(80)).endsWith('…'));
});
