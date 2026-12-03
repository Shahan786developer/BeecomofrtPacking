<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt #{{ $receipt->voucher_no }} (52mm Thermal POS Roll) — {{ $company->name ?? 'Bee Comfort' }}</title>
    <style>
        /* 52mm Standard POS Thermal Receipt Roll */
        @page {
            size: 52mm auto;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            width: 52mm;
            max-width: 52mm;
            margin: 0 auto;
            padding: 2mm 1.5mm 4mm 1.5mm;
            background: #ffffff;
            color: #000000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5px;
            line-height: 1.25;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Screen display toolbar */
        .no-print-bar {
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            background: #0f172a;
            color: #ffffff;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            z-index: 9999;
            font-family: system-ui, sans-serif;
            font-size: 13px;
        }

        .bar-title {
            display: flex;
            flex-direction: column;
            line-height: 1.25;
        }

        .bar-sub {
            color: #94a3b8;
            font-size: 11px;
        }

        .bar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: auto;
            flex-wrap: wrap;
        }

        .btn-print {
            background: #10b981;
            color: #ffffff;
            font-weight: bold;
            padding: 9px 18px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 13px;
        }
        .btn-print:hover {
            background: #059669;
        }
        .btn-close {
            background: #334155;
            color: #ffffff;
            padding: 8px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
        }
        .btn-close:hover {
            background: #475569;
            color: #ffffff;
        }

        .save-banner {
            background: #dcfce7;
            border-bottom: 1px solid #86efac;
            color: #166534;
            padding: 8px 16px;
            font-family: system-ui, sans-serif;
            font-size: 12.5px;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
        }

        .screen-container {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: calc(100vh - 60px);
            padding: 20px 12px 48px;
        }

        /* The 52mm Slip Paper Sheet */
        .thermal-slip {
            width: 48mm;
            max-width: 48mm;
            background: #ffffff;
            padding: 1mm;
            box-sizing: border-box;
            border: 1px dashed #cbd5e1;
        }

        /* Full-screen, readable on-screen preview (printing stays 52mm) */
        @media screen {
            html,
            body {
                min-height: 100%;
            }
            body {
                width: 100%;
                max-width: none;
                padding: 0;
                background: #e2e8f0;
            }
            .thermal-slip {
                zoom: 2.5;
                border: 1px dashed #94a3b8;
                box-shadow: 0 18px 45px rgba(15, 23, 42, 0.2);
            }
        }
        @media screen and (max-width: 900px) {
            .thermal-slip { zoom: 2.1; }
        }
        @media screen and (max-width: 700px) {
            .thermal-slip { zoom: 1.85; }
        }
        @media screen and (max-width: 520px) {
            .thermal-slip { zoom: 1.6; }
        }
        @media screen and (max-width: 380px) {
            .thermal-slip { zoom: 1.45; }
        }
        @media screen and (max-width: 560px) {
            .no-print-bar { padding: 8px 10px; }
            .bar-title strong { font-size: 12px; }
            .bar-sub { display: none; }
            .btn-print { padding: 8px 12px; font-size: 12px; }
            .btn-close { padding: 7px 10px; font-size: 11px; }
        }

        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .text-start { text-align: left; }
        .fw-bold { font-weight: bold; }
        .fw-black { font-weight: 900; }
        .text-uppercase { text-transform: uppercase; }

        .line-solid {
            border: none;
            border-top: 1px solid #000000;
            margin: 3px 0;
        }

        .line-dashed {
            border: none;
            border-top: 1px dashed #000000;
            margin: 4px 0;
        }

        .title-cash-receipt {
            font-size: 11.5px;
            font-weight: 900;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1px 0;
        }

        .section-header {
            font-size: 10px;
            font-weight: 900;
            text-align: center;
            text-transform: uppercase;
            text-decoration: underline;
            margin-bottom: 2px;
        }

        .meta-row {
            font-size: 9.5px;
            font-weight: bold;
            line-height: 1.25;
            word-break: break-word;
        }

        .fin-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10.5px;
            font-weight: 900;
            padding: 1.5px 0;
        }

        .fin-val {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            font-weight: 900;
        }

        /* 5. Financial Cells & Table */
        .crv-fin-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0;
        }

        .crv-fin-table td {
            border: 1px solid #000000;
            padding: 3.5px 5px;
            font-size: 10px;
        }

        .crv-fin-lbl {
            font-weight: 900;
            text-align: left;
            width: 46%;
        }

        .crv-fin-val {
            font-family: 'Courier New', Courier, monospace;
            font-weight: 900;
            text-align: right;
            font-size: 10.5px;
            width: 54%;
        }

        .crv-row-balance td {
            border: 2px solid #000000 !important;
            background-color: #f1f5f9;
        }

        .crv-balance-lbl {
            font-size: 11.5px !important;
            font-weight: 900 !important;
            color: #000000;
        }

        .crv-balance-val {
            font-size: 13.5px !important;
            font-weight: 900 !important;
            color: #000000;
        }

        /* PRINT STYLING */
        @media print {
            html,
            body {
                width: 52mm !important;
                max-width: 52mm !important;
            }
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 1mm 1mm 2mm 1mm !important;
            }
            .no-print-bar,
            .save-banner {
                display: none !important;
            }
            .screen-container {
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                display: block !important;
            }
            .thermal-slip {
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 48mm !important;
                max-width: 48mm !important;
                box-shadow: none !important;
                zoom: 1 !important;
            }
        }
    </style>
