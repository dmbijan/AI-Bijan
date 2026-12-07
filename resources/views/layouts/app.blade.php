<!DOCTYPE html>
<html lang="ms" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Papan Pemuka') — AI Bijan</title>
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ @filemtime(public_path('assets/app.css')) }}">
</head>
<body>
<a class="skip-link" href="#main-content">Langkau ke kandungan utama</a>
<div class="app" data-sidebar="expanded">
    <div class="sidebar-scrim" hidden></div>

    <aside id="main-navigation" class="sidebar" aria-label="Navigasi utama">
        <div class="sidebar-head">
            <div class="brand-mark" aria-hidden="true">B</div>
            <span class="brand-text">AI Bijan</span>
        </div>

        <nav class="sidebar-nav" aria-label="Modul">
            <div class="nav-search">
                <label class="sr-only" for="moduleSearch">Cari modul</label>
                <input class="input" type="search" id="moduleSearch" placeholder="Cari modul…" autocomplete="off" aria-controls="moduleNavigation">
                <kbd aria-hidden="true">Ctrl K</kbd>
            </div>
            <div id="moduleNavigation">
            @php
                // T-254: fokus AI Bijan = jana + urus media sosial. Menu ERP
                // (CRM, B-POS, invois, dll.) disembunyikan daripada navigasi,
                // BUKAN dipadam — laluan /app/<modul> masih berfungsi.
                $groups = [
                    'Media Sosial' => [
                        ['Studio AI Bijan', '/app/studio', '✧'],
                        ['Content Studio', '/app/kandungan', '✎'],
                        ['Social Accounts', '/app/social', '⇢'],
                        ['AI Gateway', '/app/ai-gateway', '⚡'],
                        ['Organisasi & Akses', '/app/organisasi', '⚙'],
                    ],
                ];

                // T-254: senarai ini dikeluarkan daripada navigasi. Jangan padam —
                // perkhidmatan ERP masih dalam kod. Bersama senarai Studio sebenar
                // (aliran kerja utama, cerita, visual, audio, bantuan).
                $groupsErp = [
                    'Utama' => [
                        ['Papan Pemuka', '/app', '◈'],
                        ['Mula Berniaga', '/app/mula', '➜'],
                        ['Command Centre', '/app/command-centre', '◎'],
                        ['Peti Kelulusan', '/app/kelulusan', '✓'],
                        ['Pejabat Maya', '/app/pejabat', '◉'],
                    ],
                    'AI & Automasi' => [
                        ['Ejen AI', '/app/ai-agents', '◆'],
                        ['Team AI', '/app/team-ai', '◈'],
                        ['OpenBot & Chat', '/app/openbot', '✦'],
                        ['Boardroom', '/app/boardroom', '◈'],
                        ['Pembantu Peribadi', '/app/personal-ai', '◇'],
                        ['Automasi Aliran', '/app/flows', '⇄'],
                        ['Studio AI Bijan', '/app/studio', '✧'],
                        ['Ruang Kerja AI', '/app/ai', '✦'],
                        ['AI Gateway', '/app/ai-gateway', '⚡'],
                        ['Video Studio', '/app/video-studio', '▷'],
                    ],
                    'B-POS' => [
                        ['Semua B-POS', '/app/bpos', '▦'],
                        ['Kaunter B-POS', '/sso/bpos/keluar?next=/dashboard/transactions', '▤'],
                        ['Stok B-POS', '/sso/bpos/keluar?next=/dashboard/stock-mutations', '▥'],
                        ['Laporan B-POS', '/sso/bpos/keluar?next=/dashboard/reports/sales', '◔'],
                    ],
                    'Jualan & Pelanggan' => [
                        ['Prospek', '/app/prospects', '◎'],
                        ['CRM', '/app/crm', '◍'],
                        ['Invois', '/app/invoicing', '▦'],
                        ['Marketplace', '/app/marketplace', '▧'],
                        ['B-Booking', '/app/booking', '▣'],
                        ['Omnichannel', '/app/omnichannel', '◈'],
                        ['Helpdesk', '/app/helpdesk', '◔'],
                        ['Kesetiaan', '/app/loyalty', '★'],
                        ['Affiliate', '/app/affiliate', '◇'],
                        ['B-Link', '/app/link', '⚯'],
                    ],
                    'Jualan Lanjutan' => [
                        ['COD', '/app/cod', '₵'],
                        ['Pesanan', '/app/orders', '▤'],
                        ['Penjadualan', '/app/scheduling', '◷'],
                        ['Peringatan', '/app/reminders', '⏰'],
                        ['Sales Copilot', '/app/sales-copilot', '✦'],
                    ],
                    'Pemasaran' => [
                        ['Social Accounts', '/app/social', '⇢'],
                        ['Kempen', '/app/marketing', '◈'],
                        ['Content Studio', '/app/kandungan', '✎'],
                        ['Kempen Blast', '/app/blast', '⚡'],
                        ['B-Site', '/app/site', '▩'],
                    ],
                    'Operasi' => [
                        ['Inventori', '/app/inventory', '▤'],
                        ['COGS', '/app/cogs', '▥'],
                        ['Perkilangan', '/app/manufacturing', '⚙'],
                        ['Logistik', '/app/logistics', '▷'],
                        ['SCM', '/app/scm', '⛓'],
                        ['Aset', '/app/assets', '▣'],
                        ['Import Data', '/app/import', '⇪'],
                    ],
                    'Kewangan' => [
                        ['Kewangan', '/app/finance', '▦'],
                        ['Payroll', '/app/payroll', '▧'],
                    ],
                    'Orang & Projek' => [
                        ['HRMS', '/app/hrms', '◍'],
                        ['Projek', '/app/projects', '▦'],
                        ['Sign & Docs', '/app/sign-docs', '✎'],
                    ],
                    'Analitik' => [
                        ['Analitik', '/app/analytics', '◔'],
                        ['Brain Hub', '/app/brainhub', '◇'],
                        ['Industry Packs', '/app/industry', '▨'],
                    ],
                    'Tetapan' => [
                        ['Organisasi & Akses', '/app/organisasi', '⚙'],
                    ],
                ];
            @endphp

            @foreach ($groups as $groupTitle => $items)
                <div class="nav-group">
                    <div class="nav-group-title">{{ $groupTitle }}</div>
                    @foreach ($items as [$label, $href, $icon])
                        <a href="{{ $href }}"
                           class="nav-item" aria-label="{{ $label }}" title="{{ $label }}"
                           @if (request()->is(ltrim($href, '/')) || ($href !== '/app' && request()->is(ltrim($href, '/') . '/*'))) aria-current="page" @endif>
                            <span class="nav-icon" aria-hidden="true">{{ $icon }}</span>
                            <span class="nav-label">{{ $label }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
                {{-- Super Admin platform sahaja; dipaparkan oleh app.js selepas sesi dimuat --}}
                <div class="nav-group" id="navSuperAdmin" hidden>
                    <div class="nav-group-title">Super Admin</div>
                    <a href="/app/admin-pakej" class="nav-item" aria-label="Pakej &amp; Harga" title="Pakej &amp; Harga" @if (request()->is('app/admin-pakej')) aria-current="page" @endif>
                        <span class="nav-icon" aria-hidden="true">₪</span>
                        <span class="nav-label">Pakej &amp; Harga</span>
                    </a>
                </div>
            </div>
            <p class="nav-search-empty" id="moduleSearchEmpty" hidden>Tiada modul sepadan.</p>
        </nav>

        <div class="sidebar-foot">
            <button class="nav-item btn-ghost" aria-label="Log Keluar" title="Log Keluar" data-logout style="width:100%;border:0;background:transparent;cursor:pointer;">
                <span class="nav-icon" aria-hidden="true">⏻</span>
                <span class="nav-label sidebar-foot-text">Log Keluar</span>
            </button>
        </div>
    </aside>

    <div class="content">
        <header class="topbar">
            <button class="icon-btn" data-sidebar-toggle aria-label="Togol navigasi" aria-controls="main-navigation" aria-expanded="true">☰</button>
            <span class="topbar-title">@yield('title', 'Papan Pemuka')</span>
            <div class="workspace-identity" id="workspaceIdentity" hidden>
                <span class="workspace-avatar" id="workspaceAvatar" aria-hidden="true"></span>
                <span class="workspace-copy">
                    <strong id="workspaceName"></strong>
                    <small id="workspaceEmail"></small>
                </span>
            </div>
            <div id="tenantPicker" class="tenant-picker"></div>
            <button class="icon-btn" data-theme-toggle aria-label="Tukar tema">☀</button>
        </header>

        <main id="main-content" class="page" tabindex="-1">
            @yield('content')
        </main>
    </div>
</div>

<div class="toast-stack" role="status" aria-live="polite"></div>
<script src="{{ asset('assets/app.js') }}?v={{ @filemtime(public_path('assets/app.js')) }}"></script>
@stack('scripts')
</body>
</html>
