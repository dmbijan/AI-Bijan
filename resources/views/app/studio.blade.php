@extends('layouts.app')

@section('title', 'Studio AI Bijan')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/studio.css') }}?v={{ @filemtime(public_path('assets/studio.css')) }}">

@php
    // Ikon garis (warna ikut currentColor) — sama setiap slaid, tiada aset luar.
    $ikon = [
        'grid'   => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'kad'    => '<path d="M12 3l2.1 6.3L20.5 12l-6.4 2.7L12 21l-2.1-6.3L3.5 12l6.4-2.7z"/>',
        'imej'   => '<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
        'cerita' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H11v18H6.5A2.5 2.5 0 0 1 4 18.5z"/><path d="M20 5.5A2.5 2.5 0 0 0 17.5 3H13v18h4.5a2.5 2.5 0 0 0 2.5-2.5z"/>',
        'klon'   => '<rect x="8" y="3" width="8" height="18" rx="2.5"/><path d="M12 7h.01M12 17h.01"/>',
        'suara'  => '<rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0"/><path d="M12 18v3"/>',
        'muzik'  => '<path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/>',
        'pembantu' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 21l1.9-5.4A8 8 0 1 1 21 12z"/><path d="M8.5 11h.01M12 11h.01M15.5 11h.01"/>',
        'galeri' => '<rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m21 15-4-4L7 21"/>',
        'naik'   => '<path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
        'cari'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'kilat'  => '<path d="m12 3 1.9 5.1 5.1 1.9-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/>',
        'foto'   => '<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
        'kotak'  => '<path d="M21 8V6l-9-3-9 3v2"/><path d="M3 8h18v12H3z"/><path d="M12 8v12"/>',
        'orang'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'info'   => '<circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/>',
        'panel'  => '<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/>',
        'dialog' => '<path d="M4 6h16v9H9l-5 4z"/><path d="M8 10h8M8 13h5"/>',
        'papan'  => '<rect x="3" y="5" width="7" height="14" rx="2"/><rect x="12" y="5" width="4" height="14" rx="2"/><rect x="18" y="5" width="3" height="14" rx="1.5"/>',
        'cantum' => '<path d="M4 4h6v16H4zM14 4h6v6h-6zM14 14h6v6h-6z"/>',
        'eksport' => '<rect x="3" y="4" width="18" height="16" rx="3"/><path d="M8 21h8"/><path d="m10 9 5 3-5 3z"/>',
        'wayang' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M8 5v14"/><path d="M16 5v14"/>',
        'dok'    => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h5"/><circle cx="16" cy="16" r="2"/>',
        'dokg'   => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M5 9h14M5 15h14"/><path d="M12 3v18"/>',
        'poster' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h5"/>',
        'pilih'  => '<path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="9"/>',
    ];
    $svg = fn (string $k) => '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($ikon[$k] ?? '') . '</svg>';

    // Senarai alat: [id, nama, kategori, tajuk kecil, penerangan, pane, ikon, baharu]
    $kumpulan = [
        ['Aliran kerja utama', [
            ['kad-produk', 'Kad Produk (Affiliate)', 'iklan', 'Iklan & Jualan', 'Foto produk + model, pelbagai latar & sudut POV tangan. Siap dengan kapsyen jualan dan prompt video.', 'kad', 'kad', false],
            ['cinema', 'Drama Bersiri (Cinema)', 'cerita', 'Cerita & Video', 'Sehingga 6 watak kekal konsisten, skrip, arah kamera dan prompt video — satu papan kerja.', 'cinema', 'wayang', false],
        ]],
        ['Cerita & video', [
            ['story', 'Story', 'cerita', 'Cerita', 'Skrip dan papan cerita berurutan daripada satu idea.', 'story', 'cerita', false],
            ['komik', 'Komik', 'cerita', 'Komik', '1 hingga 6 panel lengkap dengan belon dialog.', 'komik', 'panel', false],
            ['storyboard', 'Storyboard', 'cerita', 'Papan cerita', 'Papan grid dan timeline, sudut kamera dan skrip.', 'storyboard', 'papan', false],
            ['dialog', 'Prompt Dialog', 'cerita', 'Dialog', 'Dialog ramai watak ikut had kata.', 'dialog', 'dialog', true],
            ['stitch', 'Stitch', 'cerita', 'Cantum', 'Cantum klip, peralihan crossfade, tambah audio.', 'stitch', 'cantum', false],
            ['master', 'Master', 'cerita', 'Eksport', 'Eksport HD TikTok, Reels, Status.', 'master', 'eksport', false],
        ]],
        ['Visual & audio', [
            ['imej', 'Imej', 'visual', 'Imej', 'Jana imej, preset pantas, aspek 9:16 · 1:1 · 16:9.', 'imej', 'imej', false],
            ['poster', 'Poster', 'visual', 'Poster', 'Poster promosi, tajuk, produk dan tipografi.', 'poster', 'poster', false],
            ['sheet', 'Sheet', 'visual', 'Rujukan', 'Helaian rujukan watak/produk, pelbagai sudut.', 'sheet', 'dokg', false],
            ['clone', 'Clone', 'visual', 'Klon', 'Pecah video rujukan, ganti produk/watak awak.', 'clone', 'klon', true],
            ['voiceover', 'Voiceover', 'audio', 'Suara', 'Skrip → suara, 1 atau 2 pembicara.', 'voiceover', 'suara', false],
            ['muzik', 'Lirik & Muzik', 'audio', 'Muzik', 'Lirik dan prompt gaya untuk Suno AI.', 'muzik', 'muzik', true],
        ]],
        ['Bantuan', [
            ['assistant', 'AI Assistant', 'bantuan', 'Pembantu', 'Idea kandungan, semak skrip, tulis hook dan CTA.', 'assistant', 'pembantu', false],
            ['galeri', 'Galeri Studio', 'bantuan', 'Galeri', 'Semua hasil — imej, video, audio, dalam satu tempat.', 'galeri', 'galeri', false],
        ]],
    ];
