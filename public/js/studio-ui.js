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
            kawasan.append(gelembung('assistant', '<span class="st-err">' + esc(mesej) + '</span>'));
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

// ---------- Penjana Studio ----------
// Setiap alat menghasilkan kerja siap dalam bentuk teks melalui AI Gateway
// (kredit wallet). Imej/audio/video memerlukan provider media yang belum
// disambungkan — alat itu memberi prompt sedia + nota yang jujur.
const ALAT_JANA = {
    kad: {
        cap: 'Jana Kad Produk',
        bina: (p) => [
            'Awak penulis iklan affiliate Malaysia. Hasilkan pakej kad produk lengkap dalam Bahasa Melayu rojak yang santai dan jualan.',
            'Bahan:',
            p,
            '',
            'Hasilkan dengan format tepat ini:',
            '1. TAJUK (maks 12 patah perkataan, ada angka/faedah)',
            '2. 3 HOOK 0–3 saat (satu baris setiap satu)',
            '3. KAPSYEN JUALAN (150–220 patah perkataan, pecah perenggan, ada CTA WhatsApp)',
            '4. SKRIP VIDEO 30 SAAT (mengikut format yang diminta, ada arah visual dan dialog)',
            '5. PROMPT IMEJ untuk 4 kad (satu baris setiap kad: subjek + latar + mood + nisbah yang diminta)',
            '6. 12 TAGAR',
        ].join('\n'),
    },
    imej: {
        cap: 'Jana Imej',
        bina: (p) => [
            'Awak pakar prompt imej komersial. Tulis prompt imej yang sedia ditampal ke penjana imej AI (English prompt, Malaysian context).',
            'Bahan:', p, '',
            'Hasilkan:',
            '1. SATU prompt penuh (subjek, latar, cahaya, lensa, gaya, mood) untuk setiap variasi yang diminta',
            '2. SETIAP prompt diakhiri dengan "--ar" yang sesuai dengan nisbah yang dipilih',
            '3. Nota negatif (3 baris): apa yang perlu dielak',
            '4. Cadangan penapis warna/teks untuk poster susulan',
        ].join('\n'),
    },
    poster: {
        cap: 'Jana Poster',
        bina: (p) => [
            'Awak pereka poster promosi untuk peniaga kecil Malaysia. Hasilkan kandungan poster lengkap.',
            'Bahan:', p, '',
            'Hasilkan:',
            '1. HIERARKI TAJUK: tajuk utama, sub tajuk, badge harga, CTA — susun ikut kekuatan',
            '2. TEKS PENUH poster (siap salin, dalam Bahasa Melayu)',
            '3. ARAHAN REKA: 3 pilihan kombinasi warna (hex), tipografi (nama fon gaya), susun atur grid',
            '4. PROMPT IMEJ latar/visual produk (English, sedia untuk penjana imej)',
        ].join('\n'),
    },
    sheet: {
        cap: 'Jana Sheet',
        bina: (p) => [
            'Awak penulis "character/product sheet" untuk produksi visual yang konsisten.',
            'Bahan:', p, '',
            'Hasilkan helaian rujukan:',
            '1. Deskripsi teras (wajah/produk) 120 patah perkataan — ciri kekal, bukan yang berubah',
            '2. 6 sudut pandangan (depan, 3/4 kiri, 3/4 kanan, sisi, belakang, close-up)',
            '3. Pencahayaan dan mood yang konsisten',
            '4. Prompt imej English untuk SETIAP sudut (sedia ditampal, guna "--ar 1:1")',
            '5. 5 peraturan kekal konsisten (apa yang TIDAK boleh berubah)',
        ].join('\n'),
    },
    story: {
        cap: 'Jana Story',
        bina: (p) => [
            'Awak penulis skrip cerita pendek untuk TikTok/Reels Malaysia.',
            'Bahan:', p, '',
            'Hasilkan:',
            '1. LOGLINE (1 ayat)',
            '2. Pecahan bab mengikut bilangan bab yang diminta: setiap bab ada MASA, VISUAL, DIALOG/VO, TEKS SKRIN, dan KLIFFHANGER kecil',
            '3. Hook 3 saat pertama (3 pilihan)',
            '4. CTA penutup (2 pilihan)',
            '5. Kapsyen + 10 tagar',
        ].join('\n'),
    },
    komik: {
        cap: 'Jana Komik',
        bina: (p) => [
            'Awak penulis komik pendek Malaysia. Hasilkan komik ikut bilangan panel yang diminta.',
            'Bahan:', p, '',
            'Setiap panel mesti ada:',
            '1. ARAHAN VISUAL (siapa, di mana, aksi)',
            '2. DIALOG (nama watak: ayat)',
            '3. BELON KAPSEN jika perlu',
            '4. PROMPT IMEJ English untuk panel itu (sedia untuk penjana imej)',
            'Akhiri dengan kapsyen muat naik + tagar.',
        ].join('\n'),
    },
    storyboard: {
        cap: 'Jana Storyboard',
        bina: (p) => [
            'Awak pengarah/pengurus produksi video iklan. Pecahkan skrip kepada papan cerita.',
            'Bahan:', p, '',
            'Hasilkan jadual babak penuh (guna format baris per babak):',
            'BABAK # | MASA | SUDUT KAMERA | AKSI | DIALOG/VO | TEKS SKRIN | SFX/MUZIK',
            'Kemudian: senarai lokasi, prop, dan 3 nota penggambaran.',
        ].join('\n'),
    },
    dialog: {
        cap: 'Jana Dialog',
        bina: (p) => [
            'Awak penulis dialog. Tulis dialog ringkas, hidup, sesuai untuk video pendek Malaysia.',
            'Bahan:', p, '',
            'Hasilkan:',
            '1. DIALOG penuh ikut arah yang diminta (setiap baris: NAMA: ayat)',
            '2. ARAHAN AKSI dalam kurungan jika perlu',
            '3. PROMPT VIDEO English (satu prompt, sedia untuk penjana video: subjek, aksi, kamera, mood)',
            '4. Nota panjang: kira anggaran saat jika dibaca 2.5 patah perkataan/saat',
        ].join('\n'),
    },
    stitch: {
        cap: 'Cantum',
        bina: (p) => [
            'Awak editor video. Rancang cantuman klip dan peralihan.',
            'Bahan:', p, '',
            'Hasilkan:',
            '1. URUTAN KLIP (klip 1..N) dengan masa masuk/keluar',
            '2. PERALIHAN yang betul bagi setiap sambungan',
            '3. ARAHAN AUDIO: muzik latar (cari 3 cadangan gaya royalty-free), aras bunyi',
            '4. Teks skrin yang perlu',
            '5. Nota eksport: nisbah, bitrate, codec',
        ].join('\n'),
    },
    master: {
        cap: 'Eksport HD',
        bina: (p) => [
            'Awak QC akhir video untuk muat naik ke TikTok/Reels/WhatsApp Status.',
            'Bahan:', p, '',
            'Hasilkan senarai semak akhir + notakunci:',
            '1. Nisbah & resolusi (dan jika ada isu)',
            '2. Semakan audio & kapsyen',
            '3. Hak cipta muzik/imej',
            '4. Nama fail & kapsyen muat naik + tagar',
            '5. Senarai 3 kesilapan biasa yang perlu diperiksa sebelum tayang',
        ].join('\n'),
    },
    cinema: {
        cap: 'Jana Drama',
        bina: (p) => [
            'Awak penulis drama bersiri pendek untuk TikTok. Watak mesti konsisten sepanjang siri.',
            'Bahan:', p, '',
            'Hasilkan:',
            '1. SINOPSIS 4 fasa (pengenalan, konflik, klimaks, peleraian)',
            '2. PECAHAN BABAK ikut bilangan babak: watak yang muncul, lokasi, aksi, dialog, kliffhanger',
            '3. SHEET WATAK ringkas (penampilan kekal) untuk setiap watak',
            '4. PROMPT VIDEO English untuk babak pembuka (sedia untuk penjana video)',
        ].join('\n'),
    },
    clone: {
        cap: 'Analisis & Remix',
        bina: (p) => [
            'Awak penganalisis video viral. Berdasarkan penerangan video rujukan dan produk awak, hasilkan blueprint remix yang sah (tidak menciplak).',
            'Bahan:', p, '',
            'Hasilkan:',
            '1. STRUKTUR VIDEO RUJUKAN (0-3s hook, 3-10s demo, 10-20s bukti, 20-30s CTA)',
            '2. APA YANG BOLEH DICONTOH (format, tempo) dan APA YANG TIDAK (imej/hak cipta)',
            '3. SKRIP REMIX penuh untuk produk awak',
            '4. PROMPT VIDEO English untuk enjin sasaran yang dipilih',
            '5. 3 variasi hook',
        ].join('\n'),
    },
    voiceover: {
        cap: 'Jana Suara',
        bina: (p) => [
            'Awak penulis skrip suara (voiceover). Hasilkan skrip sedia rakam.',
            'Bahan:', p, '',
            'Hasilkan:',
            '1. SKRIP SIAP BACA, ikut bahasa, pembicara dan laju yang dipilih — tandakan [penghentian] pada tempat sesuai',
            '2. Nota sebutan untuk perkataan yang senang tersalah',
            '3. Cadangan gaya bacaan (tenang/ceria/yakin) dan aras tenaga',
            '4. Anggaran tempoh (2.5 perkataan/saat)',
            '5. Nota: penjana suara AI menyusul — buat masa ini, skrip ini sedia untuk rakaman atau enjin suara luar.',
        ].join('\n'),
    },
    muzik: {
        cap: 'Jana Lirik',
        bina: (p) => [
            'Awak penulis lirik. Hasilkan lirik penuh dan prompt gaya muzik.',
            'Bahan:', p, '',
            'Hasilkan:',
            '1. LIRIK PENUH dengan label [Verse 1], [Chorus], [Bridge] — ikut genre, bahasa dan tempo',
            '2. PROMPT STYLE sedia tampal ke Suno AI (English, 60–100 aksara): genre, mood, instrumentasi, tempo',
            '3. 3 pilihan tajuk',
            '4. Nota: lirik mesti asli; jangan tiru lirik lagu sedia ada.',
        ].join('\n'),
    },
    galeri: {
        cap: 'Muat Semula',
        bina: null,
    },
};

