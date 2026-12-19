<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal Voucher - {{ $voucherNo }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: Arial, sans-serif; font-size: 14px; }
        .entries-table { width: 100%; border-collapse: collapse; }
        .entries-table th, .entries-table td { border: 1px solid #bbb; padding: 8px 12px; font-size: 13.5px; }
        .entries-table thead th { background: #eef1f5; }
        .entries-table tfoot td { font-weight: bold; border-top: 2px solid #000; }
        .amt { text-align: right; }
        .label { display: inline-block; min-width: 100px; color: #444; }
    </style>
</head>
<body>

<div class="container py-4" style="max-width: 900px;">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><strong>Journal Voucher</strong>
            <span class="text-muted" style="font-size:16px;">#{{ $voucherNo }}</span>
        </h4>
        <div>
            <a href="{{ route('admin.journal-vouchers.print', $voucherNo) }}" target="_blank"
               class="btn btn-dark btn-sm">🖨 Print</a>
            <a href="{{ route('admin.journal-vouchers.index') }}"
               class="btn btn-outline-secondary btn-sm">← Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">

            @php
                $debit  = $entries->firstWhere('dc', 'D');
                $credit = $entries->firstWhere('dc', 'C');
                $row    = $entries->first();
                $statusMap = [0 => ['Cancelled','danger'], 1 => ['Processing','warning'],
                              2 => ['Hold','secondary'], 3 => ['Completed','success']];
                [$stLabel, $stColor] = $statusMap[$row->status] ?? ['Unknown','secondary'];
            @endphp

            <div class="row mb-1">
                <div class="col-md-6"><span class="label">Voucher Date</span>: <strong>{{ \Carbon\Carbon::parse($row->date)->format('d/m/Y') }}</strong></div>
                <div class="col-md-6"><span class="label">Voucher No</span>: <strong>{{ $voucherNo }}</strong></div>
                <div class="col-md-6"><span class="label">Type</span>: <strong>{{ $row->journal_type ?? 'GENERAL' }}</strong></div>
                <div class="col-md-6"><span class="label">Status</span>: <span class="badge bg-{{ $stColor }}">{{ $stLabel }}</span></div>
                <div class="col-md-6"><span class="label">Mode</span>: <strong>JOURNAL</strong></div>
                <div class="col-md-6"><span class="label">Created By</span>: <strong>{{ $row->created_by ?? '—' }}</strong></div>
                <div class="col-md-6">
                    <span class="label">Client / Vendor</span>:
                    <strong>{{ $row->client?->name ?? $row->vendor?->name ?? '—' }}</strong>
                </div>
            </div>

            <table class="entries-table mt-3">
                <thead>
                    <tr>
                        <th style="width:40px;">SL</th>
                        <th>Particulars (Account Head)</th>
                        <th>Description</th>
                        <th style="width:120px;" class="amt">Debit</th>
                        <th style="width:120px;" class="amt">Credit</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($entries as $i => $e)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $e->chartOfAccount?->account_name ?? $e->account?->name ?? '—' }}</td>
                            <td>{{ $e->description ?? '' }}</td>
                            <td class="amt">{{ $e->dc === 'D' ? number_format($e->amount, 2) : '' }}</td>
                            <td class="amt">{{ $e->dc === 'C' ? number_format($e->amount, 2) : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-end">Total</td>
                        <td class="amt">{{ number_format($entries->where('dc', 'D')->sum('amount'), 2) }}</td>
                        <td class="amt">{{ number_format($entries->where('dc', 'C')->sum('amount'), 2) }}</td>
                    </tr>
                </tfoot>
            </table>

        </div>
    </div>
</div>
</body>
</html>