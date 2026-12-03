<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cash Receipt Vouchers — {{ $company->name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 10mm 12mm 10mm;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            font-size: 12px;
            line-height: 1.35;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .screen-toolbar {
            position: sticky;
            top: 0;
            z-index: 99;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 20px;
            background: #0f172a;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
        }

        .screen-toolbar .title {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }

        .toolbar-actions {
            display: flex;
            gap: 8px;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 16px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-print { background: #2563eb; color: #ffffff; }
        .btn-print:hover { background: #1d4ed8; }
        .btn-close { background: #334155; color: #f1f5f9; }
        .btn-close:hover { background: #475569; }

        .sheet {
            width: 190mm;
            margin: 18px auto;
            background: #ffffff;
            padding: 12mm 10mm;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.12);
        }

        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding-bottom: 10px;
            border-bottom: 2px solid #0f172a;
        }

        .company-name {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.3px;
        }

        .company-meta {
            margin-top: 2px;
            font-size: 10.5px;
            color: #475569;
        }

        .doc-title {
            text-align: right;
        }

        .doc-title h1 {
            font-size: 16px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #1e3a8a;
        }

        .doc-title .period {
            margin-top: 3px;
            font-size: 10.5px;
            color: #475569;
        }

        .summary-strip {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin: 12px 0 10px;
            padding: 8px 12px;
            background: #eef2ff;
            border: 1px solid #c7d2fe;
            border-radius: 6px;
            font-size: 11px;
            color: #1e3a8a;
            font-weight: 600;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
        }

        thead th {
            background: #e2e8f0;
            color: #0f172a;
            text-align: left;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 7px 6px;
            border: 1px solid #cbd5e1;
            white-space: nowrap;
        }

        tbody td {
            padding: 6px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }

        tbody tr:nth-child(even) td {
            background: #f8fafc;
        }

        .num {
            text-align: right;
            font-family: 'Consolas', 'Courier New', monospace;
            white-space: nowrap;
        }

        .amount {
            font-weight: 700;
            color: #047857;
        }

        .muted {
            color: #64748b;
        }

        tfoot td {
            padding: 9px 6px;
            border: 1px solid #94a3b8;
            background: #eef2ff;
            font-weight: 800;
            font-size: 12px;
            color: #1e3a8a;
        }

        tfoot .amount {
            font-size: 13px;
            color: #047857;
        }

        .footer-note {
            margin-top: 10px;
            display: flex;
            justify-content: space-between;
            font-size: 9.5px;
            color: #64748b;
        }

        @media print {
            body { background: #ffffff; }
            .screen-toolbar { display: none !important; }
            .sheet {
                width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="screen-toolbar">
        <div class="title">CRV Table — {{ $company->name }}</div>
        <div class="toolbar-actions">
            <button type="button" class="btn-action btn-print" onclick="window.print()">🖨 Print</button>
            <button type="button" class="btn-action btn-close" onclick="window.close()">✕ Close</button>
        </div>
    </div>

    <div class="sheet">
        <div class="doc-header">
            <div>
                <div class="company-name">{{ $company->name }}</div>
                <div class="company-meta">{{ $company->tagline }}</div>
                <div class="company-meta">{{ $company->address }}</div>
                @if($company->phone)
                    <div class="company-meta">Phone: {{ $company->phone }}</div>
                @endif
            </div>
            <div class="doc-title">
                <h1>Cash Receipt Vouchers (CRV)</h1>
                <div class="period">
                    @if($fromDate || $toDate)
                        Period: {{ $fromDate ?: 'Start' }} &nbsp;to&nbsp; {{ $toDate ?: 'Now' }}
                    @else
                        Period: All History
                    @endif
                </div>
                <div class="period">Printed: {{ now()->format('d M Y, h:i A') }}</div>
            </div>
        </div>

        <div class="summary-strip">
            <span>Vouchers: {{ $receipts->count() }}</span>
            <span>Total Received: Rs. {{ number_format($totalCollected, 2) }}</span>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 13%;">Voucher No</th>
                    <th style="width: 13%;">Received By</th>
                    <th style="width: 21%;">Customer &amp; Owner</th>
                    <th style="width: 11%;">Date</th>
                    <th style="width: 10%;">Method</th>
                    <th style="width: 12%; text-align: right;">Amount</th>
                    <th style="width: 20%;">Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($receipts as $r)
                    <tr>
                        <td style="font-weight: 700; font-family: Consolas, monospace;">{{ $r->voucher_no }}</td>
                        <td>{{ $r->user?->name ?? '—' }}</td>
                        <td>
                            <strong>{{ $r->customer?->name ?? '—' }}</strong>
                            @if($r->customer?->owner_name)
                                <div class="muted">Owner: {{ $r->customer->owner_name }}</div>
                            @endif
                        </td>
                        <td>{{ $r->payment_date?->format('d M Y') }}</td>
                        <td style="text-transform: uppercase;">{{ str_replace('_', ' ', $r->payment_method) }}</td>
                        <td class="num amount">Rs. {{ number_format($r->amount, 2) }}</td>
                        <td class="muted">{{ $r->notes ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 24px; color: #64748b;">
                            No cash receipt vouchers match the selected filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" style="text-align: right;">TOTAL ({{ $receipts->count() }} {{ \Illuminate\Support\Str::plural('voucher', $receipts->count()) }})</td>
                    <td class="num amount">Rs. {{ number_format($totalCollected, 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-note">
            <span>{{ $company->name }} — Cash Receipt Voucher Register</span>
            <span>This is a computer-generated report.</span>
        </div>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 250);
        });
    </script>
</body>
</html>
