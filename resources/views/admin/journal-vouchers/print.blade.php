<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal Voucher - {{ $voucherNo }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    @php
        // ── Amount to words fallback (SpellNumber package না থাকলে) ──
        if (!function_exists('amountToWords')) {
            function amountToWords($amount)
            {
                $ones = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten',
                         'Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
                $tens = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
                $three = function ($n) use ($ones, $tens) {
                    $p = []; $h = intdiv($n, 100); $r = $n % 100;
                    if ($h) $p[] = $ones[$h] . ' Hundred';
                    if ($r) $p[] = $r < 20 ? $ones[$r] : $tens[intdiv($r, 10)] . ($r % 10 ? ' ' . $ones[$r % 10] : '');
                    return implode(' ', $p);
                };
                $amount = (float) $amount;
                $taka  = (int) floor($amount);
                $paisa = (int) round(($amount - $taka) * 100);
                $n = $taka; $parts = [];
                if ($n >= 10000000) { $parts[] = $three(intdiv($n, 10000000)) . ' Crore'; $n %= 10000000; }
                if ($n >= 100000)   { $parts[] = $three(intdiv($n, 100000)) . ' Lakh';   $n %= 100000; }
                if ($n >= 1000)     { $parts[] = $three(intdiv($n, 1000)) . ' Thousand'; $n %= 1000; }
                if ($n > 0)         { $parts[] = $three($n); }
                $w = ($parts ? implode(' ', $parts) : 'Zero') . ' Taka Only';
                if ($paisa > 0) $w = str_replace(' Only', ' and ' . $three($paisa) . ' Paisa Only', $w);
                return $w;
            }
        }
        try {
            $inWords = \Rmunate\Utilities\SpellNumber::value($voucher->at_amount)->locale('en')->toLetters() . ' Only';
        } catch (\Throwable $e) {
            $inWords = amountToWords($voucher->at_amount);
        }
    @endphp
    <style>
        body { background: #fff; font-family: Arial, sans-serif; font-size: 14px; }
        .voucher-wrapper { max-width: 860px; margin: 30px auto; border: 1px solid #ccc; padding: 0; background: #fff; position: relative; }

        /* ── Header ── */
        .voucher-header { display: flex; justify-content: space-between; align-items: flex-start;
                          padding: 18px 24px 12px; border-bottom: 2px solid #000; }
        .company-logo-name { display: flex; align-items: center; gap: 12px; }
        .company-logo img { width: 70px; height: 70px; object-fit: contain; }
        .company-name h2 { font-size: 22px; font-weight: 900; margin: 0; line-height: 1.2; }
        .company-address { font-size: 12px; color: #333; margin-top: 4px; line-height: 1.5; }
        .voucher-title-block { text-align: right; min-width: 220px; }
        .voucher-title-block h4 { font-size: 18px; font-weight: bold; font-style: italic; margin: 0 0 4px; }
        .voucher-title-block .meta { font-size: 11px; color: #333; line-height: 1.7; }
        .office-copy { font-size: 15px; font-weight: bold; margin-top: 4px; }

        /* ── Body ── */
        .voucher-body { padding: 16px 24px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #aaa; }
        .info-cell { padding: 7px 12px; border-bottom: 1px solid #aaa; border-right: 1px solid #aaa; font-size: 13.5px; }
        .info-cell:nth-child(even) { border-right: none; }
        .info-cell .label { display: inline-block; min-width: 85px; color: #444; }
        .info-cell strong { font-weight: 700; }

        /* ── Entries Table ── */
        .entries-table { width: 100%; border-collapse: collapse; margin-top: -1px; }
        .entries-table th, .entries-table td { border: 1px solid #aaa; padding: 7px 12px; font-size: 13px; }
        .entries-table thead th { background: #f1f1f1; font-weight: 700; }
        .entries-table tfoot td { font-weight: 700; border-top: 2px solid #000; background: #fafafa; }
        .amt { text-align: right; }
        .acc-code { color: #777; font-size: 11px; }

        /* ── In Words / Signatures / Footer ── */
        /* ── Signatures: name above each line ── */
        .signatures { margin-top: 40px; }
        .sig-line { display: flex; justify-content: space-between; }
        .sig-item { text-align: center; flex: 1; padding: 0 6px; }
        .sig-item .sig-name {
            font-size: 11px;
            min-height: 16px;      /* keeps all lines at the same height when empty */
            color: #333;
            margin-bottom: 2px;
        }
        .sig-item .sig-title {
            border-top: 1px solid #888;  /* the signature line itself */
            padding-top: 4px;
            font-size: 12px;
        }

        /* ── Cancelled Stamp ── */
        .stamp-cancel { position: absolute; top: 45%; left: 50%; transform: translate(-50%, -50%) rotate(-18deg);
                        border: 4px solid #d00; color: #d00; font-size: 42px; font-weight: 900;
                        padding: 6px 28px; opacity: 0.35; letter-spacing: 6px; z-index: 5; }

        @media print {
            .print-btn { display: none; }
            body { background: #fff; }
            .voucher-wrapper { border: none; margin: 0; max-width: 100%; }
        }
    </style>
</head>
<body>

<div style="max-width:860px; margin:16px auto;">
    <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-sm print-btn mb-3">← Back</a>
    <button class="btn btn-secondary mb-3 print-btn" onclick="window.print()">🖨 Print</button>
</div>

<div class="voucher-wrapper">

    {{-- Cancelled stamp (status = 0 হলে) --}}
    @if ($voucher->status == 0)
        <div class="stamp-cancel">CANCELLED</div>
    @endif

    {{-- ══ HEADER ══ --}}
    <div class="voucher-header">
        <div class="company-logo-name">
            <div class="company-logo">
                <img src="{{ asset('images/logo.png') }}" alt="Logo" onerror="this.style.display='none'">
            </div>
            <div>
                <div class="company-name"><h2>M/S. AMIN ENTERPRISE</h2></div>
                <div class="company-address">
                    IMS Momtaz Tower (4th Floor), 1022, Strand Road, Chattogram.<br>
                    Mobile: 01713-603882<br>
                    Email: aminent.bd1@gmail.com
                </div>
            </div>
        </div>

        <div class="voucher-title-block">
            <h4>Journal Voucher</h4>
            <div class="meta">
                Print On : {{ now()->format('d-M-Y h:i:s A') }}<br>
                Printed By : {{ auth()->user()->name ?? 'Admin' }}<br>
                Entry On : {{ \Carbon\Carbon::parse($voucher->created_at)->format('d-M-Y h:i:s A') }}
            </div>
            <div class="office-copy">Office Copy</div>
        </div>
    </div>

    {{-- ══ BODY ══ --}}
    <div class="voucher-body">

        <div class="info-grid">
            {{-- Row 1 --}}
            <div class="info-cell">
                <span class="label">Voucher Date</span>:
                <strong>{{ \Carbon\Carbon::parse($voucher->date)->format('d/m/Y') }}</strong>
            </div>
            <div class="info-cell">
                <span class="label">Voucher No</span>:
                <strong>{{ $voucherNo }}</strong>
            </div>

            {{-- Row 2 --}}
            <div class="info-cell">
                <span class="label">Type</span>:
                <strong>{{ $voucher->journal_type ?? 'GENERAL' }}</strong>
            </div>
            <div class="info-cell">
                <span class="label">Mode</span>:
                <strong>JOURNAL</strong>
            </div>

            {{-- Row 3 --}}
            <div class="info-cell">
                <span class="label">Client / Vendor</span>:
                <strong>{{ $voucher->client?->name ?? $voucher->vendor?->name ?? '—' }}</strong>
            </div>
            <div class="info-cell">
                <span class="label">Amount</span>:
                <strong style="font-size:15px;">{{ number_format($entries->where('dc', 'D')->sum('amount'), 2) }}/-</strong>
            </div>

            {{-- Row 4: full width --}}
            <div class="info-cell" style="grid-column: 1 / -1; border-right: none;">
                <span class="label">Remarks</span>:
                {{ $voucher->description ?? '' }}
            </div>
        </div>{{-- /info-grid --}}

        {{-- ══ Double-Entry Table ══ --}}
        <table class="entries-table">
            <thead>
                <tr>
                    <th style="width:40px;">SL</th>
                    <th>Particulars (Account Head)</th>
                    <th>Description</th>
                    <th style="width:110px;" class="amt">Debit</th>
                    <th style="width:110px;" class="amt">Credit</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($entries as $i => $e)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            {{ $e->party_name ?? '—' }}
                            <span class="acc-code">#{{ $e->{$e->party_type . '_id'} ?? '' }}</span>
                        </td>
                        <td>{{ $e->description ?? '' }}</td>
                        <td class="amt">{{ $e->dc === 'D' ? number_format($e->amount, 2) : '' }}</td>
                        <td class="amt">{{ $e->dc === 'C' ? number_format($e->amount, 2) : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align:right;">Total</td>
                    <td class="amt">{{ number_format($entries->where('dc', 'D')->sum('amount'), 2) }}</td>
                    <td class="amt">{{ number_format($entries->where('dc', 'C')->sum('amount'), 2) }}</td>
                </tr>
            </tfoot>
        </table>

        {{-- In Words --}}
        <div class="in-words">
            In Words : {{ $inWords }}
        </div>

        {{-- Signatures: name sits directly above each line --}}
        <div class="signatures">
            <div class="sig-line">
                <div class="sig-item">
                    <div class="sig-name">&nbsp;</div>
                    <div class="sig-title">Received By</div>
                </div>
                <div class="sig-item">
                    <div class="sig-name">{{ $voucher->created_by ?? '' }}</div>
                    <div class="sig-title">Prepared By</div>
                </div>
                <div class="sig-item">
                    <div class="sig-name">{{ $voucher->created_by ?? '' }}</div>
                    <div class="sig-title">Checked By / Accountant</div>
                </div>
                <div class="sig-item">
                    <div class="sig-name">{{ $voucher->approved_by ?? '' }}</div>
                    <div class="sig-title">Dir. Approval/ Managing Director</div>
                </div>
                <div class="sig-item">
                    <div class="sig-name">&nbsp;</div>
                    <div class="sig-title">Chairman</div>
                </div>
            </div>
        </div>

    </div>{{-- /voucher-body --}}

    {{-- Footer --}}
    <div class="voucher-footer">
        Powered by- Amin Enterprise
    </div>

</div>{{-- /voucher-wrapper --}}

</body>
</html>