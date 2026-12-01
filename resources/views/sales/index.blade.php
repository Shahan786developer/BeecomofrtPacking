@extends('layouts.app')

@section('title', 'Sales Invoices')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Sales Invoices</li>
@endsection

@section('content')
<div class="d-flex flex-column gap-3">

    <!-- PAGE TITLE -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <h1 class="h4 fw-bold text-dark mb-0">Sales Invoices</h1>
            <p class="text-secondary small mb-0">Manage customer billing records, separate China and Bee Comfort bills, and print A4 invoices.</p>
        </div>
        @if(Auth::user()->hasPermission('sales', 'create'))
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('sales.create', ['bill_type' => 'bee_comfort']) }}" class="btn btn-primary fw-bold shadow-sm">
                <i class="bi bi-cart-plus me-1"></i> + New Bee Comfort Bill
            </a>
            <a href="{{ route('sales.create', ['bill_type' => 'china']) }}" class="btn btn-danger fw-bold shadow-sm">
                <i class="bi bi-box-seam me-1"></i> + New China Bill
            </a>
        </div>
        @endif
    </div>

    <!-- TABS: BEE COMFORT BILLS VS CHINA BILLS -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-3 d-flex flex-column gap-3">
            <div class="row g-2 align-items-center">
                <!-- Search Functionality & Date Filters -->
                <div class="col-12 col-xl-10">
                    <form method="GET" action="{{ route('sales.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                        @if(request('bill_type'))
                            <input type="hidden" name="bill_type" value="{{ request('bill_type') }}">
                        @endif
                        <div class="input-group" style="min-width: 220px; flex: 1 1 220px;">
                            <span class="input-group-text bg-light text-secondary border-end-0">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" name="search" value="{{ request('search') }}" 
                                placeholder="Search by invoice #, customer, owner, or phone..." 
                                class="form-control border-start-0 ps-0" autocomplete="off">
                        </div>

                        <!-- Customer Filter -->
                        <div style="min-width: 190px; max-width: 230px;">
                            <select name="customer_id" class="form-select form-select-sm searchable-select" placeholder="All Customers...">
                                <option value="">All Customers...</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>
                                        {{ $c->search_dropdown_label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Date range filters -->
                        <div class="input-group" style="width: auto;">
                            <span class="input-group-text bg-light text-secondary small py-1 px-2 border-end-0">From</span>
                            <input type="date" name="start_date" class="form-control form-control-sm border-start-0" 
                                   value="{{ $fromDate ?? '' }}" style="max-width: 140px;">
                        </div>

                        <div class="input-group" style="width: auto;">
                            <span class="input-group-text bg-light text-secondary small py-1 px-2 border-end-0">To</span>
                            <input type="date" name="end_date" class="form-control form-control-sm border-start-0" 
                                   value="{{ $toDate ?? '' }}" style="max-width: 140px;">
                        </div>

                        @if(Auth::user()->isSuperAdmin())
                        <select name="user_id" class="form-select form-select-sm" style="min-width: 130px; max-width: 160px;" onchange="this.form.submit()">
                            <option value="">All Users...</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                                    {{ $u->name }}
                                </option>
                            @endforeach
                        </select>
                        @endif

                        <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                            <i class="bi bi-funnel me-1"></i> Filter
                        </button>

                        <!-- Quick date presets -->
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('sales.index', array_merge(request()->except('start_date', 'end_date', 'from_date', 'to_date', 'all_dates', 'page'), [])) }}" 
                               class="btn {{ (!request()->filled('start_date') && !request()->filled('end_date') && !request('all_dates')) ? 'btn-primary' : 'btn-outline-secondary' }}" 
                               title="Current Month">
                                This Month
                            </a>
                            <a href="{{ route('sales.index', array_merge(request()->except('start_date', 'end_date', 'from_date', 'to_date', 'page'), ['all_dates' => 1])) }}" 
                               class="btn {{ request('all_dates') ? 'btn-dark' : 'btn-outline-secondary' }}" 
                               title="Show all records without date filter">
                                All Dates
                            </a>
                        </div>

                        @if(request()->anyFilled(['search', 'customer_id', 'user_id', 'start_date', 'end_date']) || request('all_dates'))
                            <a href="{{ route('sales.index', request('bill_type') ? ['bill_type' => request('bill_type')] : []) }}" class="btn btn-sm btn-outline-secondary" title="Clear Filters">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </form>
                </div>

                <!-- Bill Returns Link -->
                <div class="col-12 col-xl-2 d-flex justify-content-xl-end">
                    <a href="{{ route('returns.index') }}" class="btn btn-outline-warning btn-sm fw-bold w-100">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Returns List
                    </a>
                </div>
            </div>

            <!-- TABS NAVIGATION -->
            <ul class="nav nav-pills gap-2 pt-2 border-top">
                <li class="nav-item">
                    <a href="{{ route('sales.index', array_merge(request()->except('bill_type', 'page'), ['bill_type' => 'bee_comfort'])) }}" 
                       class="nav-link py-2 px-3 fw-bold {{ (!request('bill_type') || request('bill_type') === 'bee_comfort') ? 'active bg-primary' : 'bg-light text-dark' }}">
                        <i class="bi bi-shield-check me-1"></i> Bee Comfort Bills
                        <span class="badge bg-white text-primary ms-1">{{ $beeComfortCount ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('sales.index', array_merge(request()->except('page'), ['bill_type' => 'china'])) }}" 
                       class="nav-link py-2 px-3 fw-bold {{ request('bill_type') === 'china' ? 'active bg-danger text-white' : 'bg-light text-dark' }}">
                        <i class="bi bi-box-seam me-1"></i> China Bills
                        <span class="badge {{ request('bill_type') === 'china' ? 'bg-white text-danger' : 'bg-danger text-white' }} ms-1">{{ $chinaCount ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('sales.index', array_merge(request()->except('page'), ['bill_type' => 'all'])) }}" 
                       class="nav-link py-2 px-3 fw-bold {{ request('bill_type') === 'all' ? 'active bg-dark text-white' : 'bg-light text-secondary' }}">
                        <i class="bi bi-collection me-1"></i> All Bills
                        <span class="badge bg-secondary text-white ms-1">{{ $allCount ?? 0 }}</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- LIST TABLE -->
    <div id="table-container">
        <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3 py-3 text-secondary text-uppercase fs-7">Invoice No</th>
                        <th class="py-3 text-secondary text-uppercase fs-7">Customer &amp; Owner</th>
                        <th class="py-3 text-secondary text-uppercase fs-7">Date</th>
                        <th class="py-3 text-center text-secondary text-uppercase fs-7">Items Sold</th>
                        <th class="py-3 text-end text-secondary text-uppercase fs-7">Total Amount</th>
                        <th class="pe-3 py-3 text-end text-secondary text-uppercase fs-7">Actions</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    @forelse($sales as $sale)
                    <tr>
                        <!-- Invoice Number & Bill Type Badge -->
                        <td class="ps-3 py-3">
                            <div class="d-flex align-items-center gap-2">
                                <a href="{{ route('sales.show', $sale) }}" class="fw-bold text-primary text-decoration-none font-monospace fs-6">
                                    {{ $sale->invoice_no }}
                                </a>
                                @if($sale->bill_type === 'china')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle py-0.5 px-1.5" style="font-size: 0.7rem;">China</span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-0.5 px-1.5" style="font-size: 0.7rem;">Bee Comfort</span>
                                @endif
                            </div>
                            @if(Auth::user()->isSuperAdmin() && $sale->user)
                                <span class="badge bg-light text-secondary border font-monospace mt-1 d-block text-truncate" style="max-width: 120px;" title="Created by {{ $sale->user->name }}">
                                    <i class="bi bi-person me-1"></i>{{ $sale->user->name }}
                                </span>
                            @endif
                        </td>

                        <!-- Customer Details -->
                        <td class="py-3">
                            <a href="{{ route('customers.ledger', $sale->customer_id) }}" class="fw-bold text-dark text-decoration-none d-block hover-primary" title="View Customer Ledger">
                                {{ $sale->customer->name }} <i class="bi bi-journal-text text-primary small ms-1"></i>
                            </a>
                            <div class="small text-secondary">
                                @if($sale->customer->owner_name)
                                    <span>Owner: <strong class="text-dark">{{ $sale->customer->owner_name }}</strong></span>
                                @endif
                                @if($sale->customer->phone)
                                    <span class="ms-1 font-monospace"><i class="bi bi-telephone me-0.5"></i>{{ $sale->customer->phone }}</span>
                                @endif
                            </div>
                        </td>

                        <!-- Date -->
                        <td class="py-3 text-secondary small font-monospace">
                            {{ $sale->invoice_date->format('d M Y') }}
                        </td>

                        <!-- Items Sold Count -->
                        <td class="py-3 text-center">
                            <span class="badge bg-light text-dark border px-2.5 py-1">
                                {{ $sale->details->count() }} item(s) ({{ $sale->details->sum('quantity') }} pcs)
                            </span>
                        </td>

                        <!-- Grand Total -->
                        <td class="py-3 text-end">
                            <span class="fw-black text-dark font-monospace fs-6">
                                Rs. {{ number_format($sale->total_amount, 2) }}
                            </span>
                        </td>

                        <!-- Action Buttons (Print, View, Edit, Return) -->
                        <td class="pe-3 py-3 text-end">
                            <div class="d-inline-flex gap-1">
                                @if(Auth::user()->hasPermission('sales', 'print'))
                                <a href="{{ $sale->whatsapp_share_url }}" target="_blank"
                                   class="btn btn-sm btn-success text-white fw-bold d-inline-flex align-items-center gap-1 shadow-sm sale-pdf-share-btn"
                                   data-sale-id="{{ $sale->id }}"
                                   data-print-url="{{ route('sales.print', $sale) }}"
                                   title="Download Invoice PDF and share on WhatsApp">
                                    <i class="bi bi-whatsapp"></i>
                                    <span>PDF</span>
                                </a>
                                <a href="{{ route('sales.print', $sale) }}" target="_blank" class="btn btn-sm btn-outline-dark fw-bold" title="Print Standard A4 Invoice">
                                    <i class="bi bi-printer me-1"></i> Print
                                </a>
                                @endif
                                <a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-info" title="View Invoice">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if(Auth::user()->hasPermission('sales', 'update'))
                                <a href="{{ route('sales.edit', $sale) }}" class="btn btn-sm btn-outline-primary" title="Edit Invoice">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                @endif
                                @if(Auth::user()->hasPermission('returns', 'create'))
                                <a href="{{ route('returns.create', ['sale_id' => $sale->id, 'return_type' => $sale->bill_type ?? 'bee_comfort']) }}" class="btn btn-sm btn-outline-warning" title="Process Return">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-secondary">
                            <i class="bi bi-receipt display-6 d-block mb-2 text-secondary"></i>
                            <h6 class="fw-bold text-dark">No {{ request('bill_type') === 'china' ? 'China' : 'Bee Comfort' }} bills recorded yet.</h6>
                            <p class="small text-secondary mb-3">Create your first invoice to generate billing and deplete warehouse stock.</p>
                            <a href="{{ route('sales.create', ['bill_type' => request('bill_type') === 'china' ? 'china' : 'bee_comfort']) }}" class="btn btn-primary btn-sm">
                                <i class="bi bi-cart-plus me-1"></i> Create First Bill
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sales->hasPages())
        <div class="card-footer bg-white border-0 py-3">
            {{ $sales->links() }}
        </div>
        @endif
    </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.4/dist/jspdf.plugin.autotable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    @php
        $pdfSales = $sales->getCollection()->mapWithKeys(function ($sale) {
            return [$sale->id => [
                'invoice_no' => $sale->invoice_no,
                'bill_type' => $sale->bill_type === 'china' ? 'China' : 'Bee Comfort',
                'date' => $sale->invoice_date ? $sale->invoice_date->format('d M Y') : '',
                'customer_name' => $sale->customer->name ?? 'Walk-in Customer',
                'customer_address' => $sale->customer->address ?? '',
                'customer_phone' => $sale->customer->clean_whatsapp_phone ?? '',
                'customer_phone_display' => $sale->customer->phone ?? '',
                'subtotal' => (float) $sale->subtotal,
                'discount' => (float) $sale->discount,
                'total_amount' => (float) $sale->total_amount,
                'show_previous_balance' => (bool) $sale->show_previous_balance,
                'previous_balance' => (float) $sale->previous_balance,
                'notes' => $sale->notes ?? '',
                'items' => $sale->details->map(function ($detail) {
                    return [
                        'title' => $detail->clean_product_title,
                        'qty' => (int) $detail->quantity,
                        'rate' => (float) $detail->unit_price,
                        'amount' => (float) $detail->total_amount,
                    ];
                })->values()->all(),
            ]];
        })->all();

        $pdfCompany = [
            'name' => $company->name ?? 'Bee Comfort',
            'address' => $company->address ?? '',
            'phone' => $company->phone ?? '',
            'email' => $company->email ?? '',
            'terms' => $company->terms_conditions ?? 'Thank you for your business.',
        ];
    @endphp

    const salePdfData = {!! json_encode($pdfSales, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    const invoiceCompany = {!! json_encode($pdfCompany, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

    function formatMoney(value) {
        return Number(value || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function buildInvoicePdf(sale) {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({ unit: 'pt', format: 'a4' });
        const pageWidth = doc.internal.pageSize.getWidth();
        const pageHeight = doc.internal.pageSize.getHeight();
        const margin = 40;

        // Header
        doc.setFillColor(13, 110, 253);
        doc.rect(0, 0, pageWidth, 72, 'F');

        doc.setTextColor(255, 255, 255);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(20);
        doc.text(invoiceCompany.name || 'Bee Comfort', margin, 34);

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(8.5);
        const companyLine = [invoiceCompany.address, invoiceCompany.phone, invoiceCompany.email]
            .filter(Boolean)
            .join('  |  ');
        if (companyLine) {
            doc.text(doc.splitTextToSize(companyLine, 310), margin, 48);
        }

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(16);
        doc.text('SALES INVOICE', pageWidth - margin, 32, { align: 'right' });
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(9);
        doc.text(`Invoice No: ${sale.invoice_no}`, pageWidth - margin, 48, { align: 'right' });
        doc.text(`Date: ${sale.date}`, pageWidth - margin, 61, { align: 'right' });

        // Customer details
        doc.setTextColor(15, 23, 42);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(10);
        doc.text('BILL TO', margin, 100);

        doc.setFontSize(9);
        doc.text('Bill Type:', pageWidth - margin - 120, 100);
        doc.setFont('helvetica', 'normal');
        doc.text(sale.bill_type, pageWidth - margin, 100, { align: 'right' });

        doc.setFont('helvetica', 'bold');
        let detailsY = 116;
        doc.text(sale.customer_name || 'Walk-in Customer', margin, detailsY);
        doc.setFont('helvetica', 'normal');

        if (sale.customer_address) {
            detailsY += 13;
            doc.text(doc.splitTextToSize(sale.customer_address, 270), margin, detailsY);
        }
        if (sale.customer_phone_display) {
            detailsY += 13;
            doc.text(sale.customer_phone_display, margin, detailsY);
        }

        // Items table
        const tableStartY = Math.max(detailsY + 22, 155);
        const rows = sale.items.map((item, index) => [
            String(index + 1),
            item.title,
            String(item.qty),
            formatMoney(item.rate),
            formatMoney(item.amount)
        ]);

        doc.autoTable({
            startY: tableStartY,
            head: [['#', 'Product Title', 'Qty', 'Rate (Rs.)', 'Amount (Rs.)']],
            body: rows,
            theme: 'grid',
            margin: { left: margin, right: margin },
            styles: {
                fontSize: 8.5,
                cellPadding: 5,
                overflow: 'linebreak',
                textColor: [30, 41, 59],
                lineColor: [226, 232, 240],
                lineWidth: 0.5
            },
            headStyles: {
                fillColor: [13, 110, 253],
                textColor: [255, 255, 255],
                fontStyle: 'bold'
            },
            alternateRowStyles: { fillColor: [248, 250, 252] },
            columnStyles: {
                0: { cellWidth: 24, halign: 'center' },
                1: { cellWidth: 'auto' },
                2: { cellWidth: 42, halign: 'center' },
                3: { cellWidth: 72, halign: 'right' },
                4: { cellWidth: 82, halign: 'right' }
            }
        });

        let y = doc.lastAutoTable.finalY + 18;
        if (y > pageHeight - 170) {
            doc.addPage();
            y = 50;
        }

        const totalQty = sale.items.reduce((sum, item) => sum + Number(item.qty || 0), 0);
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(9);
        doc.text(`Total Quantity: ${totalQty} pcs`, margin, y);

        const labelX = pageWidth - margin - 170;
        const valueX = pageWidth - margin;
        doc.text('Subtotal:', labelX, y, { align: 'right' });
        doc.text('Rs. ' + formatMoney(sale.subtotal), valueX, y, { align: 'right' });
        y += 14;

        if (sale.discount > 0) {
            doc.text('Discount:', labelX, y, { align: 'right' });
            doc.text('- Rs. ' + formatMoney(sale.discount), valueX, y, { align: 'right' });
            y += 14;
        }

        let payable; 
        let payableLabel;
        if (sale.show_previous_balance) {
            doc.text('Current Bill:', labelX, y, { align: 'right' });
            doc.text('Rs. ' + formatMoney(sale.total_amount), valueX, y, { align: 'right' });
            y += 14;

            doc.text('Previous Balance:', labelX, y, { align: 'right' });
            doc.text('Rs. ' + formatMoney(sale.previous_balance), valueX, y, { align: 'right' });
            y += 14;

            payable = Number(sale.total_amount) + Number(sale.previous_balance);
            payableLabel = 'Total Payable:';
        } else {
            payable = Number(sale.total_amount);
            payableLabel = 'Grand Total:';
        }

        doc.setDrawColor(13, 110, 253);
        doc.line(labelX - 25, y - 9, valueX, y - 9);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(11);
        doc.text(payableLabel, labelX, y, { align: 'right' });
        doc.text('Rs. ' + formatMoney(payable), valueX, y, { align: 'right' });
        y += 26;

        // Notes and signature
        const notes = sale.notes || invoiceCompany.terms;
        if (notes) {
            if (y > pageHeight - 110) {
                doc.addPage();
                y = 50;
            }
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(9);
            doc.text('Notes & Terms', margin, y);
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(8.5);
            const noteLines = doc.splitTextToSize(notes, pageWidth - (margin * 2));
            doc.text(noteLines, margin, y + 12);
            y += 12 + (noteLines.length * 10);
        }

        if (y > pageHeight - 70) {
            doc.addPage();
            y = 50;
        }
        const signatureY = Math.max(y + 28, pageHeight - 72);
        doc.setDrawColor(148, 163, 184);
        doc.line(margin, signatureY, margin + 140, signatureY);
        doc.line(pageWidth - margin - 140, signatureY, pageWidth - margin, signatureY);
        doc.setFontSize(8);
        doc.setTextColor(100, 116, 139);
        doc.text('Checked & Verified', margin, signatureY + 12);
        doc.text('Authorized Signature', pageWidth - margin, signatureY + 12, { align: 'right' });

        return doc;
    }

    function downloadBlob(blob, filename) {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 15000);
    }

    function shareChatOnWhatsApp(sale) {
        const message = `Assalam-o-Alaikum,\n`
            + `*BEE COMFORT - Sales Invoice #${sale.invoice_no}*\n`
            + `--------------------------------\n`
            + `Customer: ${sale.customer_name}\n`
            + `Date: ${sale.date}\n`
            + `Total Amount: Rs. ${formatMoney(sale.total_amount)}\n`
            + `--------------------------------\n`
            + `The invoice PDF has been downloaded. Please attach this PDF file to the chat.\n\n`
            + `Thank you for your business!`;

        let url = 'https://api.whatsapp.com/send?';
        if (sale.customer_phone) {
            url += 'phone=' + encodeURIComponent(sale.customer_phone) + '&';
        }
        url += 'text=' + encodeURIComponent(message);
        window.open(url, '_blank');
    }

    document.querySelectorAll('.sale-pdf-share-btn').forEach(function (button) {
        button.addEventListener('click', async function (event) {
            // If the PDF library could not load, keep the normal WhatsApp link as fallback.
            if (!window.jspdf || !window.jspdf.jsPDF) {
                return;
            }

            const sale = salePdfData[this.dataset.saleId];
            if (!sale) {
                return;
            }

            event.preventDefault();
            const originalHtml = this.innerHTML;
            this.classList.add('disabled');
            this.setAttribute('aria-disabled', 'true');
            this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';

            try {
                const doc = buildInvoicePdf(sale);
                const filename = `Invoice-${sale.invoice_no}.pdf`;
                const blob = doc.output('blob');
                const file = new File([blob], filename, { type: 'application/pdf' });

                let shared = false;
                if (navigator.canShare) {
                    let canShareFile = false;
                    try {
                        canShareFile = navigator.canShare({ files: [file] });
                    } catch (err) {
                        canShareFile = false;
                    }

                    if (canShareFile) {
                        try {
                            await navigator.share({
                                files: [file],
                                title: `Invoice ${sale.invoice_no}`,
                                text: `Bee Comfort Sales Invoice #${sale.invoice_no}`
                            });
                            shared = true;
                        } catch (err) {
                            if (err && err.name === 'AbortError') {
                                shared = true;
                            } else {
                                console.warn('PDF share failed, falling back to download.', err);
                            }
                        }
                    }
                }

                if (!shared) {
                    downloadBlob(blob, filename);
                    shareChatOnWhatsApp(sale);
                }
            } catch (err) {
                console.error('Could not create invoice PDF.', err);
                alert('Could not create the PDF. Opening the printable invoice instead.');
                window.open(this.dataset.printUrl || this.getAttribute('href'), '_blank');
            } finally {
                this.classList.remove('disabled');
                this.removeAttribute('aria-disabled');
                this.innerHTML = originalHtml;
            }
        });
    });
});
</script>
@endpush
