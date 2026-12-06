@extends('layouts.app')

@section('title', 'B-POS')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">B-POS</h1>
        <p class="page-desc">Kaunter, stok, pelanggan dan laporan B-POS — dibuka dari sini dengan satu klik, tanpa log masuk semula. B-POS kekal aplikasi sendiri.</p>
    </div>
    @if ($ssoReady)
        <a class="btn btn-sm btn-primary" href="{{ route('sso.bpos.keluar') }}">Buka Papan Pemuka B-POS</a>
    @endif
</div>

@if (session('ralat'))
    <div class="alert alert-danger mb-4" role="alert">{{ session('ralat') }}</div>
@endif

@unless ($ssoReady)
    <div class="alert alert-warning mb-4" role="alert">
        <strong>Belum disambungkan.</strong> Tetapkan <code>BPOS_URL</code> dan <code>BPOS_SSO_SECRET</code> dalam <code>.env</code> untuk buka B-POS terus dari sini. Pautan biasa di bawah masih boleh diklik.
    </div>
@endif

@foreach ($areas as $tajuk => $senarai)
    <h2 class="card-title mt-5 mb-3">{{ $tajuk }}</h2>
    <div class="grid grid-4 mb-4">
        @foreach ($senarai as [$label, $laluan])
            <a class="stat" style="text-decoration:none;color:inherit;display:flex;flex-direction:column;gap:6px;min-height:88px"
               href="{{ route('sso.bpos.keluar', ['next' => $laluan]) }}"
               data-path="{{ $laluan }}"
               @unless ($ssoReady) aria-describedby="sso-off" @endunless>
                <span class="stat-label">{{ $label }}</span>
                <span style="margin-top:auto;font-size:13px;color:var(--brand);font-weight:600">Buka di B-POS →</span>
            </a>
        @endforeach
    </div>
@endforeach

<p class="text-sm text-muted mt-4">
    B-POS ada di <a href="{{ $bposUrl ?: 'https://bpos.bijan.my' }}" rel="noopener">{{ $bposUrl ?: 'https://bpos.bijan.my' }}</a>.
    Data jualan, stok dan pelanggan B-POS kekal dalam B-POS; AI Bijan cuma membuka pintunya.
</p>
@endsection
