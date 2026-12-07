@php
    $t = $lang === 'en';
    $tr = fn (string $ms, string $en) => $t ? $en : $ms;
    $brand = '#7C5CFF';
    $accent = '#3B82F6';
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" class="landing">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tr('AI Bijan — Platform Pertumbuhan Perniagaan AI', 'AI Bijan — Your AI Business Growth Platform') }}</title>
    <meta name="description" content="{{ $tr(
        'Satu platform AI untuk perniagaan: ruang kerja AI, studio kreatif, media sosial autonomi dan ejen AI. Harga telus — pakej SaaS dan kredit token AI.',
        'One AI platform for business: AI workspace, creative studio, autonomous social media and AI agents. Transparent pricing — SaaS plans and AI token credits.'
    ) }}">
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="AI Bijan — {{ $tr('Kerja perniagaan awak. Pasukan AI awak.', 'Your Business. Your AI Team.') }}">
    <meta property="og:description" content="{{ $tr('Ruang kerja AI, studio kreatif, media sosial autonomi dan ejen AI — satu akaun, satu wallet token.', 'AI workspace, creative studio, autonomous social and AI agents — one account, one token wallet.') }}">
    <meta property="og:url" content="{{ url('/') }}">
    <meta name="theme-color" content="#0A0B17">
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'AI Bijan',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web',
        'url' => url('/'),
        'description' => $tr('Platform pertumbuhan perniagaan AI.', 'AI business growth platform.'),
        'offers' => collect($plans)->map(fn ($p) => [
            '@type' => 'Offer',
            'name' => $p['name'],
            'price' => $p['price_monthly'],
            'priceCurrency' => 'MYR',
            'url' => url('/register'),
        ])->values()->all(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ @filemtime(public_path('assets/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/landing.css') }}?v={{ @filemtime(public_path('assets/landing.css')) }}">
</head>
<body class="lp">
<a class="lp-skip" href="#utama">{{ $tr('Langkau ke kandungan', 'Skip to content') }}</a>

<header class="lp-nav" id="nav">
    <a class="lp-logo" href="{{ url('/') }}" aria-label="AI Bijan">
        <span class="lp-logo-mark" aria-hidden="true">B</span>
        <span>AI&nbsp;Bijan</span>
    </a>

    <nav class="lp-links" aria-label="{{ $tr('Navigasi utama', 'Main navigation') }}">
        <a href="#workspace">{{ $tr('Ruang Kerja', 'Workspace') }}</a>
        <a href="#studio">{{ $tr('Studio', 'Studio') }}</a>
        <a href="#sosial">{{ $tr('Sosial', 'Social') }}</a>
        <a href="#ejen">{{ $tr('Ejen AI', 'AI Agents') }}</a>
        <a href="#harga">{{ $tr('Harga', 'Pricing') }}</a>
        <a href="#soalan-faq">FAQ</a>
    </nav>

    <div class="lp-nav-actions">
        <a class="lp-lang" href="{{ request()->fullUrlWithQuery(['lang' => $t ? 'ms' : 'en']) }}" hreflang="{{ $t ? 'ms' : 'en' }}" aria-label="{{ $tr('Tukar ke English', 'Tukar ke Bahasa Melayu') }}">{{ $t ? 'BM' : 'EN' }}</a>
        <a class="lp-btn lp-btn-ghost" href="/login">{{ $tr('Log Masuk', 'Log in') }}</a>
        @if (! empty($plans))
            <a class="lp-btn lp-btn-primary" href="#harga">{{ $tr('Mula Percuma', 'Get Started') }}</a>
        @else
            <a class="lp-btn lp-btn-primary" href="/register">{{ $tr('Mula Percuma', 'Get Started') }}</a>
        @endif
    </div>

    <button class="lp-burger" type="button" aria-label="{{ $tr('Buka menu', 'Open menu') }}" aria-expanded="false" aria-controls="navMobile" data-burger>
        <span></span><span></span>
    </button>
</header>

<div class="lp-mobile-menu" id="navMobile" hidden>
    <a href="#workspace">{{ $tr('Ruang Kerja', 'Workspace') }}</a>
    <a href="#studio">{{ $tr('Studio', 'Studio') }}</a>
    <a href="#sosial">{{ $tr('Sosial', 'Social') }}</a>
    <a href="#ejen">{{ $tr('Ejen AI', 'AI Agents') }}</a>
    <a href="#harga">{{ $tr('Harga', 'Pricing') }}</a>
    <a href="#soalan-faq">FAQ</a>
    <a href="/login">{{ $tr('Log Masuk', 'Log in') }}</a>
    <a class="lp-btn lp-btn-primary" href="/register">{{ $tr('Mula Percuma', 'Get Started') }}</a>
