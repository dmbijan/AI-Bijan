<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>Invois {{ $invoice->invoice_number }}</title>
    <style>
        @page { size: A4; margin: 16mm 14mm 18mm 14mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #111; line-height: 1.35; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; }
        .kecil { font-size: 8.5pt; }
        .kecil-muted { font-size: 8.5pt; color: #555; }
        .syarikat { font-size: 13pt; font-weight: bold; }
        .tajuk { font-size: 15pt; font-weight: bold; letter-spacing: .5px; text-align: right; }
        .garis { border-bottom: 2px solid #1E3A5F; margin: 8px 0 12px; }
        .alamat { margin-top: 2px; }
        .blok { margin-bottom: 8px; }
        .label { color: #555; }
        table.items { margin-top: 4px; }
        table.items th { background: #1E3A5F; color: #fff; padding: 5px 6px; font-size: 8.5pt; text-align: left; }
        table.items td { padding: 4px 6px; border-bottom: 1px solid #ddd; }
        .r { text-align: right; }
        .c { text-align: center; }
        table.jumlah { width: 55%; margin-left: 45%; margin-top: 8px; }
        table.jumlah td { padding: 2px 6px; }
        table.jumlah td.label { text-align: right; }
        table.jumlah td.nilai { text-align: right; white-space: nowrap; }
        table.jumlah tr.grand td { font-weight: bold; border-top: 2px solid #1E3A5F; font-size: 10.5pt; }
        table.jumlah tr.paid td { color: #166534; }
        table.jumlah tr.out td { font-weight: bold; color: #991B1B; }
        .nota { margin-top: 14px; font-size: 8.5pt; }
        .nota h4 { margin: 0 0 3px; font-size: 9pt; }
        .kaki { margin-top: 22px; border-top: 1px solid #ccc; padding-top: 6px; font-size: 7.5pt; color: #777; text-align: center; }
    </style>
</head>
<body>
@php
    $simbol = ($invoice->currency ?? 'MYR') === 'MYR' ? 'RM' : ($invoice->currency ?? 'MYR');
    $wang = fn ($v) => $simbol.' '.number_format((float) ($v ?? 0), 2, '.', ',');
    $tarikh = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';
    $namaSyarikat = $company['company.legal_name'] ?? ($tenant?->name ?? '');
@endphp

<table>
    <tr>
        <td style="width: 62%;">
            <div class="syarikat">{{ $namaSyarikat }}</div>
            @if (! empty($company['company.address']))
                <div class="kecil alamat">{!! nl2br(e($company['company.address'])) !!}</div>
            @endif
            @if (! empty($company['company.phone']))
                <div class="kecil">Tel: {{ $company['company.phone'] }}</div>
            @endif
            @if (! empty($company['company.email']))
                <div class="kecil">E-mel: {{ $company['company.email'] }}</div>
            @endif
            @if (! empty($company['company.reg_no']))
                <div class="kecil">No. Pendaftaran: {{ $company['company.reg_no'] }}</div>
            @endif
            @if (! empty($company['company.sst_no']))
                <div class="kecil">No. SST: {{ $company['company.sst_no'] }}</div>
            @endif
            @if (! empty($company['company.tin']))
                <div class="kecil">No. TIN: {{ $company['company.tin'] }}</div>
            @endif
        </td>
        <td style="width: 38%;">
            <div class="tajuk">INVOIS</div>
            <div class="kecil r"><span class="label">No.: </span>{{ $invoice->invoice_number }}</div>
            <div class="kecil r"><span class="label">Tarikh: </span>{{ $tarikh($invoice->issue_date) }}</div>
            <div class="kecil r"><span class="label">Matang: </span>{{ $tarikh($invoice->due_date) }}</div>
            <div class="kecil r"><span class="label">Status: </span>{{ ucfirst($invoice->status ?? '—') }}</div>
        </td>
    </tr>
</table>

<div class="garis"></div>

<table>
    <tr>
        <td style="width: 55%;">
            <div class="label kecil">Kepada</div>
            <div><strong>{{ $invoice->customer_name ?: '—' }}</strong></div>
            @if ($invoice->billing_address)
                <div class="kecil">{!! nl2br(e($invoice->billing_address)) !!}</div>
            @endif
            @if ($invoice->customer_email)
                <div class="kecil">{{ $invoice->customer_email }}</div>
            @endif
            @if ($invoice->customer_tax_id)
                <div class="kecil">No. Cukai: {{ $invoice->customer_tax_id }}</div>
            @endif
        </td>
        <td style="width: 45%;">
            <table class="jumlah" style="width: 100%; margin-left: 0;">
                <tr>
                    <td class="label kecil">Mata Wang</td>
                    <td class="nilai kecil">{{ $invoice->currency ?? 'MYR' }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<table class="items">
    <thead>
        <tr>
            <th style="width: 40%;">Keterangan</th>
            <th class="r" style="width: 9%;">Kuantiti</th>
            <th class="r" style="width: 13%;">Harga Seunit</th>
            <th class="r" style="width: 11%;">Diskaun</th>
            <th class="r" style="width: 12%;">Cukai</th>
            <th class="r" style="width: 15%;">Jumlah</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($invoice->items as $item)
            <tr>
                <td>
                    {{ $item->product_name ?: ($item->description ?: 'Item') }}
                    @if ($item->product_sku)
                        <div class="kecil-muted">{{ $item->product_sku }}</div>
                    @endif
                    @if ($item->description && $item->description !== $item->product_name)
                        <div class="kecil-muted">{{ $item->description }}</div>
                    @endif
                </td>
                <td class="r">{{ rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.') }}</td>
                <td class="r">{{ $wang($item->unit_price) }}</td>
                <td class="r">{{ $wang($item->discount_amount) }}</td>
                <td class="r">{{ $wang($item->tax_amount) }}</td>
                <td class="r">{{ $wang($item->line_total) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="c kecil-muted" style="padding: 12px 6px;">Tiada item dalam invois ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<table class="jumlah">
    <tr>
        <td class="label">Subjumlah</td>
        <td class="nilai">{{ $wang($invoice->subtotal) }}</td>
    </tr>
    @if ((float) $invoice->discount_total > 0)
        <tr>
            <td class="label">Diskaun</td>
            <td class="nilai">-{{ $wang($invoice->discount_total) }}</td>
        </tr>
    @endif
    <tr>
        <td class="label">Cukai</td>
        <td class="nilai">{{ $wang($invoice->tax_total) }}</td>
    </tr>
    @if ((float) $invoice->shipping_total > 0)
        <tr>
            <td class="label">Penghantaran</td>
            <td class="nilai">{{ $wang($invoice->shipping_total) }}</td>
        </tr>
    @endif
    <tr class="grand">
        <td class="label">Jumlah Besar</td>
        <td class="nilai">{{ $wang($invoice->grand_total) }}</td>
    </tr>
    <tr class="paid">
        <td class="label">Telah Dibayar</td>
        <td class="nilai">{{ $wang($invoice->amount_paid) }}</td>
    </tr>
    <tr class="out">
        <td class="label">Baki</td>
        <td class="nilai">{{ $wang($invoice->amount_outstanding) }}</td>
    </tr>
</table>

@if ($invoice->notes)
    <div class="nota">
        <h4>Nota</h4>
        <div>{!! nl2br(e($invoice->notes)) !!}</div>
    </div>
@endif

@if ($invoice->terms_conditions)
    <div class="nota">
        <h4>Terma &amp; Syarat</h4>
        <div>{!! nl2br(e($invoice->terms_conditions)) !!}</div>
    </div>
@endif

<div class="kaki">
    Invois ini dijana oleh {{ config('app.name', 'AI Bijan') }} — {{ $invoice->invoice_number }}
</div>
</body>
</html>