@endphp

<div class="st-page" id="stSenarai">
    <div class="st-hero">
        <h1>Studio AI Bijan</h1>
        <p>Isi idea, pilih gaya — susun prompt, hasil dan bahan siap untuk TikTok, Reels dan WhatsApp Business.</p>
    </div>

    <div class="st-search">
        {!! $svg('cari') !!}
        <input class="input" type="search" id="stCari" placeholder="Cari alat — contoh: poster, suara, komik…" aria-label="Cari alat">
    </div>

    <div class="st-chips" id="stChips" aria-label="Kategori">
        <button type="button" data-kategori="semua" aria-pressed="true">Semua</button>
        <button type="button" data-kategori="iklan" aria-pressed="false">Iklan &amp; Jualan</button>
        <button type="button" data-kategori="cerita" aria-pressed="false">Cerita &amp; Video</button>
        <button type="button" data-kategori="visual" aria-pressed="false">Visual</button>
        <button type="button" data-kategori="audio" aria-pressed="false">Audio</button>
        <button type="button" data-kategori="bantuan" aria-pressed="false">Bantuan</button>
    </div>

    <div class="st-grid">
        <div class="stack">
            @foreach ($kumpulan as [$tajuk, $alat])
                <div class="st-sectlabel">
                    <h2>{{ $tajuk }}</h2>
                    <span>{{ count($alat) }} alat</span>
                </div>
                <div class="st-tools">
                    @foreach ($alat as [$id, $nama, $kat, $kicker, $desc, $pane, $ic, $baru])
                        <button type="button" class="st-tool{{ $loop->parent->first && $loop->first ? ' st-feature' : '' }}"
                                data-alat="{{ $pane }}" data-kategori="{{ $kat }}" data-nama="{{ $nama }}">
                            @if ($baru)<span class="st-new">BAHARU</span>@endif
                            <div class="st-top">
                                <span class="st-tile">{!! $svg($ic) !!}</span>
                                <span class="st-copy"><span class="st-kicker">{{ $kicker }}</span><b>{{ $nama }}</b></span>
                            </div>
                            <p class="st-desc">{{ $desc }}</p>
                            <span class="st-go">Buka {{ $nama }}</span>
                        </button>
                    @endforeach
                </div>
            @endforeach
            <div class="st-note" id="stTiada" hidden>Tiada alat sepadan. Cuba kata lain.</div>
        </div>

        <aside class="st-side">
            <div class="card">
                <div class="card-header">
                    <div><div class="card-title">Kredit Studio</div><div class="card-subtitle" id="stKreditSub">Memuatkan…</div></div>
                    <span class="badge badge-brand">Wallet</span>
                </div>
                <div class="card-body">
                    <div class="st-kredit-num" id="stKredit">—</div>
                    <div class="st-bar st-bar-kredit"><i id="stKreditBar"></i></div>
                    <a class="btn btn-sm st-block" href="/app/ai-gateway">Tambah kredit &amp; model</a>
                </div>
            </div>
            <div class="st-note">Setiap alat menghasilkan <strong>kerja siap</strong> (kapsyen, skrip, prompt) melalui AI — setiap jana guna kredit wallet. Penjana imej, video dan suara AI menyusul.</div>
        </aside>
    </div>