</div>

<main id="utama">
    {{-- 1. HERO --}}
    <section class="lp-hero">
        <div class="lp-hero-bg" aria-hidden="true"><span class="lp-orb lp-orb-a"></span><span class="lp-orb lp-orb-b"></span><span class="lp-grid"></span></div>
        <div class="lp-wrap lp-hero-inner">
            <span class="lp-pill"><span class="lp-dot"></span>{{ $tr('Platform Pertumbuhan Perniagaan AI', 'AI Business Growth Platform') }}</span>
            <h1>
                {{ $tr('Kerja perniagaan awak.', 'Your Business.') }}<br>
                <span class="lp-grad">{{ $tr('Pasukan AI awak.', 'Your AI Team.') }}</span>
            </h1>
            <p class="lp-lead">
                {{ $tr(
                    'Cipta kandungan, automasi pemasaran, jana imej dan video, dan laksana ejen AI pintar — semuanya dalam satu platform. Satu akaun, satu wallet token AI.',
                    'Create content, automate marketing, generate media and deploy intelligent AI agents — all in one platform. One account, one AI token wallet.'
                ) }}
            </p>
            <div class="lp-cta-row">
                <a class="lp-btn lp-btn-primary lp-btn-lg" href="/register">{{ $tr('Mula Percuma', 'Get Started Free') }}</a>
                <a class="lp-btn lp-btn-ghost lp-btn-lg" href="#workspace">{{ $tr('Terokai Platform', 'Explore the Platform') }}</a>
            </div>
            <p class="lp-micro">
                {{ str_replace(':hari', (string) $trialDays, $tr('Percubaan :hari hari · Tiada kad kredit diperlukan', ':hari-day free trial · No credit card required')) }}
            </p>

            {{-- Bingkai produk: boleh diganti dengan tangkapan skrin sebenar --}}
            <div class="lp-shot" role="img" aria-label="{{ $tr('Pratonton paparan AI Bijan', 'AI Bijan dashboard preview') }}">
                <div class="lp-shot-bar"><span></span><span></span><span></span><em>app.aibijan.my</em></div>
                <div class="lp-shot-body">
                    <div class="lp-shot-side">
                        <b>B</b>
                        <i class="on"></i><i></i><i></i><i></i><i></i><i></i>
                    </div>
                    <div class="lp-shot-main">
                        <div class="lp-shot-cards">
                            <div class="lp-mini"><small>{{ $tr('Kredit tersedia', 'Credits available') }}</small><strong class="lp-grad">{{ number_format(5000, 0, '.', ',') }}</strong><span class="lp-up">+ RM50.00</span></div>
                            <div class="lp-mini"><small>{{ $tr('Akaun sosial', 'Social accounts') }}</small><strong>10</strong><span>{{ $tr('platform disokong', 'platforms supported') }}</span></div>
                            <div class="lp-mini"><small>{{ $tr('Model AI', 'AI models') }}</small><strong class="lp-grad">{{ max(1, count($models)) }}</strong><span>{{ $tr('satu katalog', 'one catalogue') }}</span></div>
                        </div>
                        <div class="lp-shot-panel">
                            <div class="lp-msg from-ai"><span>AI</span><p>{{ $tr('Siap. Saya dah jadualkan 12 catatan dan sedia 3 imej produk.', 'Done. I scheduled 12 posts and prepared 3 product images.') }}</p></div>
                            <div class="lp-msg from-user"><p>{{ $tr('Teruskan — luluskan sahaja bila siap.', 'Go ahead — just ask whenever ready.') }}</p></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. AI WORKSPACE --}}
    <section class="lp-section" id="workspace">
        <div class="lp-wrap lp-split">
            <div>
                <span class="lp-eyebrow">{{ $tr('Ruang Kerja AI', 'AI Workspace') }}</span>
                <h2>{{ $tr('Satu tempat untuk fikir, tulis dan selesaikan kerja.', 'One place to think, write and get work done.') }}</h2>
                <p class="lp-body">{{ $tr(
                    'Chat dengan model AI terbaik, ringkas dokumen, rancang kerja dan tanya soalan tentang perniagaan awak — semua dengan konteks syarikat yang betul.',
                    'Chat with top AI models, summarise documents, plan work and ask questions about your business — with the right company context.'
                ) }}</p>
                <ul class="lp-list">
                    <li>{{ $tr('Multi-model: pilih model ikut tugas, bukan ikut harga.', 'Multi-model: choose a model for the task, not the price.') }}</li>
                    <li>{{ $tr('PII di-redaksi sebelum dihantar ke pembekal AI.', 'PII is redacted before reaching the AI provider.') }}</li>
                    <li>{{ $tr('Setiap permintaan direkod — token, kos dan model.', 'Every request is logged — tokens, cost and model.') }}</li>
                </ul>
            </div>
            <div class="lp-visual">
                <div class="lp-chat">
                    <div class="lp-chat-head"><b>{{ $tr('Ruang Kerja', 'Workspace') }}</b><span class="lp-badge">{{ $tr('Model terpilih', 'Best model') }}</span></div>
                    <div class="lp-bubble">{{ $tr('Ringkaskan laporan jualan bulan ini dan cadangkan 3 tindakan.', 'Summarise this month’s sales report and suggest 3 actions.') }}</div>
                    <div class="lp-bubble lp-bubble-ai"><span class="lp-tag">AI</span>{{ $tr('Jualan naik 12%. (1) Dorong semula pelanggan lama. (2) Naikkan stok 2 produk terlaris. (3) Hantar tawaran kepada 40 bakal pelanggan.', 'Sales up 12%. (1) Re-engage old customers. (2) Restock 2 best sellers. (3) Send offers to 40 leads.') }}</div>
                    <div class="lp-chat-input"><span>{{ $tr('Tanya apa sahaja…', 'Ask anything…') }}</span><b>↵</b></div>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. AI CREATIVE STUDIO --}}
    <section class="lp-section lp-alt" id="studio">
        <div class="lp-wrap lp-split lp-reverse">
            <div>
                <span class="lp-eyebrow">{{ $tr('Studio Kreatif AI', 'AI Creative Studio') }}</span>
                <h2>{{ $tr('Imej, video dan suara — dijana dalam beberapa minit.', 'Images, video and voice — generated in minutes.') }}</h2>
                <p class="lp-body">{{ $tr(
                    'Tulis prompt, pilih gaya, dan jana bahan kreatif untuk kempen awak. Setiap penjanaan direkod dan diambil bayar dari wallet token yang sama.',
                    'Write a prompt, pick a style and generate creative for your campaign. Every generation is logged and paid from the same token wallet.'
                ) }}</p>
                <ul class="lp-list">
                    <li>{{ $tr('Imej produk, banner dan visual media sosial.', 'Product images, banners and social visuals.') }}</li>
                    <li>{{ $tr('Video pendek dan animasi untuk iklan.', 'Short video and motion for ads.') }}</li>
                    <li>{{ $tr('Suara untuk video dan ulasan produk.', 'Voice for videos and product explainers.') }}</li>
                </ul>
            </div>
            <div class="lp-visual lp-tiles">
                <div class="lp-tile t1"><span>{{ $tr('Imej', 'Image') }}</span></div>
                <div class="lp-tile t2"><span>{{ $tr('Video', 'Video') }}</span></div>
                <div class="lp-tile t3"><span>{{ $tr('Suara', 'Voice') }}</span></div>
                <div class="lp-tile t4"><span>{{ $tr('Banner', 'Banner') }}</span></div>
            </div>
        </div>
    </section>

    {{-- 4. AI SOCIAL --}}
    <section class="lp-section" id="sosial">
        <div class="lp-wrap">
            <div class="lp-center">
                <span class="lp-eyebrow">{{ $tr('Pengurusan Media Sosial Autonomi', 'Autonomous Social Media') }}</span>
                <h2>{{ $tr('Media sosial perniagaan awak, diurus sendiri — dengan kawalan awak.', 'Your business social media, managed for you — on your terms.') }}</h2>
                <p class="lp-body lp-narrow">{{ $tr(
                    'Jadualkan catatan ke semua platform dari satu tempat. Polisi awak tentukan bila AI boleh siar sendiri, dan bila ia perlu tunggu kelulusan awak. Henti kecemasan satu klik.',
                    'Schedule posts across every platform from one place. Your policy decides when AI can publish on its own and when it waits for your approval. One-click emergency stop.'
                ) }}</p>
            </div>
            <div class="lp-three">
                <div class="lp-card">
                    <div class="lp-ico">◷</div>
                    <h3>{{ $tr('Jadual & terbit', 'Schedule & publish') }}</h3>
                    <p>{{ $tr('Tulis sekali, siar ke semua platform yang disambung. Penjadual berjalan setiap minit dan mencuba semula kegagalan.', 'Write once, publish to every connected platform. The scheduler runs every minute and retries failures.') }}</p>
                </div>
                <div class="lp-card">
                    <div class="lp-ico">✓</div>
                    <h3>{{ $tr('Kelulusan manusia', 'Human approval') }}</h3>
                    <p>{{ $tr('Mod ketat: setiap siaran menunggu awak luluskan. Mod automatik: AI siar terus dalam sempadan polisi.', 'Strict mode: every post waits for your approval. Auto mode: AI publishes within your policy bounds.') }}</p>
                </div>
                <div class="lp-card">
                    <div class="lp-ico">■</div>
                    <h3>{{ $tr('Henti kecemasan', 'Emergency stop') }}</h3>
                    <p>{{ $tr('Satu butang menghentikan semua siaran automatik serta-merta, tanpa menyentuh catatan yang sudah berjadual untuk awak.', 'One button halts every automatic post instantly, without touching the drafts you scheduled yourself.') }}</p>
                </div>
            </div>
            <div class="lp-platforms" aria-label="{{ $tr('Platform disokong', 'Supported platforms') }}">
                @foreach (['Facebook', 'Instagram', 'Threads', 'X', 'TikTok', 'YouTube', 'LinkedIn', 'Pinterest', 'Bluesky', 'Google Business'] as $plat)
                    <span>{{ $plat }}</span>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. AI AGENTS + 6. AUTOMATION --}}
    <section class="lp-section lp-alt" id="ejen">
        <div class="lp-wrap lp-split">
            <div>
                <span class="lp-eyebrow">{{ $tr('Ejen AI & Automasi', 'AI Agents & Automation') }}</span>
                <h2>{{ $tr('Pasukan AI yang bekerja sambil awak tidur.', 'An AI team that works while you sleep.') }}</h2>
                <p class="lp-body">{{ $tr(
                    'Berikan ejen AI tugas berulang: susun kandungan, pantau pertanyaan pelanggan, sedia draf tawaran. Awak kekal sebagai ketua — kelulusan kekal di tangan awak.',
                    'Give AI agents the repeat work: draft content, watch customer enquiries, prepare quotes. You stay in charge — approval stays with you.'
                ) }}</p>
                <ul class="lp-list">
                    <li>{{ $tr('Ejen berjalan ikut jadual atau pencetus peristiwa.', 'Agents run on a schedule or on events.') }}</li>
                    <li>{{ $tr('Setiap tindakan ada jejak audit.', 'Every action is audited.') }}</li>
                    <li>{{ $tr('Boleh diunjurkan ke modul perniagaan sedia ada.', 'Connects to your existing business modules.') }}</li>
                </ul>
            </div>
            <div class="lp-visual">
                <div class="lp-flow">
                    <div class="lp-node n1"><span>{{ $tr('Pencetus', 'Trigger') }}</span><b>{{ $tr('Pelanggan baru', 'New customer') }}</b></div>
                    <div class="lp-arrow" aria-hidden="true">↓</div>
                    <div class="lp-node n2"><span>{{ $tr('Ejen AI', 'AI Agent') }}</span><b>{{ $tr('Sedia draf e-mel', 'Draft welcome email') }}</b></div>
                    <div class="lp-arrow" aria-hidden="true">↓</div>
                    <div class="lp-node n3"><span>{{ $tr('Kelulusan', 'Approval') }}</span><b>{{ $tr('Awak tekan lulus', 'You approve') }}</b></div>
                    <div class="lp-arrow" aria-hidden="true">↓</div>
                    <div class="lp-node n4"><span>{{ $tr('Hantar', 'Send') }}</span><b>{{ $tr('E-mel dihantar', 'Email sent') }}</b></div>
                </div>
            </div>
        </div>
    </section>

    {{-- 7. MODELS --}}
    <section class="lp-section" id="model">
        <div class="lp-wrap">
            <div class="lp-center">
                <span class="lp-eyebrow">{{ $tr('Model AI', 'AI Models') }}</span>
                <h2>{{ $tr('Banyak model terbaik. Satu platform.', 'Many leading models. One platform.') }}</h2>
                <p class="lp-body lp-narrow">{{ $tr(
                    'AI Bijan menghala permintaan ke model yang sesuai dengan tugas. Katalog di bawah dibaca terus dari platform — hanya model yang aktif.',
                    'AI Bijan routes requests to the model that fits the task. The catalogue below is read straight from the platform — active models only.'
                ) }}</p>
            </div>
            @if (count($models))
                <div class="lp-models">
                    @foreach ($models as $m)
                        <div class="lp-model">
                            <b>{{ $m['display_name'] }}</b>
                            <span class="lp-badge">{{ $m['tier_label'] ?? $m['tier'] }}</span>
                            @if (! empty($m['best_for']))
                                <p>{{ $m['best_for'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="lp-body lp-center">{{ $tr('Katalog model sedang dikemas kini.', 'The model catalogue is being updated.') }}</p>
            @endif
        </div>
    </section>

    {{-- 8. HOW IT WORKS --}}
    <section class="lp-section lp-alt" id="cara">
        <div class="lp-wrap">
            <div class="lp-center">
                <span class="lp-eyebrow">{{ $tr('Cara Ia Berfungsi', 'How It Works') }}</span>
                <h2>{{ $tr('Tiga langkah untuk mula.', 'Three steps to start.') }}</h2>
            </div>
            <ol class="lp-steps">
                <li><b>01</b><h3>{{ $tr('Daftar', 'Sign up') }}</h3><p>{{ str_replace(':hari', (string) $trialDays, $tr('Cipta akaun dan mula percubaan :hari hari tanpa kad kredit.', 'Create an account and start a :hari-day trial, no card needed.')) }}</p></li>
                <li><b>02</b><h3>{{ $tr('Pilih pakej & kredit', 'Choose a plan & credits') }}</h3><p>{{ $tr('Langganan SaaS untuk akses platform; kredit token untuk guna AI. Setiap kos dapat dilihat sebelum awak belanja.', 'SaaS subscription for platform access; token credits to use AI. Every charge is visible before you spend.') }}</p></li>
                <li><b>03</b><h3>{{ $tr('Guna AI', 'Use AI') }}</h3><p>{{ $tr('Chat, jana, jadual dan automasi — semuanya dari satu dashboard.', 'Chat, generate, schedule and automate — all from one dashboard.') }}</p></li>
            </ol>
        </div>
    </section>

    {{-- 9 + 10. PRICING --}}
    <section class="lp-section" id="harga">
        <div class="lp-wrap">
            <div class="lp-center">
                <span class="lp-eyebrow">{{ $tr('Harga', 'Pricing') }}</span>
                <h2>{{ $tr('Dua sumber kos, tiada kejutan.', 'Two ways to pay, no surprises.') }}</h2>
                <p class="lp-body lp-narrow">{{ $tr(
                    'Langganan berbayar bulanan untuk akses platform. Kredit token AI prabayar — 1 kredit = RM0.01 — digunakan ikut penggunaan sebenar. Batal bila-bila masa.',
                    'A monthly subscription for platform access. Prepaid AI token credits — 1 credit = RM0.01 — used by actual consumption. Cancel anytime.'
                ) }}</p>
            </div>

            <h3 class="lp-h3">{{ $tr('Pakej Langganan SaaS', 'SaaS Subscription Plans') }}</h3>
            @if (count($plans))
                <div class="lp-plans">
                    @foreach ($plans as $i => $p)
                        <div class="lp-plan {{ $i === 1 ? 'featured' : '' }}">
                            @if ($i === 1)<span class="lp-ribbon">{{ $tr('Paling Popular', 'Most Popular') }}</span>@endif
                            <h4>{{ $p['name'] }}</h4>
                            @if ($p['description'] && $lang === 'en')
                                <p class="lp-plan-desc">{{ $p['description'] }}</p>
                            @endif
                            <div class="lp-price">
                                <span class="cur">RM</span><span class="amt">{{ $p['price_monthly'] }}</span><span class="per">/{{ $tr('bulan', 'mo') }}</span>
                            </div>
                            @if ($p['price_yearly'])
                                <p class="lp-year">{{ $tr('RM', 'RM') }}{{ $p['price_yearly'] }}/{{ $tr('tahun — 2 bulan percuma', 'year — 2 months free') }}</p>
                            @endif
                            <ul>
                                @if ($p['ai_credits_monthly'] > 0)
                                    <li>{{ number_format($p['ai_credits_monthly'], 0, '.', ',') }} {{ $tr('kredit AI / bulan', 'AI credits / month') }}</li>
                                @endif
                                @if ($p['max_users'] > 0)
                                    <li>{{ $tr('Sehingga', 'Up to') }} {{ $p['max_users'] }} {{ $tr('pengguna', 'users') }}</li>
                                @endif
                                @foreach ($p['features'] as $f)
                                    <li>{{ is_array($f) ? ($f['label'] ?? '') : $f }}</li>
                                @endforeach
                            </ul>
                            <a class="lp-btn {{ $i === 1 ? 'lp-btn-primary' : 'lp-btn-ghost' }} lp-btn-block" href="/register?plan={{ urlencode($p['code']) }}">{{ $tr('Mula Percubaan', 'Start trial') }}</a>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="lp-body lp-center">{{ $tr('Pakej langganan akan diumumkan. Mulakan percubaan percuma sekarang.', 'Subscription plans are coming. Start the free trial now.') }}</p>
            @endif

            <h3 class="lp-h3">{{ $tr('Pakej Kredit Token AI', 'AI Token Credit Packages') }}</h3>
            <p class="lp-note">{{ $tr('1 kredit = RM0.01. Kredit masuk ke wallet hanya selepas bayaran disahkan. Kredit tidak digunakan? Baki kekal mengikut tempoh pakej.', '1 credit = RM0.01. Credits reach your wallet only after payment is confirmed. Unused credits remain for the package’s validity period.') }}</p>
            @if (count($packages))
                <div class="lp-packs">
                    @foreach ($packages as $k)
                        <div class="lp-pack {{ ! empty($k['is_promo']) ? 'promo' : '' }}">
                            @if (! empty($k['is_promo']))<span class="lp-badge">{{ $tr('Promo', 'Promo') }}</span>@endif
                            <h4>{{ $k['name'] }}</h4>
                            <div class="lp-price"><span class="cur">RM</span><span class="amt">{{ $k['price'] }}</span></div>
                            <p class="lp-pack-credits">{{ number_format($k['credits'], 0, '.', ',') }} {{ $tr('kredit', 'credits') }} · {{ $tr('nilai', 'value') }} RM{{ $k['rm_value'] }}</p>
                            <a class="lp-btn lp-btn-ghost lp-btn-block" href="/register">{{ $tr('Beli selepas daftar', 'Buy after sign-up') }}</a>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="lp-body lp-center">{{ $tr('Pakej kredit akan dipaparkan di sini.', 'Credit packages will appear here.') }}</p>
            @endif
        </div>
    </section>

    {{-- 11. INTEGRATIONS --}}
    <section class="lp-section lp-alt" id="integrasi">
        <div class="lp-wrap">
            <div class="lp-center">
                <span class="lp-eyebrow">{{ $tr('Ekosistem Integrasi', 'Integration Ecosystem') }}</span>
                <h2>{{ $tr('Bersambung dengan alat yang awak guna.', 'Connects with the tools you already use.') }}</h2>
            </div>
            <div class="lp-two">
                <div class="lp-card">
                    <h3>{{ $tr('Pembekal AI', 'AI Providers') }}</h3>
                    <p>{{ $tr('Model dari pelbagai pembekal melalui satu gateway — API key kekal di platform, tidak pernah dihantar ke pelayar.', 'Models from multiple providers through one gateway — provider keys stay on the platform, never sent to the browser.') }}</p>
                </div>
                <div class="lp-card">
                    <h3>{{ $tr('Platform Sosial', 'Social Platforms') }}</h3>
                    <p>{{ $tr('Facebook, Instagram, Threads, X, TikTok, YouTube, LinkedIn, Pinterest, Bluesky dan Google Business.', 'Facebook, Instagram, Threads, X, TikTok, YouTube, LinkedIn, Pinterest, Bluesky and Google Business.') }}</p>
                </div>
                <div class="lp-card">
                    <h3>{{ $tr('Pembayaran', 'Payments') }}</h3>
                    <p>{{ $tr('Kredit token dibeli melalui invois selamat; kredit hanya ditambah selepas pembayaran disahkan.', 'Token credits are bought through a secure invoice; credits are added only after payment is confirmed.') }}</p>
                </div>
                <div class="lp-card">
                    <h3>{{ $tr('API & Automasi', 'API & Automation') }}</h3>
                    <p>{{ $tr('Guna AI Bijan dalam aplikasi awak sendiri melalui API dengan kunci API yang boleh dibatalkan.', 'Use AI Bijan in your own apps through an API with revocable API keys.') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 12. USE CASES --}}
    <section class="lp-section" id="guna">
        <div class="lp-wrap">
            <div class="lp-center">
                <span class="lp-eyebrow">{{ $tr('Kes Penggunaan', 'Use Cases') }}</span>
                <h2>{{ $tr('Dibina untuk perniagaan sebenar.', 'Built for real businesses.') }}</h2>
            </div>
            <div class="lp-three">
                <div class="lp-card"><div class="lp-ico">🛍</div><h3>{{ $tr('Penjual dalam talian', 'Online sellers') }}</h3><p>{{ $tr('Jana visual produk, tulis deskripsi, jadual kempen marketplace dari satu tempat.', 'Generate product visuals, write descriptions, schedule marketplace campaigns from one place.') }}</p></div>
                <div class="lp-card"><div class="lp-ico">🏪</div><h3>{{ $tr('Kedai & perkhidmatan', 'Shops & services') }}</h3><p>{{ $tr('Kandungan media sosial setiap minggu dan balasan pantas kepada pertanyaan pelanggan.', 'Weekly social content and fast replies to customer enquiries.') }}</p></div>
                <div class="lp-card"><div class="lp-ico">📈</div><h3>{{ $tr('Pasukan pemasaran', 'Marketing teams') }}</h3><p>{{ $tr('Satu dashboard untuk imej, video, jadual siaran dan laporan penggunaan AI.', 'One dashboard for images, video, publishing schedule and AI usage reports.') }}</p></div>
            </div>
        </div>
    </section>

    {{-- 13. FAQ --}}
    <section class="lp-section lp-alt" id="soalan-faq">
        <div class="lp-wrap lp-faq-wrap">
            <div class="lp-center">
                <span class="lp-eyebrow">FAQ</span>
                <h2>{{ $tr('Soalan lazim.', 'Frequently asked.') }}</h2>
            </div>
            <div class="lp-faq">
                @php
                    $faq = [
                        [$tr('Adakah kredit AI berbeza daripada langganan?', 'Are AI credits separate from the subscription?'), $tr('Ya. Langganan membayar akses platform. Kredit token AI prabayar digunakan setiap kali AI dipanggil dan dimeter ikut penggunaan sebenar.', 'Yes. The subscription pays for platform access. Prepaid AI token credits are used each time AI is called and metered on actual usage.')],
                        [$tr('Berapa nilai satu kredit?', 'How much is one credit worth?'), $tr('1 kredit = RM0.01 (satu sen). Harga setiap permintaan dikira daripada kos penggunaan model — bukan angka tersembunyi.', '1 credit = RM0.01 (one sen). The price of each request is calculated from model usage cost — not hidden numbers.')],
                        [$tr('Bagaimana jika AI gagal menjawab?', 'What if an AI request fails?'), $tr('Kredit yang ditahan untuk permintaan itu dilepaskan semula jika panggilan gagal. Awak dibayar balik secara automatik.', 'Credits held for that request are released if the call fails. You are refunded automatically.')],
                        [$tr('Boleh AI siar ke media sosial tanpa saya?', 'Can AI publish to social media without me?'), $tr('Bergantung pada polisi akaun awak. Mod ketat menunggu kelulusan awak; mod automatik membenarkan AI siar dalam sempadan polisi. Henti kecemasan sentiasa tersedia.', 'It depends on your account policy. Strict mode waits for your approval; auto mode lets AI publish within your policy bounds. An emergency stop is always available.')],
                        [$tr('Adakah data saya selamat?', 'Is my data safe?'), $tr('Setiap akaun dipisahkan dari akaun lain, akses dikawal peranan, dan maklumat peribadi di-redaksi sebelum dihantar ke pembekal AI.', 'Each account is isolated from others, access is role-controlled, and personal data is redacted before reaching AI providers.')],
                        [$tr('Bahasa apa yang disokong?', 'Which languages are supported?'), $tr('Laman dan platform menyokong Bahasa Melayu dan English; model AI juga bekerja dalam pelbagai bahasa.', 'The site and platform support Bahasa Melayu and English; AI models also work in many languages.')],
                    ];
                @endphp
                @foreach ($faq as [$q, $a])
                    <details class="lp-qa">
                        <summary>{{ $q }}</summary>
                        <p>{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 14. FINAL CTA --}}
    <section class="lp-final">
        <div class="lp-wrap lp-center">
            <h2 class="lp-grad">{{ $tr('Mulakan perjalanan AI awak.', 'Start your AI journey.') }}</h2>
            <p class="lp-body lp-narrow">{{ $tr('Daftar hari ini dan gunakan platform AI lengkap untuk perniagaan awak.', 'Sign up today and use the complete AI platform for your business.') }}</p>
            <div class="lp-cta-row">
                <a class="lp-btn lp-btn-primary lp-btn-lg" href="/register">{{ $tr('Mula Percuma', 'Get Started Free') }}</a>
                <a class="lp-btn lp-btn-ghost lp-btn-lg" href="/login">{{ $tr('Log Masuk', 'Log in') }}</a>
            </div>
        </div>
    </section>
</main>

{{-- 15. FOOTER --}}
<footer class="lp-footer">
    <div class="lp-wrap lp-footer-grid">
        <div>
            <a class="lp-logo" href="{{ url('/') }}"><span class="lp-logo-mark" aria-hidden="true">B</span><span>AI&nbsp;Bijan</span></a>
            <p class="lp-foot-tag">{{ $tr('Platform pertumbuhan perniagaan AI.', 'Your AI Business Growth Platform.') }}</p>
        </div>
        <div>
            <h5>{{ $tr('Produk', 'Product') }}</h5>
            <a href="#workspace">{{ $tr('Ruang Kerja AI', 'AI Workspace') }}</a>
            <a href="#studio">{{ $tr('Studio Kreatif', 'Creative Studio') }}</a>
            <a href="#sosial">{{ $tr('Sosial AI', 'AI Social') }}</a>
            <a href="#ejen">{{ $tr('Ejen AI', 'AI Agents') }}</a>
        </div>
        <div>
            <h5>{{ $tr('Syarikat', 'Company') }}</h5>
            <a href="#harga">{{ $tr('Harga', 'Pricing') }}</a>
            <a href="#soalan-faq">FAQ</a>
            <a href="/login">{{ $tr('Log Masuk', 'Log in') }}</a>
            <a href="/register">{{ $tr('Daftar', 'Register') }}</a>
        </div>
        <div>
            <h5>{{ $tr('Perundangan', 'Legal') }}</h5>
            <a href="/privasi">{{ $tr('Privasi', 'Privacy') }}</a>
            <a href="/terma">{{ $tr('Terma', 'Terms') }}</a>
            <a href="mailto:{{ config('mail.from.address', 'hello@bijan.my') }}">{{ $tr('Hubungi', 'Contact') }}</a>
        </div>
    </div>
    <div class="lp-wrap lp-foot-bottom">
        <span>© {{ date('Y') }} AI Bijan. {{ $tr('Hak cipta terpelihara.', 'All rights reserved.') }}</span>
        <span class="lp-foot-lang"><a href="{{ request()->fullUrlWithQuery(['lang' => 'ms']) }}">Bahasa Melayu</a> · <a href="{{ request()->fullUrlWithQuery(['lang' => 'en']) }}">English</a></span>
    </div>
</footer>

<script>
(function () {
    var burger = document.querySelector('[data-burger]');
    var menu = document.getElementById('navMobile');
    if (burger && menu) {
        burger.addEventListener('click', function () {
            var open = burger.getAttribute('aria-expanded') === 'true';
            burger.setAttribute('aria-expanded', String(!open));
            menu.hidden = open;
        });
        menu.addEventListener('click', function (e) {
            if (e.target.tagName === 'A') { burger.setAttribute('aria-expanded', 'false'); menu.hidden = true; }
        });
    }

    // Navigasi berbayang selepas skrol sedikit.
    var nav = document.getElementById('nav');
    var onScroll = function () {
        if (!nav) return;
        nav.classList.toggle('scrolled', window.scrollY > 12);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Dedahkan animasi masuk hanya selepas JS aktif (tiada kandungan hilang tanpa JS).
    document.documentElement.classList.add('lp-js');
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
            });
        }, { rootMargin: '0px 0px -10% 0px' });
        document.querySelectorAll('.lp-section .lp-card, .lp-plan, .lp-pack, .lp-step, .lp-steps li, .lp-model').forEach(function (el) { io.observe(el); });
    } else {
        document.querySelectorAll('.lp-section .lp-card, .lp-plan, .lp-pack, .lp-model').forEach(function (el) { el.classList.add('in'); });
    }
})();
</script>
</body>
</html>
