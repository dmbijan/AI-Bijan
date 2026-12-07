@php
    $t = $lang === 'en';
    $tr = fn (string $ms, string $en) => $t ? $en : $ms;
    $tajuk = $jenis === 'privasi'
        ? $tr('Dasar Privasi', 'Privacy Policy')
        : $tr('Terma Perkhidmatan', 'Terms of Service');
    $intro = $jenis === 'privasi'
        ? $tr('Dasar ini menerangkan data apa yang dikumpul oleh AI Bijan, mengapa, dan apa yang awak boleh buat dengannya.', 'This policy explains what data AI Bijan collects, why, and what you can do about it.')
        : $tr('Terma ini mengawal penggunaan platform AI Bijan. Dengan mendaftar, awak bersetuju dengan terma ini.', 'These terms govern use of the AI Bijan platform. By registering, you agree to them.');

    $privasi = [
        [
            $tr('Data yang kami simpan', 'Data we store'),
            $tr('Butiran akaun (nama, e-mel, nama syarikat), rekod penggunaan AI (model, bilangan token, kos kredit), kandungan yang awak muat naik atau jana melalui platform, dan rekod pembayaran yang diterima daripada penyedia gerbang bayaran.', 'Account details (name, email, company name), AI usage records (model, token count, credit cost), content you upload or generate through the platform, and payment records received from the payment gateway.'),
        ],
        [
            $tr('Data yang tidak kami simpan', 'Data we do not store'),
            $tr('Kata laluan dalam bentuk asal (hanya hash), nombor kad pembayaran (diproses oleh gerbang bayaran, bukan platform), dan mesej lengkap ke model AI selepas selesai pemprosesan, kecuali awak simpan sebagai sebahagian kandungan.', 'Passwords in plain form (hashes only), card numbers (processed by the payment gateway, not the platform), and full prompts to AI models after processing, unless you save them as part of your content.'),
        ],
        [
            $tr('Pembekal AI pihak ketiga', 'Third-party AI providers'),
            $tr('Permintaan AI dihantar ke pembekal model (contohnya OpenAI, Anthropic, Google, dan penyedia lain yang dikonfigurasikan untuk akaun awak). Sebelum dihantar, data peribadi seperti nombor telefon dan e-mel pelanggan di-redaksi. Permintaan itu tertakluk kepada dasar privasi pembekal berkenaan.', 'AI requests are sent to model providers (for example OpenAI, Anthropic, Google, and others configured for your account). Before sending, personal data such as customer phone numbers and emails is redacted. Those requests are subject to the relevant provider\'s privacy policy.'),
        ],
        [
            $tr('Pemisahan akaun', 'Account isolation'),
            $tr('Setiap syarikat ialah tenant berasingan. Data satu akaun tidak boleh dibaca oleh akaun lain melalui aplikasi, dan akses dalam akaun dikawal oleh peranan pengguna.', 'Each company is a separate tenant. One account\'s data cannot be read by another through the application, and access within an account is controlled by user role.'),
        ],
        [
            $tr('Tempoh simpanan', 'Retention'),
            $tr('Rekod penggunaan AI dan transaksi disimpan selagi akaun aktif untuk tujuan bil dan audit. Bila akaun ditutup, data dipadam atau diasingkan mengikut permintaan bertulis, kecuali rekod yang wajib disimpan oleh undang-undang.', 'AI usage and transaction records are kept while the account is active for billing and audit. When an account closes, data is deleted or quarantined on written request, except records required by law.'),
        ],
        [
            $tr('Hak awak', 'Your rights'),
            $tr('Awak boleh meminta salinan, pembetulan atau pemadaman data akaun dengan menghubungi kami. Permintaan pemadaman dibuat oleh pemilik akaun dan dilakukan selepas semakan identiti.', 'You may request a copy, correction or deletion of account data by contacting us. Deletion requests must come from the account owner and are carried out after identity verification.'),
        ],
        [
            $tr('Hubungi', 'Contact'),
            $tr('Untuk sebarang pertanyaan privasi: ', 'For any privacy question: ').config('mail.from.address', 'hello@bijan.my'),
        ],
    ];

    $terma = [
        [
            $tr('Akaun', 'Accounts'),
            $tr('Satu akaun mewakili satu syarikat. Awak bertanggungjawab menjaga kata laluan dan semua aktiviti di bawah akaun awak, termasuk tindakan pengguna yang awak jemput.', 'One account represents one company. You are responsible for keeping passwords safe and for all activity under your account, including actions by users you invite.'),
        ],
        [
            $tr('Langganan dan kredit AI', 'Subscription and AI credits'),
            $tr('Langganan membayar akses platform untuk tempoh yang dipilih. Kredit token AI ialah baki prabayar yang digunakan mengikut penggunaan sebenar; 1 kredit = RM0.01. Kredit yang tidak digunakan kekal dalam dompet akaun dan tidak luput selagi akaun aktif, melainkan dinyatakan sebaliknya semasa pembelian.', 'The subscription pays for platform access for the chosen period. AI token credits are a prepaid balance consumed by actual usage; 1 credit = RM0.01. Unused credits remain in the account wallet and do not expire while the account is active, unless stated otherwise at purchase.'),
        ],
        [
            $tr('Bayaran balik', 'Refunds'),
            $tr('Permintaan bayaran balik untuk langganan dibuat dalam tempoh 7 hari dari tarikh caj dan sebelum penggunaan melebihi separuh kuota bulanan. Kredit yang sudah digunakan tidak dikembalikan. Caj gerbang bayaran mungkin tidak boleh dikembalikan.', 'Subscription refund requests must be made within 7 days of the charge and before more than half the monthly quota is used. Credits already consumed are not refunded. Payment gateway fees may be non-refundable.'),
        ],
        [
            $tr('Penggunaan yang dibenarkan', 'Permitted use'),
            $tr('Awak tidak boleh menggunakan platform untuk kandungan menyalahi undang-undang Malaysia, menipu pelanggan, atau cuba mengakses data akaun lain. AI mesti digunakan dengan kelulusan manusia untuk tindakan yang menjejaskan pelanggan atau wang.', 'You may not use the platform for content that breaks Malaysian law, to deceive customers, or to attempt access to another account\'s data. AI must be used with human approval for actions that affect customers or money.'),
        ],
        [
            $tr('Kandungan awak', 'Your content'),
            $tr('Awak memiliki kandungan yang awak muat naik. Kandungan yang dijana AI boleh digunakan untuk perniagaan awak. Awak bertanggungjawab menyemak ketepatan kandungan AI sebelum ia diterbitkan.', 'You own the content you upload. AI-generated content may be used for your business. You are responsible for checking the accuracy of AI content before publishing it.'),
        ],
        [
            $tr('Ketersediaan', 'Availability'),
            $tr('Kami berusaha memastikan platform tersedia, tetapi tidak menjamin perkhidmatan tanpa gangguan. Penyenggaraan dirancang akan diumumkan apabila mungkin. Jika panggilan AI gagal, kredit yang ditahan dilepaskan semula.', 'We work to keep the platform available but do not guarantee uninterrupted service. Planned maintenance will be announced where possible. If an AI call fails, held credits are released.'),
        ],
        [
            $tr('Had liabiliti', 'Limitation of liability'),
            $tr('Platform disediakan "sebagaimana adanya". Kami tidak bertanggungjawab atas kerugian tidak langsung daripada penggunaan platform, setakat yang dibenarkan undang-undang.', 'The platform is provided "as is". We are not liable for indirect losses arising from use of the platform, to the extent permitted by law.'),
        ],
        [
            $tr('Perubahan terma', 'Changes to terms'),
            $tr('Terma boleh dikemas kini. Perubahan penting akan dimaklumkan melalui e-mel atau papan pemuka sekurang-kurangnya 14 hari sebelum berkuat kuasa.', 'These terms may be updated. Material changes will be announced by email or in the dashboard at least 14 days before taking effect.'),
        ],
    ];

    $bahagian = $jenis === 'privasi' ? $privasi : $terma;
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" class="landing">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tajuk }} — AI Bijan</title>
    <meta name="description" content="{{ $intro }}">
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="{{ url('/'.$jenis) }}">
    <meta name="theme-color" content="#0A0B17">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ @filemtime(public_path('assets/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/landing.css') }}?v={{ @filemtime(public_path('assets/landing.css')) }}">
