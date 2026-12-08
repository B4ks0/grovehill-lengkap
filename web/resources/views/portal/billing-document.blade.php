<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $documentTitle }} - {{ $payment->backend_student_name ?? $student->name }}</title>
<style>
@page { size: A4 portrait; margin: 10mm 14mm; }
html,
body {
    scrollbar-width: none;
    -ms-overflow-style: none;
    overflow-x: hidden;
}
html::-webkit-scrollbar,
body::-webkit-scrollbar,
*::-webkit-scrollbar {
    display: none;
    width: 0;
    height: 0;
}
body {
    margin: 0;
    background: #ffffff;
    color: #0c0c0c;
    font-family: Helvetica, Arial, sans-serif;
    font-size: 9.5pt;
    line-height: 1.45;
}
.page {
    width: 100%;
    min-height: 257mm;
    position: relative;
}
.inv-header {
    width: 100%;
    margin-bottom: 6mm;
}
.inv-title {
    font-size: 24pt;
    font-weight: 900;
    color: #0c0c0c;
    letter-spacing: -1px;
    line-height: 1;
}
.inv-subtitle {
    font-size: 9pt;
    color: #94a3b8;
    margin-top: 1.5mm;
    letter-spacing: .3px;
}
.inv-logo {
    height: auto;
    max-height: 16mm;
    max-width: 40mm;
    object-fit: contain;
}
.header-left { width: 62%; vertical-align: top; }
.header-right { width: 38%; text-align: right; vertical-align: top; }
.inv-meta { margin-bottom: 5mm; }
.inv-meta-row { margin-bottom: 0.5mm; font-size: 9pt; }
.inv-meta-row .lbl {
    display: inline-block;
    width: 42mm;
    font-weight: 700;
}
.inv-meta-row .val { color: #374151; }
.mono { font-family: "Courier New", monospace; font-weight: 700; letter-spacing: .5px; }
.parties {
    width: 100%;
    margin-bottom: 5mm;
}
.party-cell {
    width: 50%;
    vertical-align: top;
    padding-right: 8mm;
}
.party-label {
    font-size: 8.5pt;
    font-weight: 700;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: .5px;
    margin-bottom: 2mm;
}
.party-name {
    font-size: 10.5pt;
    font-weight: 700;
    margin-bottom: 1mm;
}
.party-line {
    font-size: 9.5pt;
    color: #475569;
    line-height: 1.6;
}
.amount-hero {
    width: 100%;
    background: #f8fafc;
    margin-bottom: 5mm;
    border-collapse: collapse;
    table-layout: fixed;
}
.amount-hero td {
    padding: 3.5mm 5mm;
}
.amount-main {
    border-left: 4px solid #334155;
}
.ah-label {
    font-size: 9pt;
    color: #64748b;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
}
.ah-val {
    font-size: 17pt;
    font-weight: 900;
    color: #0c0c0c;
}
.ah-status {
    display: inline-block;
    font-size: 8.5pt;
    font-weight: 700;
    line-height: 1.2;
    white-space: nowrap;
    padding: 1.2mm 2.5mm;
    border: 1px solid transparent;
    border-radius: 3px;
}
.status-lunas { background: #f0f6f2; border-color: #d8e5de; color: #276146; }
.status-belum { background: #fee2e2; color: #991b1b; }
.status-sebagian { background: #fef3c7; color: #92400e; }
.inv-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 4mm;
    table-layout: fixed;
}
.inv-table th {
    border-bottom: 2px solid #0c0c0c;
    padding: 2mm 1.5mm;
    font-size: 8pt;
    font-weight: 700;
    text-align: left;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: .4px;
}
.inv-table th.right,
.inv-table td.right { text-align: right; }
.inv-table td {
    padding: 3mm 1.5mm;
    border-bottom: 1px solid #d1d5db;
    font-size: 8.8pt;
    vertical-align: top;
}
.item-name { font-weight: 700; }
.item-sub {
    font-size: 8.5pt;
    color: #64748b;
    margin-top: .5mm;
}
.totals-table {
    width: 70mm;
    margin-left: auto;
    margin-bottom: 5mm;
    border-collapse: collapse;
}
.totals-table td {
    border-bottom: 1px solid #d1d5db;
    padding: 1mm 0;
    font-size: 9pt;
}
.totals-table .t-label { color: #475569; }
.totals-table .t-val {
    text-align: right;
    font-weight: 700;
}
.totals-table .total td {
    border-bottom: 0;
    padding-top: 3mm;
    font-weight: 900;
    font-size: 11pt;
}
.payment-info {
    background: #f8fafc;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    padding: 3mm;
    margin-bottom: 5mm;
    font-size: 8.5pt;
}
.pi-title {
    font-weight: 700;
    font-size: 9.5pt;
    margin-bottom: 3mm;
    color: #334155;
}
.pi-table {
    width: 100%;
    border-collapse: collapse;
}
.pi-table td {
    width: 50%;
    padding: 1mm 2mm 1mm 0;
    vertical-align: top;
}
.pi-lbl {
    display: inline-block;
    color: #94a3b8;
    font-weight: 700;
    width: 24mm;
}
.pi-val { color: #1e293b; }
.receipt-proof {
    border: 1px solid #d1d5db;
    border-radius: 4px;
    padding: 4mm 5mm;
    margin-bottom: 8mm;
}
.receipt-proof img {
    display: block;
    max-width: 100%;
    max-height: 95mm;
    margin-top: 3mm;
    object-fit: contain;
}
.inv-notes {
    font-size: 8.5pt;
    color: #94a3b8;
    line-height: 1.6;
}
.inv-footer {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    border-top: 1px solid #d1d5db;
    padding-top: 4mm;
    font-size: 8pt;
    color: #94a3b8;
}
.brand {
    font-weight: 700;
    font-style: italic;
    font-size: 9pt;
    color: #475569;
}
.footer-id { float: right; }
</style>
</head>
<body>
@php
    $amount = (int) ($payment->jumlah ?? $invoice->amount);
    $paidAmount = (int) ($payment->jumlah_dibayar ?? $invoice->paid_amount);
    $balance = max(0, $amount - $paidAmount);
    $status = $payment->status ?? $invoice->status;
    $statusLabel = grovehill_invoice_status_label($status);
    $statusClass = match($status) {
        'lunas', 'paid' => 'status-lunas',
        'sebagian', 'partial' => 'status-sebagian',
        default => 'status-belum',
    };
    $isReceipt = $documentType === 'receipt';
    $invoiceDate = $payment->tanggal_bayar
        ? \Carbon\Carbon::parse($payment->tanggal_bayar)->translatedFormat('d F Y')
        : ($payment->bulan.' '.$payment->tahun);
    $paidDate = $payment->tanggal_bayar
        ? \Carbon\Carbon::parse($payment->tanggal_bayar)->translatedFormat('d F Y')
        : '-';
    $displayAmount = $isReceipt ? $paidAmount : $amount;
@endphp

<div class="page">
    <table class="inv-header">
        <tr>
            <td class="header-left">
                <div class="inv-title">{{ $isReceipt ? 'Bukti Pembayaran' : 'Invoice' }}</div>
                <div class="inv-subtitle">{{ $isReceipt ? 'Kwitansi Pembayaran' : 'Tagihan Pembayaran' }}</div>
            </td>
            <td class="header-right">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="Grovehill & Co" class="inv-logo">
                @endif
            </td>
        </tr>
    </table>

    <div class="inv-meta">
        <div class="inv-meta-row">
            <span class="lbl">{{ $isReceipt ? 'No. Bukti Pembayaran' : 'No. Invoice' }}</span>
            <span class="val mono">{{ $documentNumber }}</span>
        </div>
        @if ($isReceipt)
            <div class="inv-meta-row"><span class="lbl">No. Invoice</span><span class="val mono">{{ $invoice->invoice_number }}</span></div>
        @endif
        <div class="inv-meta-row"><span class="lbl">Tanggal</span><span class="val">{{ $invoiceDate }}</span></div>
        <div class="inv-meta-row"><span class="lbl">Periode</span><span class="val">{{ $invoice->package_label }} · {{ $invoice->package_period }}</span></div>
        <div class="inv-meta-row"><span class="lbl">ID Pembayaran</span><span class="val">Pembayaran #{{ $payment->id }}</span></div>
    </div>

    <table class="parties">
        <tr>
            <td class="party-cell">
                <div class="party-label">Dari</div>
                <div class="party-name">Grovehill &amp; Co</div>
                <div class="party-line">
                    English Course<br>
                    [Alamat disensor], [Kelurahan], Kec. [Kecamatan]<br>
                    Kota [Kota], Sulawesi Utara<br>
                    6280000000000<br>
                    info@example.com
                </div>
            </td>
            <td class="party-cell">
                <div class="party-label">Ditagihkan kepada</div>
                <div class="party-name">{{ $payment->backend_guardian_name ?: ($student->guardian_name ?? $payment->backend_student_name) }}</div>
                <div class="party-line">
                    a/n {{ $payment->backend_student_name ?? $student->name }}<br>
                    @if ($payment->backend_student_address){{ $payment->backend_student_address }}<br>@endif
                    @if ($payment->backend_student_phone){{ $payment->backend_student_phone }}@endif
                </div>
            </td>
        </tr>
    </table>

    @if ($isReceipt)
    <table class="amount-hero">
        <tr>
            <td class="amount-main" style="width:68%;">
                <div class="ah-label">Jumlah diterima</div>
                <div class="ah-val">{{ grovehill_money($displayAmount) }}</div>
            </td>
            <td style="width:32%;text-align:right;vertical-align:middle;">
                <span class="ah-status {{ $statusClass }}">{{ $statusLabel }}</span>
            </td>
        </tr>
    </table>
    @endif

    <table class="inv-table">
        <thead>
            <tr>
                <th>Deskripsi</th>
                <th class="right" style="width:16mm;">Jumlah</th>
                <th class="right" style="width:28mm;">Harga Satuan</th>
                <th class="right" style="width:28mm;">Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <div class="item-name">Biaya Les Bahasa Inggris · {{ $invoice->package_label }}</div>
                    <div class="item-sub">{{ $invoice->package_period }} - Siswa: {{ $payment->backend_student_name ?? $student->name }}</div>
                </td>
                <td class="right">1</td>
                <td class="right">{{ grovehill_money($amount) }}</td>
                <td class="right" style="font-weight:700;">{{ grovehill_money($amount) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td class="t-label">Subtotal</td>
            <td class="t-val">{{ grovehill_money($amount) }}</td>
        </tr>
        @if (!$isReceipt)
            {{-- Invoice: hanya tampil total tagihan --}}
            <tr class="total">
                <td>Jumlah Tagihan</td>
                <td class="t-val">{{ grovehill_money($amount) }}</td>
            </tr>
        @else
            {{-- Bukti Pembayaran: tampil detail lunas --}}
            <tr>
                <td class="t-label">Dibayar</td>
                <td class="t-val" style="color:#059669;">{{ grovehill_money($paidAmount) }}</td>
            </tr>
            @if ($balance > 0)
                <tr>
                    <td class="t-label">Sisa</td>
                    <td class="t-val" style="color:#dc2626;">{{ grovehill_money($balance) }}</td>
                </tr>
            @endif
            <tr class="total">
                <td>Total Diterima</td>
                <td class="t-val">{{ grovehill_money($paidAmount) }}</td>
            </tr>
        @endif
    </table>

    @if ($isReceipt)
        {{-- Detail pembayaran hanya di bukti pembayaran --}}
        <div class="payment-info">
            <div class="pi-title">Detail Pembayaran</div>
            <table class="pi-table">
                <tr>
                    <td><span class="pi-lbl">Tanggal Bayar</span><span class="pi-val">{{ $paidDate }}</span></td>
                    <td><span class="pi-lbl">Metode</span><span class="pi-val">{{ $payment->via ?: '-' }}</span></td>
                </tr>
                <tr>
                    <td><span class="pi-lbl">Dari</span><span class="pi-val">{{ $payment->bank_asal ?: '-' }}</span></td>
                    <td><span class="pi-lbl">Ke</span><span class="pi-val">{{ $payment->bank_tujuan ?: '-' }}</span></td>
                </tr>
                <tr>
                    <td><span class="pi-lbl">Pembayar</span><span class="pi-val">{{ $payment->nama_pembayar ?: '-' }}</span></td>
                    <td><span class="pi-lbl">Diterima</span><span class="pi-val" style="font-weight:700;color:#059669;">{{ grovehill_money($paidAmount) }}</span></td>
                </tr>
            </table>
            @if ($payment->catatan)
                <div style="margin-top:3mm;padding-top:2mm;border-top:1px solid #e2e8f0;font-size:8.5pt;color:#475569;">
                    <strong>Catatan:</strong> {{ $payment->catatan }}
                </div>
            @endif
        </div>
    @endif

    {{-- Bukti transfer screenshot dihapus dari bukti pembayaran PDF --}}

    <div class="inv-notes">
        Dokumen ini merupakan bukti tagihan/pembayaran resmi dari Grovehill &amp; Co.
        @if ($status === 'lunas') Pembayaran telah diterima dan tercatat dalam sistem Grovehill. @endif
    </div>

    <div class="inv-footer">
        <span class="brand">Grovehill &amp; Co</span>
        <span class="footer-id">{{ $invoice->package_label }} - ID #{{ $payment->id }}</span>
    </div>
</div>
</body>
</html>