</div>

<div class="st-page" id="stAlat" hidden>
    <div class="st-crumbs"><a href="#" data-pulang>Studio</a><span>/</span><span id="stCrumb">Alat</span></div>
    <div class="st-toolhead">
        <span class="st-tile">{!! $svg('kilat') !!}</span>
        <div>
            <h1 id="stTajuk">Alat</h1>
            <p id="stSub">—</p>
        </div>
    </div>

    <!-- Kad Produk -->
    <section class="st-pane" id="p-kad" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Muat naik bahan</span><span class="st-hint">Wajib</span></div>
                    <div class="st-row st-row-2">
                        <label class="st-upload">{!! $svg('naik') !!}<b>Muat naik gambar produk</b><span>JPG / PNG · beberapa sudut</span>
                            <input type="file" accept="image/*" multiple hidden data-upload="stProduk"></label>
                        <label class="st-upload">{!! $svg('orang') !!}<b>Muat naik gambar model</b><span>Wajah tunggal paling jelas</span>
                            <input type="file" accept="image/*" multiple hidden data-upload="stProduk"></label>
                    </div>
                    <div class="st-thumbs" id="stProduk"></div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">2</span><span class="st-sectitle">Jenis model</span><span class="st-hint">Pilih satu</span></div>
                    <div class="st-seg" data-pilih>
                        <button type="button" aria-pressed="true">Tiada model</button>
                        <button type="button" aria-pressed="false">Model lelaki</button>
                        <button type="button" aria-pressed="false">Model perempuan</button>
                        <button type="button" aria-pressed="false">POV tangan</button>
                        <button type="button" aria-pressed="false">Custom</button>
                    </div>
                    <div class="field mt-3"><label class="label" for="kad-custom">Arahan model sendiri (jika pilih Custom)</label>
                        <input class="input" id="kad-custom" placeholder="cth. gadis Melayu 25 tahun, tudung hitam, gaya santai di dapur"></div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">3</span><span class="st-sectitle">Latar &amp; suasana</span></div>
                    <div class="st-row st-row-2">
                        <div class="field"><label class="label" for="kad-latar">Latar</label>
                            <select class="select" id="kad-latar"><option>Auto pilih terbaik</option><option>Rumah moden Malaysia</option><option>Studio putih bersih</option><option>Kedai / rak pajang</option><option>Dapur &amp; meja makan</option><option>Luar rumah, cahaya petang</option></select></div>
                        <div class="field"><label class="label" for="kad-mood">Mood</label>
                            <select class="select" id="kad-mood"><option>Ceria &amp; terang</option><option>Mewah &amp; eksklusif</option><option>Relax &amp; rawak</option><option>Urgent &amp; jualan</option></select></div>
                    </div>
                    <div class="st-switches">
                        <button type="button" class="st-switch" aria-pressed="true"><span class="st-knob"></span>Dialog BM dalam video</button>
                        <button type="button" class="st-switch" aria-pressed="true"><span class="st-knob"></span>Muzik latar</button>
                        <button type="button" class="st-switch" aria-pressed="false"><span class="st-knob"></span>Suara AI (voiceover)</button>
                    </div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">4</span><span class="st-sectitle">Strategi jualan</span><span class="st-hint">Wajib</span></div>
                    <div class="field"><label class="label" for="kad-strat">Apa yang nak dijual / angle</label>
                        <textarea class="textarea" id="kad-strat" maxlength="400" data-count="kad-c" placeholder="cth. serum vitamin C ni buat kulit cerah dalam 7 hari, untuk staf ofis yang selalu keluar matahari"></textarea>
                        <div class="st-counter"><span id="kad-c">0/400</span></div></div>
                    <div class="st-row st-row-3 mt-2">
                        <div class="field"><label class="label" for="kad-format">Format video</label>
                            <select class="select" id="kad-format"><option>UGC (pengalaman sendiri)</option><option>B-roll produk</option><option>Commercial (iklan kemas)</option></select></div>
                        <div class="field"><label class="label" for="kad-n">Imej per model</label>
                            <select class="select" id="kad-n"><option>2</option><option selected>4</option><option>6</option></select></div>
                        <div class="field"><label class="label" for="kad-ratio">Nisbah</label>
                            <select class="select" id="kad-ratio"><option>9:16 (TikTok/Reels)</option><option>1:1 (Shopee/IG)</option><option>16:9 (YouTube)</option></select></div>
                    </div>
                </div>
                <div class="st-note st-warn">Guna foto produk yang awak sendiri ada hak guna. AI Bijan tidak menyalin gambar pesaing.</div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Hasil</h2><span class="badge badge-neutral">Belum dijana</span></div>
                    <div class="st-empty">
                        <span class="st-big">{!! $svg('kad') !!}</span>
                        <b>Belum ada kad produk</b>
                        <span>Muat naik foto, isi strategi jualan, tekan "Jana Kad Produk". 4 imej, kapsyen BM dan prompt video masuk satu panel.</span>
                    </div>
                </div>
                <div class="st-cta"><button type="button" class="btn" data-jana>Jana Kad Produk</button></div>
            </aside>
        </div>
    </section>

    <!-- Imej -->
    <section class="st-pane" id="p-imej" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Preset pantas</span><span class="st-hint">Pilih satu</span></div>
                    <div class="st-presets" data-pilih>
                        @foreach (['Motret Studio' => 'orang', 'Foto Produk' => 'kotak', 'Thumbnail YT' => 'imej', 'Logo Jenama' => 'kilat', 'Pixar 3D' => 'foto'] as $namaPreset => $ic)
                            <button type="button" class="st-preset" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><span class="st-pi">{!! $svg($ic) !!}</span>{{ $namaPreset }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">2</span><span class="st-sectitle">Idea utama</span><span class="st-hint">Wajib</span></div>
                    <div class="field"><label class="label" for="im-idea">Apa yang nak digambar?</label>
                        <textarea class="textarea" id="im-idea" maxlength="500" data-count="im-c" placeholder="cth. botol serum di atas meja marmar, cahaya pagi"></textarea>
                        <div class="st-counter"><span id="im-c">0/500</span></div></div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">3</span><span class="st-sectitle">Gaya &amp; kamera</span></div>
                    <div class="st-row st-row-2">
                        <div class="field"><label class="label" for="im-gaya">Gaya</label><select class="select" id="im-gaya"><option>Realistik iklan</option><option>Sinematik</option><option>Pixar 3D</option><option>Anime</option></select></div>
                        <div class="field"><label class="label" for="im-kamera">Kamera</label><select class="select" id="im-kamera"><option>Close-up makro</option><option>Wide shot</option><option>Top-down</option></select></div>
                    </div>
                    <div class="st-row st-row-3 mt-2">
                        <div class="field"><label class="label">Bilangan</label><div class="st-seg" data-pilih><button type="button" aria-pressed="false">1</button><button type="button" aria-pressed="true">2</button><button type="button" aria-pressed="false">4</button></div></div>
                        <div class="field"><label class="label">Nisbah</label><div class="st-seg" data-pilih><button type="button" aria-pressed="true">9:16</button><button type="button" aria-pressed="false">1:1</button><button type="button" aria-pressed="false">16:9</button></div></div>
                    </div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Hasil imej</h2><span class="badge badge-neutral">Belum dijana</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('imej') !!}</span><b>Belum ada imej lagi</b><span>Tulis idea, pilih preset, tekan "Jana Imej" — awak dapat prompt imej siap pakai buat masa ini.</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Jana Imej</button></div>
            </aside>
        </div>
    </section>

    <!-- Poster -->
    <section class="st-pane" id="p-poster" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Kandungan poster</span><span class="st-hint">Wajib</span></div>
                    <div class="field"><label class="label" for="po-tajuk">Tajuk utama</label><input class="input" id="po-tajuk" placeholder="cth. Jualan 12.12"></div>
                    <div class="st-row st-row-2 mt-2">
                        <div class="field"><label class="label" for="po-sub">Sub tajuk</label><input class="input" id="po-sub" placeholder="cth. Diskaun 30% hari ini"></div>
                        <div class="field"><label class="label" for="po-harga">Badge harga</label><input class="input" id="po-harga" placeholder="cth. RM49 sahaja"></div>
                    </div>
                    <div class="field mt-2"><label class="label" for="po-cta">Panggilan tindakan</label><input class="input" id="po-cta" placeholder="cth. WhatsApp sekarang"></div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">2</span><span class="st-sectitle">Produk &amp; gaya</span></div>
                    <label class="st-upload">{!! $svg('naik') !!}<b>Muat naik gambar produk</b><span>PNG latar kosong paling baik</span>
                        <input type="file" accept="image/*" hidden data-upload="poProduk"></label>
                    <div class="st-thumbs" id="poProduk"></div>
                    <div class="st-row st-row-2 mt-2">
                        <div class="field"><label class="label" for="po-gaya">Gaya</label><select class="select" id="po-gaya"><option>Mewah gelap</option><option>Ceria terang</option><option>Minimalis putih</option><option>3D sticker</option></select></div>
                        <div class="field"><label class="label">Variasi</label><div class="st-seg" data-pilih><button type="button" aria-pressed="true">2</button><button type="button" aria-pressed="false">4</button></div></div>
                    </div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Hasil poster</h2><span class="badge badge-neutral">Belum dijana</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('poster') !!}</span><b>Belum ada poster</b><span>Isi tajuk dan produk, tekan "Jana Poster".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Jana Poster</button></div>
            </aside>
        </div>
    </section>

    <!-- Sheet -->
    <section class="st-pane" id="p-sheet" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Rujukan</span><span class="st-hint">Maks 3</span></div>
                    <label class="st-upload">{!! $svg('naik') !!}<b>Muat naik watak / produk</b><span>Helaian rujukan untuk jana yang konsisten</span>
                        <input type="file" accept="image/*" multiple hidden data-upload="shRujuk"></label>
                    <div class="st-thumbs" id="shRujuk"></div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">2</span><span class="st-sectitle">Jenis helaian</span></div>
                    <div class="st-seg" data-pilih><button type="button" aria-pressed="true">Watak</button><button type="button" aria-pressed="false">Produk</button><button type="button" aria-pressed="false">Auto</button></div>
                    <div class="field mt-3"><label class="label" for="sh-gaya">Gaya</label><select class="select" id="sh-gaya"><option>Realistik</option><option>Anime</option><option>Auto</option></select></div>
                    <div class="st-note st-note-ikon mt-3">{!! $svg('info') !!} <span>Helaian ini menjadi rujukan watak di Cinema supaya wajah kekal sama setiap babak.</span></div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Helaian rujukan</h2><span class="badge badge-neutral">Belum dijana</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('dokg') !!}</span><b>Belum ada helaian</b><span>Muat naik rujukan dan tekan "Jana Sheet".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Jana Sheet</button></div>
            </aside>
        </div>
    </section>

    <!-- Story -->
    <section class="st-pane" id="p-story" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Idea cerita</span><span class="st-hint">Wajib</span></div>
                    <div class="field"><label class="label" for="st-idea">Cerita ni tentang apa?</label>
                        <textarea class="textarea" id="st-idea" maxlength="600" data-count="st-c" placeholder="cth. peniaga kecil dapat pesanan besar pertama melalui TikTok"></textarea>
                        <div class="st-counter"><span id="st-c">0/600</span></div></div>
                    <div class="st-row st-row-2 mt-2">
                        <div class="field"><label class="label" for="st-nada">Nada</label><select class="select" id="st-nada"><option>Hangat &amp; menginspirasi</option><option>Seram</option><option>Lucu</option><option>Drama emosi</option></select></div>
                        <div class="field"><label class="label" for="st-gaya">Gaya visual</label><select class="select" id="st-gaya"><option>Sinematik Malaysia</option><option>Anime</option><option>Kartun</option></select></div>
                    </div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">2</span><span class="st-sectitle">Bab &amp; format</span></div>
                    <div class="st-row st-row-2">
                        <div class="field"><label class="label" for="st-bab">Bilangan bab</label><input class="input" id="st-bab" type="number" min="1" max="100" value="8"></div>
                        <div class="field"><label class="label">Nisbah</label><div class="st-seg" data-pilih><button type="button" aria-pressed="true">9:16</button><button type="button" aria-pressed="false">16:9</button></div></div>
                    </div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Papan bab</h2><span class="badge badge-neutral">Belum dijana</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('cerita') !!}</span><b>Belum ada cerita</b><span>Tulis idea, tekan "Jana Story".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Jana Story</button></div>
            </aside>
        </div>
    </section>

    <!-- Komik -->
    <section class="st-pane" id="p-komik" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Kisah &amp; panel</span><span class="st-hint">Wajib</span></div>
                    <div class="field"><label class="label" for="ko-idea">Jalan cerita</label>
                        <textarea class="textarea" id="ko-idea" maxlength="600" data-count="ko-c" placeholder="cth. dua beradik bergaduh pasal duit, kemudian damai"></textarea>
                        <div class="st-counter"><span id="ko-c">0/600</span></div></div>
                    <div class="field mt-2"><label class="label">Bilangan panel</label>
                        <div class="st-seg" data-pilih>@foreach ([1,2,3,4,5,6] as $n)<button type="button" aria-pressed="{{ $n === 4 ? 'true' : 'false' }}">{{ $n }}</button>@endforeach</div></div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Panel komik</h2><span class="badge badge-neutral">Belum dijana</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('panel') !!}</span><b>Belum ada panel</b><span>Tekan "Jana Komik".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Jana Komik</button></div>
            </aside>
        </div>
    </section>

    <!-- Storyboard -->
    <section class="st-pane" id="p-storyboard" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Skrip &amp; babak</span><span class="st-hint">Wajib</span></div>
                    <div class="field"><label class="label" for="sb-skrip">Skrip</label>
                        <textarea class="textarea" id="sb-skrip" maxlength="1200" data-count="sb-c" placeholder="Tampal skrip, atau tulis idea — kami pecah jadi babak"></textarea>
                        <div class="st-counter"><span id="sb-c">0/1200</span></div></div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Papan cerita</h2><span class="badge badge-neutral">Belum dijana</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('papan') !!}</span><b>Belum ada papan</b><span>Tekan "Jana Storyboard".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Jana Storyboard</button></div>
            </aside>
        </div>
    </section>

    <!-- Dialog -->
    <section class="st-pane" id="p-dialog" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Watak &amp; dialog</span><span class="st-hint">Wajib</span></div>
                    <div class="field"><label class="label" for="di-watak">Senarai watak (satu per baris)</label>
                        <textarea class="textarea" id="di-watak" placeholder="cth.&#10;Aina — ibu 34 tahun, tegas&#10;Hakim — adik lelaki, lawak"></textarea></div>
                    <div class="field mt-2"><label class="label" for="di-arahan">Arah dialog</label>
                        <textarea class="textarea" id="di-arahan" maxlength="400" data-count="di-c" placeholder="cth. perdebatan tentang risalah jualan"></textarea>
                        <div class="st-counter"><span id="di-c">0/400</span></div></div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Prompt video dialog</h2><span class="badge badge-neutral">Belum dijana</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('dialog') !!}</span><b>Belum ada dialog</b><span>Tekan "Jana Dialog".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Jana Dialog</button></div>
            </aside>
        </div>
    </section>

    <!-- Stitch -->
    <section class="st-pane" id="p-stitch" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Klip</span><span class="st-hint">Wajib</span></div>
                    <label class="st-upload">{!! $svg('naik') !!}<b>Muat naik klip</b><span>MP4 / MOV · susunan ikut pilihan</span>
                        <input type="file" accept="video/*" multiple hidden data-upload="sttKlip"></label>
                    <div class="st-thumbs" id="sttKlip"></div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">2</span><span class="st-sectitle">Peralihan &amp; audio</span></div>
                    <div class="st-row st-row-2">
                        <div class="field"><label class="label" for="sx-trans">Peralihan</label><select class="select" id="sx-trans"><option>Crossfade</option><option>Tiada</option></select></div>
                        <div class="field"><label class="label">Muzik</label><div class="st-seg" data-pilih><button type="button" aria-pressed="true">Ada</button><button type="button" aria-pressed="false">Tiada</button></div></div>
                    </div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Garis masa</h2><span class="badge badge-neutral">Belum dicantum</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('cantum') !!}</span><b>Belum ada garis masa</b><span>Muat naik klip, tekan "Cantum".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Cantum</button></div>
            </aside>
        </div>
    </section>

    <!-- Master -->
    <section class="st-pane" id="p-master" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Semakan sebelum muat naik</span></div>
                    <ul class="stack text-sm">
                        <li>✓ Semua klip ada audio (atau muzik ditambah)</li>
                        <li>✓ Nisbah 9:16 untuk TikTok / Reels / Status</li>
                        <li>✓ Kapsyen dan tagar disiapkan</li>
                        <li>✓ Tiada logo atau musik berhak cipta</li>
                    </ul>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Eksport</h2><span class="badge badge-neutral">Belum siap</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('eksport') !!}</span><b>Belum ada fail</b><span>Siapkan semakan, tekan "Eksport HD".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Eksport HD</button></div>
            </aside>
        </div>
    </section>

    <!-- Cinema -->
    <section class="st-pane" id="p-cinema" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Watak (maks 6)</span><span class="st-hint">Kekal konsisten</span></div>
                    <div class="st-row st-row-3">
                        @for ($w = 1; $w <= 3; $w++)
                            <div class="field"><label class="label">Watak {{ $w }}</label><input class="input" placeholder="Nama + umur + rupa"></div>
                        @endfor
                    </div>
                    <div class="st-note st-note-ikon mt-2">{!! $svg('info') !!} <span>Guna <button type="button" class="btn btn-sm" data-alat="sheet">Sheet</button> untuk kekalkan wajah watak setiap babak.</span></div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">2</span><span class="st-sectitle">Plot 4 fasa</span></div>
                    <div class="field"><label class="label" for="ci-plot">Plot ringkas</label>
                        <textarea class="textarea" id="ci-plot" maxlength="600" data-count="ci-c" placeholder="cth. jurujual sombong belajar merendah diri selepas pelanggan besar kembali"></textarea>
                        <div class="st-counter"><span id="ci-c">0/600</span></div></div>
                    <div class="field mt-2"><label class="label" for="ci-babak">Bilangan babak</label><input class="input" id="ci-babak" type="number" min="1" max="24" value="6"></div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Papan Drama</h2><span class="badge badge-neutral">Belum dijana</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('wayang') !!}</span><b>Belum ada drama</b><span>Tekan "Jana Drama".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Jana Drama</button></div>
            </aside>
        </div>
    </section>

    <!-- Clone -->
    <section class="st-pane" id="p-clone" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Video rujukan</span><span class="st-hint">Wajib</span></div>
                    <label class="st-upload">{!! $svg('naik') !!}<b>Muat naik video rujukan</b><span>MP4 · sehingga 60 saat</span>
                        <input type="file" accept="video/*" hidden data-upload="clVideo"></label>
                    <div class="st-thumbs" id="clVideo"></div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">2</span><span class="st-sectitle">Produk &amp; enjin</span></div>
                    <label class="st-upload">{!! $svg('kotak') !!}<b>Muat naik produk awak</b><span>Gambar produk atau watak pengganti</span>
                        <input type="file" accept="image/*" hidden data-upload="clProduk"></label>
                    <div class="st-thumbs" id="clProduk"></div>
                    <div class="field mt-3"><label class="label" for="cl-enjin">Enjin sasaran</label>
                        <select class="select" id="cl-enjin"><option>Google Flow</option><option>AI Studio</option><option>Higgsfield</option><option>VideoStudio</option></select></div>
                    <div class="field mt-2"><label class="label" for="cl-niche">Niche</label><input class="input" id="cl-niche" placeholder="cth. skincare, makanan laut, gadget"></div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Blueprint dikesan</h2><span class="badge badge-neutral">Belum dianalisis</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('klon') !!}</span><b>Belum ada blueprint</b><span>Muat naik video, tekan "Analisis &amp; Remix".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Analisis &amp; Remix</button></div>
            </aside>
        </div>
    </section>

    <!-- Voiceover -->
    <section class="st-pane" id="p-voiceover" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Preset</span></div>
                    <div class="st-presets" data-pilih>
                        @foreach (['Iklan TikTok', 'Cerita Seram', 'Berita · Fakta', 'Lawak Santai', 'ASMR · Tenang'] as $vp)
                            <button type="button" class="st-preset" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><span class="st-pi">{!! $svg('suara') !!}</span>{{ $vp }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">2</span><span class="st-sectitle">Skrip</span><span class="st-hint">Wajib</span></div>
                    <div class="field"><label class="label" for="vo-skrip">Teks yang nak dibaca</label>
                        <textarea class="textarea" id="vo-skrip" maxlength="2500" data-count="vo-c" placeholder="Tampal skrip di sini"></textarea>
                        <div class="st-counter"><span id="vo-c">0/2500</span></div></div>
                    <div class="st-switches">
                        <button type="button" class="st-switch" aria-pressed="true"><span class="st-knob"></span>Bersihkan teks</button>
                        <button type="button" class="st-switch" aria-pressed="false"><span class="st-knob"></span>Polish dengan AI</button>
                    </div>
                </div>
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">3</span><span class="st-sectitle">Suara &amp; gaya</span></div>
                    <div class="st-row st-row-2">
                        <div class="field"><label class="label">Pembicara</label><div class="st-seg" data-pilih><button type="button" aria-pressed="true">1</button><button type="button" aria-pressed="false">2</button></div></div>
                        <div class="field"><label class="label" for="vo-bahasa">Bahasa</label><select class="select" id="vo-bahasa"><option>Melayu</option><option>English</option></select></div>
                    </div>
                    <div class="field mt-2"><label class="label" for="vo-suara">Suara</label><select class="select" id="vo-suara"><option>Perempuan tenang</option><option>Perempuan ceria</option><option>Lelaki yakin</option></select></div>
                    <div class="field mt-2"><label class="label">Laju</label>
                        <div class="st-range"><input type="range" min="0.7" max="1.3" step="0.05" value="1" data-out="vo-laju" data-unit="×"><output id="vo-laju">1×</output></div></div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Hasil audio</h2><span class="badge badge-neutral">Belum dijana</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('suara') !!}</span><b>Belum ada audio</b><span>Tekan "Jana Suara".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Jana Suara</button></div>
            </aside>
        </div>
    </section>

    <!-- Lirik & Muzik -->
    <section class="st-pane" id="p-muzik" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="st-sec">
                    <div class="st-sechead"><span class="st-num">1</span><span class="st-sectitle">Topik &amp; gaya</span><span class="st-hint">Wajib</span></div>
                    <div class="field"><label class="label" for="mu-topik">Untuk apa / tentang apa?</label>
                        <textarea class="textarea" id="mu-topik" maxlength="500" data-count="mu-c" placeholder="cth. durian blend untuk sambutan musim durian"></textarea>
                        <div class="st-counter"><span id="mu-c">0/500</span></div></div>
                    <div class="st-row st-row-2 mt-2">
                        <div class="field"><label class="label" for="mu-genre">Genre</label><select class="select" id="mu-genre"><option>Pop</option><option>Rap</option><option>Dangdut</option><option>Raya</option></select></div>
                        <div class="field"><label class="label" for="mu-bahasa">Bahasa</label><select class="select" id="mu-bahasa"><option>Melayu</option><option>English</option><option>Rojak</option></select></div>
                    </div>
                    <div class="field mt-2"><label class="label" for="mu-tempo">Tempo</label><select class="select" id="mu-tempo"><option>Santai</option><option>Sedang</option><option>Cepat</option></select></div>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-result">
                    <div class="st-resulthead"><h2>Lirik &amp; style prompt</h2><span class="badge badge-neutral">Belum dijana</span></div>
                    <div class="st-empty"><span class="st-big">{!! $svg('muzik') !!}</span><b>Belum ada lirik</b><span>Tekan "Jana Lirik".</span></div>
                </div>
                <div class="st-cta"><button type="button" class="btn btn-primary" data-jana>Jana Lirik</button></div>
            </aside>
        </div>
    </section>

    <!-- AI Assistant -->
    <section class="st-pane" id="p-assistant" hidden>
        <div class="st-grid">
            <div class="st-form">
                <div class="card st-chat-card">
                    <div class="st-chat" id="stChat" aria-live="polite">
                        <div class="st-msg"><span class="st-av" aria-hidden="true">AI</span><div class="st-bub">
                            <p>Hai! Saya pembantu kandungan awak. Tanya idea, hook, skrip atau kapsyen jualan.</p><p class="text-muted">Setiap jawapan guna kredit wallet syarikat.</p>
                        </div></div>
                    </div>
                    <div class="st-quick mt-2">
                        <button type="button" data-pantas="Bagi 5 idea konten untuk produk saya minggu ini.">💡 Idea konten</button>
                        <button type="button" data-pantas="Bagi 5 hook 0–3 saat untuk TikTok, BM rojak.">🪝 Bina hook</button>
                        <button type="button" data-pantas="Tulis kapsyen jualan pendek + tagar untuk WhatsApp Business.">✍️ Kapsyen jualan</button>
                        <button type="button" data-pantas="Tulis skrip 15 saat untuk video produk.">🎬 Skrip 15 saat</button>
                    </div>
                    <div class="st-compose mt-2">
                        <textarea class="textarea" id="stMesej" rows="1" placeholder="Tanya apa sahaja — idea, hook, semak skrip…" aria-label="Mesej"></textarea>
                        <button type="button" class="btn btn-primary" id="stHantar">Hantar</button>
                    </div>
                    <p class="text-xs text-muted mt-2">AI boleh silap. Semak fakta produk dan harga sebelum tayang.</p>
                </div>
            </div>
            <aside class="st-side">
                <div class="st-note">Untuk konteks penuh (jenama, produk, harga), sedang dikumpul. Buat masa ini, sebut sahaja produk dan sasaran dalam mesej.</div>
            </aside>
        </div>
    </section>

    <!-- Galeri -->
    <section class="st-pane" id="p-galeri" hidden>
        <div class="st-gal">
            <div class="st-gal-item"><div class="st-gal-frame">🧴</div><div class="st-gal-meta"><b>Hasil Studio</b><span>Hasil setiap alat muncul dalam panel hasil alat itu</span></div></div>
        </div>
        <div class="st-note st-note-ikon mt-2">{!! $svg('galeri') !!} <span>Hasil teks disimpan dalam pelayar awak sahaja buat masa ini. Fail yang dimuat naik dipratonton pada halaman ini dan tidak dihantar ke pelayan.</span></div>
    </section>
</div>

<script type="module" src="{{ asset('js/studio-ui.js') }}?v={{ @filemtime(public_path('js/studio-ui.js')) }}"></script>
@endsection