</head>
<body class="lp">
<header class="lp-nav" id="nav">
    <a class="lp-logo" href="{{ url('/') }}" aria-label="AI Bijan">
        <span class="lp-logo-mark" aria-hidden="true">B</span>
        <span>AI&nbsp;Bijan</span>
    </a>
    <nav class="lp-links" aria-label="{{ $tr('Navigasi utama', 'Main navigation') }}">
        <a href="{{ url('/') }}#harga">{{ $tr('Harga', 'Pricing') }}</a>
        <a href="{{ url('/') }}#soalan-faq">FAQ</a>
        <a href="/login">{{ $tr('Log Masuk', 'Log in') }}</a>
    </nav>
    <a class="lp-btn lp-btn-primary lp-btn-sm" href="/register">{{ $tr('Mula Percuma', 'Get Started') }}</a>
</header>

<main>
    <section class="lp-section">
        <div class="lp-wrap lp-legal">
            <span class="lp-eyebrow">{{ $tr('Perundangan', 'Legal') }}</span>
            <h1>{{ $tajuk }}</h1>
            <p class="lp-body">{{ $intro }}</p>
            <p class="lp-legal-meta">{{ $tr('Dikemas kini', 'Last updated') }}: {{ $dikemaskini }}</p>
            @foreach ($bahagian as [$tajukBahagian, $isi])
                <h2 class="lp-legal-h">{{ $tajukBahagian }}</h2>
                <p>{{ $isi }}</p>
            @endforeach
            <p class="lp-legal-meta">
                {{ $tr('Lihat juga', 'See also') }}:
                <a href="{{ url('/privasi') }}">{{ $tr('Dasar Privasi', 'Privacy Policy') }}</a> ·
                <a href="{{ url('/terma') }}">{{ $tr('Terma Perkhidmatan', 'Terms of Service') }}</a> ·
                <a href="{{ url('/') }}">{{ $tr('Laman utama', 'Home') }}</a>
            </p>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <div class="lp-wrap lp-foot-bottom">
        <span>© {{ date('Y') }} AI Bijan. {{ $tr('Hak cipta terpelihara.', 'All rights reserved.') }}</span>
        <span class="lp-foot-lang"><a href="{{ url()->current() }}?lang=ms">Bahasa Melayu</a> · <a href="{{ url()->current() }}?lang=en">English</a></span>
    </div>
</footer>
</body>
</html>