</head>
<body>

    <!-- On-screen Toolbar (hidden when printing) -->
    <div class="no-print-bar">
        <div class="bar-title">
            <strong>Bee Comfort — 52mm Thermal Receipt</strong>
            <span class="bar-sub">Voucher #{{ $receipt->voucher_no }} • Rs. {{ number_format($receipt->amount, 2) }}</span>
        </div>
        <div class="bar-actions">
            <a href="{{ route('receipts.index') }}" class="btn-close">Close</a>
            <button type="button" onclick="toggleFullscreen()" class="btn-close" id="fullscreen-btn">Full Screen</button>
            <button type="button" onclick="window.print()" class="btn-print">Print 52mm Slip</button>
        </div>
    </div>

    @if(session('success'))
        <div class="save-banner" role="status" title="Click to dismiss" onclick="this.remove()">{{ session('success') }}</div>
    @endif

    @php
        $logoPath = null;
        if (!empty($company->logo) && file_exists(public_path($company->logo))) {
            $logoPath = asset($company->logo);
        } elseif (file_exists(public_path('uploads/logos/logo_1795192986.png'))) {
            $logoPath = asset('uploads/logos/logo_1795192986.png');
        }

        $balance = (float) $receipt->customer->balance_due;
        $received = (float) $receipt->amount;
        $previous = $balance + $received;
    @endphp

    <div class="screen-container">
        <div class="thermal-slip">

            <!-- 1. Header & Logo -->
            <div class="text-center" style="margin-bottom: 3px;">
                @if($logoPath)
                    <img src="{{ $logoPath }}" alt="Logo" style="max-width: 140px; max-height: 48px; object-fit: contain; display: block; margin: 0 auto 2px auto;">
                @else
                    <div style="font-size: 13px; font-weight: 900; letter-spacing: 0.5px;">{{ $company->name ?? 'BEE COMFORT' }}</div>
                @endif
            </div>

            <!-- Divider -->
            <hr class="line-solid">

            <!-- 2. CASH RECEIPT Title -->
            <div class="title-cash-receipt">CASH RECEIPT</div>

            <!-- Divider -->
            <hr class="line-solid">

            <!-- 3. Voucher & Date -->
            <div class="meta-row">Voucher No: {{ $receipt->voucher_no }}</div>
            <div class="meta-row">Date: {{ $receipt->payment_date->format('d-m-Y') }}</div>

            <!-- Divider -->
            <hr class="line-solid">

            <!-- 4. Customer Details -->
            <div class="section-header">CUSTOMER DETAILS</div>
            <div class="meta-row">Name: {{ strtoupper($receipt->customer->name) }}</div>
            @if($receipt->customer->phone)
                <div class="meta-row">Phone: {{ $receipt->customer->phone }}</div>
            @endif
            @if($receipt->customer->address || $receipt->customer->city)
                <div class="meta-row">Address: {{ strtoupper($receipt->customer->address ?: $receipt->customer->city) }}</div>
            @endif

            <!-- Divider -->
            <hr class="line-solid">

            <!-- 5. Financial Breakdown Table / Cells -->
            <table class="crv-fin-table">
                <tr>
                    <td class="crv-fin-lbl">PREVIOUS:</td>
                    <td class="crv-fin-val">{{ number_format($previous, 2) }}</td>
                </tr>
                <tr>
                    <td class="crv-fin-lbl">RECEIVED:</td>
                    <td class="crv-fin-val">{{ number_format($received, 2) }}</td>
                </tr>
                <tr class="crv-row-balance">
                    <td class="crv-fin-lbl crv-balance-lbl">BALANCE:</td>
                    <td class="crv-fin-val crv-balance-val">{{ number_format($balance, 2) }}</td>
                </tr>
            </table>

            <!-- Divider -->
            <hr class="line-solid">

            <!-- 6. Footer -->
            <div class="text-center fw-bold" style="font-size: 10px; margin-top: 2px;">THANK YOU</div>
            <div class="text-center" style="font-size: 8.5px; font-weight: 600;">Printed: {{ \Carbon\Carbon::now('Asia/Karachi')->format('d-m-Y H:i') }}</div>

            <hr class="line-dashed">

            <div class="text-center fw-bold" style="font-size: 9.5px;">Prepared By: {{ strtoupper($receipt->user->name ?? 'SUPER ADMIN') }}</div>

        </div>
    </div>

    <script>
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                var el = document.documentElement;
                var request = el.requestFullscreen || el.webkitRequestFullscreen || el.msRequestFullscreen;
                if (request) {
                    var result = request.call(el);
                    if (result && result.catch) {
                        result.catch(function () {});
                    }
                }
            } else {
                var exit = document.exitFullscreen || document.webkitExitFullscreen || document.msExitFullscreen;
                if (exit) {
                    var result = exit.call(document);
                    if (result && result.catch) {
                        result.catch(function () {});
                    }
                }
            }
        }

        document.addEventListener('fullscreenchange', function () {
            var btn = document.getElementById('fullscreen-btn');
            if (btn) {
                btn.textContent = document.fullscreenElement ? 'Exit Full Screen' : 'Full Screen';
            }
        });
    </script>
</body>
</html>