/** Kumpul nilai input dalam pane semasa jadi teks ringkas untuk model. */
function kumpulBahan(pane) {
    const baris = [];
    qsa(pane, 'input[id], select[id], textarea[id]').forEach((f) => {
        let v = '';
        if (f.tagName === 'SELECT') v = f.options[f.selectedIndex] ? f.options[f.selectedIndex].text : '';
        else v = f.value;
        v = String(v || '').trim();
        if (!v) return;
        if (f.type === 'file' || f.type === 'range' || f.type === 'number') return;
        if (f.id && f.id.indexOf('-c') >= 0) return;
        const label = pane.querySelector('label[for="' + f.id + '"]');
        const nama = label ? label.textContent.trim() : f.id;
        baris.push('- ' + nama + ': ' + v);
    });
    qsa(pane, '[data-pilih]').forEach((g) => {
        const aktif = g.querySelector('[aria-pressed="true"]');
        if (aktif) {
            const nama = g.previousElementSibling && g.previousElementSibling.querySelector('.label')
                ? g.previousElementSibling.querySelector('.label').textContent.trim() : 'Pilihan';
            baris.push('- ' + nama + ': ' + aktif.textContent.trim());
        }
    });
    const fail = qsa(pane, 'input[type="file"]').reduce((n, i) => n + (i.files ? i.files.length : 0), 0);
    if (fail) baris.push('- Fail bahan dimuat naik: ' + fail + ' fail (pratonton sahaja, tidak dihantar)');
    return baris.join('\n');
}

function setBadge(hasil, teks) {
    const b = hasil.querySelector('.badge');
    if (b) { b.textContent = teks; b.className = 'badge badge-brand'; }
}

function tunjukHasil(hasil, teks) {
    let kotak = hasil.querySelector('.st-teks');
    if (!kotak) {
        kotak = document.createElement('div');
        kotak.className = 'st-teks';
        hasil.append(kotak);
    }
    kotak.innerHTML = teksSelamat(teks);
    const kosong = hasil.querySelector('.st-empty');
    if (kosong) kosong.hidden = true;
}

async function janaAlat(btn) {
    if (!window.App || !window.App.api) return;
    const pane = btn.closest('.st-pane');
    if (!pane) return;
    const id = pane.id.replace(/^p-/, '');
    const alat = ALAT_JANA[id];
    if (!alat) return;

    if (!alat.bina) {
        window.App.toast('Kandungan galeri akan muncul selepas penjana lain digunakan.', 'info');
        return;
    }

    const bahan = kumpulBahan(pane);
    if (bahan.trim() === '') {
        window.App.toast('Isi ruangan wajib dahulu, kemudian tekan "' + alat.cap + '".', 'error');
        const fokus = pane.querySelector('textarea, input.input');
        if (fokus) fokus.focus();
        return;
    }

    const hasil = pane.querySelector('.st-result');
    if (!hasil) return;

    if (btn.dataset.busy === 'true') return;
    btn.dataset.busy = 'true';
    const teksAsal = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Menjana…';
    setBadge(hasil, 'Menjana…');

    try {
        const res = await window.App.api.post(ChatPath, {
            messages: [
                { role: 'system', content: 'Awak pembantu produksi kandungan AI Bijan. Jawab terus dengan hasil siap, tiada mukadimah. Bahasa Melayu Malaysia rojak, kecuali prompt imej/video dalam English.' },
                { role: 'user', content: alat.bina(bahan) },
            ],
            task_type: 'content_creator',
            source_module: 'studio_ai',
            max_output_tokens: 1600,
        });
        const teks = String(res && res.content ? res.content : '').trim();
        if (!teks) throw new Error('Model tidak memulangkan hasil.');
        tunjukHasil(hasil, teks);
        setBadge(hasil, 'Siap');
        const kos = res && res.usage && res.usage.credits_charged;
        window.App.toast('Siap.' + (kos ? ' ' + Number(kos).toLocaleString('en-MY') + ' kredit digunakan.' : ''), 'success');
        sambungKredit();
    } catch (err) {
        const mesej = (err && err.data && (err.data.error || err.data.message)) || (err && err.message) || 'Penjanaan gagal.';
        tunjukHasil(hasil, 'Ralat: ' + mesej);
        setBadge(hasil, 'Ralat');
        window.App.toast(mesej.length > 160 ? mesej.slice(0, 160) + '…' : mesej, 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = teksAsal;
        delete btn.dataset.busy;
    }
}

function sambungJana() {
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-jana]');
        if (!b) return;
        janaAlat(b);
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
