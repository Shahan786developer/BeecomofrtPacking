@extends('layouts.app')

@section('title', 'Operations Dashboard')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
@endsection

@section('content')
<div class="d-flex flex-column gap-4">

    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">Executive Dashboard</h1>
            <p class="text-secondary small mb-0">
                Showing data for: <strong class="text-primary">{{ $periodLabel }}</strong> &bull; Billing, gross profit, and Bee Comfort vs China comparison.
            </p>
        </div>
        <!-- PERIOD FILTER BUTTONS -->
        <div class="d-flex align-items-center bg-white p-1 rounded-3 shadow-sm border">
            <span class="text-secondary small fw-bold px-2 d-none d-sm-inline">
                <i class="bi bi-calendar3 me-1"></i> Period:
            </span>
            <div class="btn-group" role="group" aria-label="Dashboard Period Filters">
                <a href="{{ route('dashboard', ['period' => 'today']) }}" 
                   class="btn btn-sm {{ $period === 'today' ? 'btn-primary fw-bold shadow-sm' : 'btn-light text-secondary fw-semibold' }}">
                    Today
                </a>
                <a href="{{ route('dashboard', ['period' => '7_days']) }}" 
                   class="btn btn-sm {{ $period === '7_days' ? 'btn-primary fw-bold shadow-sm' : 'btn-light text-secondary fw-semibold' }}">
                    7 Days
                </a>
                <a href="{{ route('dashboard', ['period' => 'month']) }}" 
                   class="btn btn-sm {{ $period === 'month' ? 'btn-primary fw-bold shadow-sm' : 'btn-light text-secondary fw-semibold' }}">
                    Month
                </a>
                <a href="{{ route('dashboard', ['period' => '6_months']) }}" 
                   class="btn btn-sm {{ $period === '6_months' ? 'btn-primary fw-bold shadow-sm' : 'btn-light text-secondary fw-semibold' }}">
                    6 Months
                </a>
                <a href="{{ route('dashboard', ['period' => 'year']) }}" 
                   class="btn btn-sm {{ $period === 'year' ? 'btn-primary fw-bold shadow-sm' : 'btn-light text-secondary fw-semibold' }}">
                    Year
                </a>
            </div>
        </div>
    </div>

    <!-- PRIMARY SUMMARY METRICS: INVENTORY, SALES, PROFIT & CASH -->
    <div class="row g-3">
        <!-- 1. Total Products -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-secondary small fw-bold text-uppercase">Catalog Items</span>
                        <div class="rounded-3 bg-primary-subtle text-primary p-1.5">
                            <i class="bi bi-boxes fs-5"></i>
                        </div>
                    </div>
                    <div>
                        <div class="h3 fw-black text-dark mb-0 font-monospace">{{ number_format($totalProducts) }}</div>
                        <span class="text-secondary fs-7">Active products</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Total Warehouse Stock -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-secondary small fw-bold text-uppercase">Total Stock</span>
                        <div class="rounded-3 bg-info-subtle text-info p-1.5">
                            <i class="bi bi-box-seam fs-5"></i>
                        </div>
                    </div>
                    <div>
                        <div class="h3 fw-black text-dark mb-0 font-monospace">{{ number_format($totalStockQuantity) }}</div>
                        <span class="text-secondary fs-7">Physical units in stock</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Net Realized Sales -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-secondary small fw-bold text-uppercase">Net Sales</span>
                        <div class="rounded-3 bg-primary-subtle text-primary p-1.5">
                            <i class="bi bi-receipt fs-5"></i>
                        </div>
                    </div>
                    <div>
                        <div class="h4 fw-black text-primary mb-0 font-monospace">Rs. {{ number_format($totalRealizedRevenue, 2) }}</div>
                        <span class="text-secondary fs-7">{{ $totalSalesCount }} bills (net of returns)</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Gross Profit (Actual Price vs Selling Price) -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="card border-0 shadow-sm h-100 bg-success-subtle border border-success-subtle">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-success small fw-bold text-uppercase">Gross Profit</span>
                        <div class="rounded-3 bg-success text-white p-1.5">
                            <i class="bi bi-graph-up-arrow fs-6"></i>
                        </div>
                    </div>
                    <div>
                        <div class="h4 fw-black text-success mb-0 font-monospace">Rs. {{ number_format($totalGrossProfit, 2) }}</div>
                        <span class="text-success-emphasis fs-7 fw-semibold">
                            {{ number_format($profitMarginPercent, 1) }}% Margin (Cost: Rs. {{ number_format($totalCostOfGoodsSold, 0) }})
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Pending Receivables -->
        <div class="col-12 col-sm-6 col-xl">
            <div class="card border-0 shadow-sm h-100 {{ $totalReceivables > 0 ? 'bg-danger-subtle border border-danger-subtle' : '' }}">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="{{ $totalReceivables > 0 ? 'text-danger' : 'text-secondary' }} small fw-bold text-uppercase">Due Receivables</span>
                        <div class="rounded-3 {{ $totalReceivables > 0 ? 'bg-danger text-white' : 'bg-secondary-subtle text-secondary' }} p-1.5">
                            <i class="bi bi-clock-history fs-6"></i>
                        </div>
                    </div>
                    <div>
                        <div class="h4 fw-black {{ $totalReceivables > 0 ? 'text-danger' : 'text-dark' }} mb-0 font-monospace">Rs. {{ number_format($totalReceivables, 2) }}</div>
                        <span class="{{ $totalReceivables > 0 ? 'text-danger' : 'text-secondary' }} fs-7">{{ $pendingCustomers->count() }} clients with due balance</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- STAFF CASH COLLECTION PERFORMANCE -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div>
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="bi bi-people-fill text-success me-1"></i> Staff Cash Collection Performance
                    </h5>
                    <span class="text-secondary small">
                        CRV receipts ranked by staff member for {{ $periodLabel }} &mdash; highest collection first.
                    </span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 font-monospace">
                        <i class="bi bi-cash-stack me-1"></i> Team CRV: Rs. {{ number_format($staffTotalReceived, 2) }}
                    </span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 font-monospace">
                        {{ number_format($staffTotalCrvs) }} vouchers
                    </span>
                    @if($staffTopPerformer)
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
                        <i class="bi bi-trophy-fill me-1"></i> Top: {{ $staffTopPerformer['name'] }}
                    </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4 py-3 text-secondary text-uppercase fs-7 text-center" style="width: 6%;">Rank</th>
                        <th class="py-3 text-secondary text-uppercase fs-7" style="width: 23%;">Staff Member</th>
                        <th class="py-3 text-secondary text-uppercase fs-7 text-center" style="width: 10%;">Assigned Clients</th>
                        <th class="py-3 text-secondary text-uppercase fs-7 text-center" style="width: 8%;">CRVs</th>
                        <th class="py-3 text-secondary text-uppercase fs-7 text-end" style="width: 18%;">Total Cash Received</th>
                        <th class="py-3 text-secondary text-uppercase fs-7" style="width: 22%;">Top Customer (Highest CRV)</th>
                        <th class="pe-4 py-3 text-secondary text-uppercase fs-7 text-end" style="width: 13%;">Billed Sales</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    @forelse($staffPerformance as $index => $staff)
                        @php
                            $sharePercent = $staffTotalReceived > 0 ? ($staff['total_received'] / $staffTotalReceived) * 100 : 0;
                            $shareWidth = min(100, $sharePercent);
                            $hasCollection = $staff['total_received'] > 0;
                            $rankClass = $index === 0 && $hasCollection
                                ? 'bg-warning text-dark'
                                : ($index === 1 && $hasCollection
                                    ? 'bg-secondary text-white'
                                    : ($index === 2 && $hasCollection
                                        ? 'bg-dark text-white'
                                        : 'bg-light text-secondary border'));
                        @endphp
                        <tr>
                            <td class="ps-4 py-3 text-center">
                                <span class="badge {{ $rankClass }} rounded-circle p-2 fw-bold" style="width: 30px; height: 30px; display:inline-flex; align-items:center; justify-content:center;">
                                    @if($index === 0 && $hasCollection)
                                        <i class="bi bi-trophy-fill"></i>
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </span>
                            </td>
                            <td class="py-3">
                                <div class="fw-bold text-dark">
                                    {{ $staff['name'] }}
                                    @if($staff['is_super_admin'])
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8 ms-1">Super Admin</span>
                                    @endif
                                    @unless($staff['is_active'])
                                        <span class="badge bg-secondary-subtle text-secondary border fs-8 ms-1">Inactive</span>
                                    @endunless
                                </div>
                                <span class="text-secondary fs-7">
                                    {{ $staff['email'] ?: ($staff['phone'] ?: 'No contact saved') }}
                                </span>
                            </td>
                            <td class="py-3 text-center">
                                <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                    {{ number_format($staff['assigned_customers']) }}
                                </span>
                            </td>
                            <td class="py-3 text-center font-monospace fw-semibold text-dark">
                                {{ number_format($staff['crv_count']) }}
                            </td>
                            <td class="py-3 text-end">
                                <div class="fw-bold {{ $hasCollection ? 'text-success' : 'text-secondary' }} font-monospace">
                                    Rs. {{ number_format($staff['total_received'], 2) }}
                                </div>
                                <div class="d-flex align-items-center justify-content-end gap-2 mt-1">
                                    <div class="progress flex-grow-1" style="height: 4px; max-width: 90px;">
                                        <div class="progress-bar bg-success" role="progressbar"
                                             style="width: {{ number_format($shareWidth, 1, '.', '') }}%"
                                             aria-valuenow="{{ number_format($shareWidth, 0, '.', '') }}"
                                             aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <span class="text-secondary fs-8 font-monospace">{{ number_format($sharePercent, 1) }}%</span>
                                </div>
                            </td>
                            <td class="py-3">
                                @if($staff['top_customer_name'])
                                    @if($staff['top_customer_id'])
                                        <a href="{{ route('customers.ledger', $staff['top_customer_id']) }}" class="fw-semibold text-dark text-decoration-none">
                                            <i class="bi bi-person-check-fill text-success me-1"></i>{{ $staff['top_customer_name'] }}
                                        </a>
                                    @else
                                        <div class="fw-semibold text-dark">
                                            <i class="bi bi-person-check-fill text-success me-1"></i>{{ $staff['top_customer_name'] }}
                                        </div>
                                    @endif
                                    <div class="text-success small font-monospace">
                                        Rs. {{ number_format($staff['top_customer_amount'], 2) }}
                                        <span class="text-secondary">&bull; {{ number_format($staff['top_customer_crv_count']) }} CRV</span>
                                    </div>
                                @else
                                    <span class="text-secondary small"><i class="bi bi-dash-circle me-1"></i>No collection yet</span>
                                @endif
                            </td>
                            <td class="pe-4 py-3 text-end">
                                <div class="fw-semibold text-dark font-monospace">
                                    Rs. {{ number_format($staff['billed_total'], 2) }}
                                </div>
                                <span class="text-secondary fs-7">{{ number_format($staff['bill_count']) }} bills</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-secondary">
                                <i class="bi bi-people fs-3 d-block mb-2 text-muted"></i>
                                No staff users found for this period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($staffPerformance->isNotEmpty())
                <tfoot class="table-light">
                    <tr>
                        <td colspan="2" class="ps-4 py-3 fw-bold text-dark">
                            Team Total
                            <span class="text-secondary fw-normal fs-7">&bull; {{ $staffPerformance->count() }} users</span>
                        </td>
                        <td class="py-3 text-center fw-bold font-monospace">{{ number_format($staffPerformance->sum('assigned_customers')) }}</td>
                        <td class="py-3 text-center fw-bold font-monospace">{{ number_format($staffTotalCrvs) }}</td>
                        <td class="py-3 text-end fw-bold text-success font-monospace">Rs. {{ number_format($staffTotalReceived, 2) }}</td>
                        <td class="py-3 text-secondary small">
                            {{ $staffTopPerformer ? 'Top collector: ' . $staffTopPerformer['name'] : 'No collections in this period' }}
                        </td>
                        <td class="pe-4 py-3 text-end fw-bold text-dark font-monospace">Rs. {{ number_format($staffPerformance->sum('billed_total'), 2) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        @if($staffUnassignedReceived > 0.01)
        <div class="card-footer bg-white border-top py-2 px-4">
            <span class="text-warning-emphasis small">
                <i class="bi bi-info-circle me-1"></i>
                Rs. {{ number_format($staffUnassignedReceived, 2) }} of CRV receipts are not linked to a listed user and are excluded above.
            </span>
        </div>
        @endif
    </div>

    <!-- BEE COMFORT VS CHINA COMPARISON SECTION -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0">
                    <i class="bi bi-bar-chart-line-fill text-primary me-1"></i> Bee Comfort vs China — Performance &amp; Revenue Comparison
                </h5>
                <span class="text-secondary small">Compare sales turnover, item costs, and gross profitability between Bee Comfort and China lines.</span>
            </div>
            <div class="d-flex gap-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1">
                    Bee Comfort: {{ number_format($bcQty) }} pcs sold
                </span>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1">
                    China: {{ number_format($chQty) }} pcs sold
                </span>
            </div>
        </div>

        <div class="card-body p-4">
            <!-- 1. Category Financial Summary Cards -->
            <div class="row g-3 mb-4">
                <!-- Bee Comfort Card -->
                <div class="col-12 col-md-6">
                    <div class="p-3 rounded-3 bg-primary-subtle border border-primary-subtle">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom border-primary-subtle">
                            <span class="badge bg-primary text-white text-uppercase fw-bold">
                                <i class="bi bi-shield-check me-1"></i> Bee Comfort Bills
                            </span>
                            <span class="text-primary font-monospace fw-bold">{{ number_format($bcQty) }} Units Sold</span>
                        </div>
                        <div class="row g-2 text-dark text-center">
                            <div class="col-4">
                                <span class="text-secondary fs-8 text-uppercase d-block mb-1">Sales Revenue</span>
                                <strong class="fs-6 font-monospace text-primary">Rs. {{ number_format($bcRevenue, 2) }}</strong>
                            </div>
                            <div class="col-4">
                                <span class="text-secondary fs-8 text-uppercase d-block mb-1">Total Cost</span>
                                <strong class="fs-6 font-monospace text-secondary">Rs. {{ number_format($bcCost, 2) }}</strong>
                            </div>
                            <div class="col-4">
                                <span class="text-secondary fs-8 text-uppercase d-block mb-1">Gross Profit</span>
                                <strong class="fs-6 font-monospace text-success">Rs. {{ number_format($bcProfit, 2) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- China Card -->
                <div class="col-12 col-md-6">
                    <div class="p-3 rounded-3 bg-danger-subtle border border-danger-subtle">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom border-danger-subtle">
                            <span class="badge bg-danger text-white text-uppercase fw-bold">
                                <i class="bi bi-box-seam me-1"></i> China Bills
                            </span>
                            <span class="text-danger font-monospace fw-bold">{{ number_format($chQty) }} Units Sold</span>
                        </div>
                        <div class="row g-2 text-dark text-center">
                            <div class="col-4">
                                <span class="text-secondary fs-8 text-uppercase d-block mb-1">Sales Revenue</span>
                                <strong class="fs-6 font-monospace text-danger">Rs. {{ number_format($chRevenue, 2) }}</strong>
                            </div>
                            <div class="col-4">
                                <span class="text-secondary fs-8 text-uppercase d-block mb-1">Total Cost</span>
                                <strong class="fs-6 font-monospace text-secondary">Rs. {{ number_format($chCost, 2) }}</strong>
                            </div>
                            <div class="col-4">
                                <span class="text-secondary fs-8 text-uppercase d-block mb-1">Gross Profit</span>
                                <strong class="fs-6 font-monospace text-success">Rs. {{ number_format($chProfit, 2) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Chart + Product-wise Comparison Lists -->
            <div class="row g-4 align-items-center">
                <!-- Grouped Bar Chart comparing Revenue, Cost, Profit -->
                <div class="col-12 col-lg-7">
                    <div class="card border p-3 h-100 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-dark small text-uppercase">Revenue &amp; Profit Comparison (Rs.)</span>
                            <div class="d-flex gap-3 small">
                                <span class="text-primary fw-semibold">&bull; Revenue</span>
                                <span class="text-secondary fw-semibold">&bull; Cost</span>
                                <span class="text-success fw-semibold">&bull; Profit</span>
                            </div>
                        </div>
                        <div style="height: 250px;">
                            <canvas id="categoryComparisonChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Product-wise Difference Lists -->
                <div class="col-12 col-lg-5">
                    <div class="d-flex flex-column gap-2.5">
                        <!-- Top Bee Comfort Products -->
                        <div class="border rounded p-2.5 bg-white">
                            <div class="d-flex justify-content-between align-items-center mb-1.5 pb-1 border-bottom">
                                <span class="fw-bold text-primary small text-uppercase">
                                    <i class="bi bi-tag-fill me-1"></i> Top Bee Comfort Products
                                </span>
                                <span class="text-secondary fs-8">Units &bull; Revenue</span>
                            </div>
                            <ul class="list-unstyled mb-0 small">
                                @forelse($topBeeComfortProducts as $bp)
                                    <li class="d-flex justify-content-between py-1 border-bottom border-light">
                                        <span class="text-dark fw-semibold text-truncate" style="max-width: 180px;">{{ $bp->product_title }}</span>
                                        <span class="font-monospace text-dark">{{ $bp->total_qty }} pcs &bull; <strong>Rs. {{ number_format($bp->total_revenue) }}</strong></span>
                                    </li>
                                @empty
                                    <li class="text-muted py-1">No Bee Comfort sales recorded yet.</li>
                                @endforelse
                            </ul>
                        </div>

                        <!-- Top China Products -->
                        <div class="border rounded p-2.5 bg-white">
                            <div class="d-flex justify-content-between align-items-center mb-1.5 pb-1 border-bottom">
                                <span class="fw-bold text-danger small text-uppercase">
                                    <i class="bi bi-box-seam-fill me-1"></i> Top China Products
                                </span>
                                <span class="text-secondary fs-8">Units &bull; Revenue</span>
                            </div>
                            <ul class="list-unstyled mb-0 small">
                                @forelse($topChinaProducts as $cp)
                                    <li class="d-flex justify-content-between py-1 border-bottom border-light">
                                        <span class="text-dark fw-semibold text-truncate" style="max-width: 180px;">{{ $cp->product_title }}</span>
                                        <span class="font-monospace text-dark">{{ $cp->total_qty }} pcs &bull; <strong>Rs. {{ number_format($cp->total_revenue) }}</strong></span>
                                    </li>
                                @empty
                                    <li class="text-muted py-1">No China sales recorded yet.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TOP 10 SELLING PRODUCTS & TOP CUSTOMERS VISUALIZATION -->
    <div class="row g-4">
        <!-- Top 10 Selling Products Bar Graph (8 Cols) -->
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Top 10 Selling Products</h5>
                        <span class="text-secondary small">Volume (units) sold across all customer invoices</span>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2.5 py-1">
                        Ranked by Sold Qty
                    </span>
                </div>
                <div class="card-body p-4">
                    @if(count($topProductsLabels) > 0)
                        <div style="height: 320px;">
                            <canvas id="topProductsBarChart"></canvas>
                        </div>
                    @else
                        <div class="text-center py-5 text-secondary">
                            <i class="bi bi-bar-chart fs-1 d-block mb-2 text-muted"></i>
                            <p class="mb-0">No sales transactions recorded yet to rank products.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Top Customers Ranking (4 Cols) -->
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Top Customers</h5>
                        <span class="text-secondary small">Highest volume client accounts</span>
                    </div>
                    <a href="{{ route('customers.index') }}" class="btn btn-sm btn-outline-primary">All &rarr;</a>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse($topCustomers as $index => $c)
                        <li class="list-group-item p-3 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge {{ $index == 0 ? 'bg-warning text-dark' : ($index == 1 ? 'bg-secondary text-white' : ($index == 2 ? 'bg-dark text-white' : 'bg-light text-secondary border')) }} rounded-circle p-2 fw-bold" style="width: 28px; height: 28px; display:inline-flex; align-items:center; justify-content:center;">
                                    {{ $index + 1 }}
                                </span>
                                <div>
                                    <a href="{{ route('customers.ledger', $c) }}" class="fw-bold text-dark text-decoration-none d-block">
                                        {{ $c->name }}
                                    </a>
                                    <span class="text-secondary fs-7">{{ $c->sales_count }} bills &bull; {{ $c->city ?: 'Pakistan' }}</span>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-dark font-monospace small">Rs. {{ number_format($c->total_purchased, 2) }}</div>
                                @if($c->balance_due > 0)
                                    <span class="badge bg-danger-subtle text-danger fs-8">Due: Rs. {{ number_format($c->balance_due, 2) }}</span>
                                @else
                                    <span class="badge bg-success-subtle text-success fs-8">Clear</span>
                                @endif
                            </div>
                        </li>
                        @empty
                        <li class="list-group-item text-center py-4 text-secondary">
                            No customers with sales recorded.
                        </li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- CUSTOMER PENDING RECEIVABLES & AGING BREAKDOWN SECTION -->
    <div id="receivables-section">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold text-danger mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Customer Pending Receivables &amp; Aging Ledger
                    </h5>
                    <span class="text-secondary small">Clients with outstanding unpaid balances, overdue duration, and quick payment vouchers.</span>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge bg-danger text-white fs-7 px-3 py-1.5 font-monospace">
                        Total Due: Rs. {{ number_format($totalReceivables, 2) }}
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 py-3 text-secondary text-uppercase fs-7" style="width: 25%;">Customer &amp; Owner</th>
                            <th class="py-3 text-secondary text-uppercase fs-7" style="width: 15%;">Contact</th>
                            <th class="py-3 text-end text-secondary text-uppercase fs-7" style="width: 13%;">Total Invoiced</th>
                            <th class="py-3 text-end text-secondary text-uppercase fs-7" style="width: 13%;">Paid via CRV</th>
                            <th class="py-3 text-end text-secondary text-uppercase fs-7" style="width: 14%;">Balance Due</th>
                            <th class="py-3 text-center text-secondary text-uppercase fs-7" style="width: 10%;">Aging</th>
                            <th class="pe-4 py-3 text-end text-secondary text-uppercase fs-7" style="width: 10%;">Quick Action</th>
                        </tr>
                    </thead>
                    <tbody class="border-top-0">
                        @forelse($pendingCustomers as $pc)
                        <tr>
                            <!-- Customer & Owner -->
                            <td class="ps-4 py-3">
                                <a href="{{ route('customers.ledger', $pc) }}" class="fw-bold text-dark text-decoration-none d-block">
                                    {{ $pc->name }}
                                </a>
                                @if($pc->owner_name)
                                    <span class="text-secondary fs-7"><i class="bi bi-person me-1"></i>Owner: {{ $pc->owner_name }}</span>
                                @endif
                            </td>

                            <!-- Contact -->
                            <td class="py-3 text-secondary small">
                                <div><i class="bi bi-telephone me-1 text-primary"></i>{{ $pc->phone ?: '—' }}</div>
                                @if($pc->city)<span class="fs-7 text-muted">{{ $pc->city }}</span>@endif
                            </td>

                            <!-- Total Invoiced -->
                            <td class="py-3 text-end font-monospace small">
                                Rs. {{ number_format($pc->total_invoiced, 2) }}
                            </td>

                            <!-- Paid via CRV -->
                            <td class="py-3 text-end font-monospace small text-success fw-bold">
                                Rs. {{ number_format($pc->total_paid, 2) }}
                            </td>

                            <!-- Balance Due -->
                            <td class="py-3 text-end font-monospace fw-bold text-danger fs-6">
                                Rs. {{ number_format($pc->balance_due, 2) }}
                            </td>

                            <!-- Aging Days Overdue -->
                            <td class="py-3 text-center">
                                @php $days = $pc->pending_days; @endphp
                                @if($days >= 45)
                                    <span class="badge bg-danger text-white font-monospace px-2 py-1">
                                        <i class="bi bi-fire me-1"></i>{{ $days }}d overdue
                                    </span>
                                @elseif($days >= 30)
                                    <span class="badge bg-warning text-dark font-monospace px-2 py-1">
                                        {{ $days }}d pending
                                    </span>
                                @elseif($days > 0)
                                    <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                        {{ $days }}d recent
                                    </span>
                                @else
                                    <span class="badge bg-light text-muted font-monospace px-2 py-1">0d</span>
                                @endif
                            </td>

                            <!-- Action: Receive Cash -->
                            <td class="pe-4 py-3 text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('receipts.create', ['customer_id' => $pc->id]) }}" class="btn btn-sm btn-success fw-bold py-1 px-2.5" title="Record Cash Receipt Voucher">
                                        <i class="bi bi-cash-stack me-1"></i> Pay
                                    </a>
                                    <a href="{{ route('customers.ledger', $pc) }}" class="btn btn-sm btn-outline-secondary py-1 px-2" title="View Full Ledger">
                                        <i class="bi bi-journal-text"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-success fw-semibold">
                                <i class="bi bi-check-circle-fill fs-3 d-block mb-2 text-success"></i>
                                Excellent! All customer accounts are currently fully settled. No pending receivables.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- SALES & RETURNS 7-DAY ACTIVITY & CATEGORY BREAKDOWN -->
    <div class="row g-4">
        <!-- Sales & Returns Activity (7 Cols) -->
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Sales &amp; Returns Activity</h5>
                        <span class="text-secondary small">Transactions for {{ $periodLabel }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-3 small">
                        <span class="d-flex align-items-center gap-1 text-primary fw-bold">
                            <span class="p-1 rounded bg-primary d-inline-block"></span> Sales
                        </span>
                        <span class="d-flex align-items-center gap-1 text-warning fw-bold">
                            <span class="p-1 rounded bg-warning d-inline-block"></span> Returns
                        </span>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div style="height: 260px;">
                        <canvas id="salesTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Inventory by Category (4 Cols) -->
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold text-dark mb-0">Inventory by Category</h5>
                    <span class="text-secondary small">Stock distribution across lines</span>
                </div>
                <div class="card-body p-4 d-flex justify-content-center align-items-center">
                    <div style="height: 260px; width: 100%;">
                        <canvas id="categoryStockChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RECENT ACTIVITY TABLES -->
    <div class="row g-4">
        <!-- Recent Invoices -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">Recent Sales Invoices</h5>
                    <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-primary">View All &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4 py-3 text-secondary text-uppercase fs-7">Invoice No</th>
                                <th class="py-3 text-secondary text-uppercase fs-7">Customer</th>
                                <th class="py-3 text-secondary text-uppercase fs-7">Date</th>
                                <th class="pe-4 py-3 text-end text-secondary text-uppercase fs-7">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="border-top-0">
                            @forelse($recentSales as $sale)
                            <tr>
                                <td class="ps-4 py-3 font-monospace fw-bold">
                                    <a href="{{ route('sales.show', $sale) }}" class="text-primary text-decoration-none">
                                        {{ $sale->invoice_no }}
                                    </a>
                                </td>
                                <td class="py-3 text-dark fw-semibold">{{ $sale->customer->name }}</td>
                                <td class="py-3 text-secondary small">{{ $sale->invoice_date->format('d M Y') }}</td>
                                <td class="pe-4 py-3 text-end font-monospace fw-bold text-dark">Rs. {{ number_format($sale->total_amount, 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-secondary">No invoices recorded yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Returns -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0">Recent Bill Returns</h5>
                    <a href="{{ route('returns.index') }}" class="btn btn-sm btn-outline-warning">View All &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4 py-3 text-secondary text-uppercase fs-7">Return No</th>
                                <th class="py-3 text-secondary text-uppercase fs-7">Original Invoice</th>
                                <th class="py-3 text-secondary text-uppercase fs-7">Customer</th>
                                <th class="pe-4 py-3 text-end text-secondary text-uppercase fs-7">Refund</th>
                            </tr>
                        </thead>
                        <tbody class="border-top-0">
                            @forelse($recentReturns as $ret)
                            <tr>
                                <td class="ps-4 py-3 font-monospace fw-bold">
                                    <a href="{{ route('returns.show', $ret) }}" class="text-danger text-decoration-none">
                                        {{ $ret->return_no }}
                                    </a>
                                </td>
                                <td class="py-3 font-monospace small">
                                    @if($ret->sale)
                                        <a href="{{ route('sales.show', $ret->sale) }}" class="text-primary text-decoration-none">
                                            {{ $ret->sale->invoice_no }}
                                        </a>
                                    @else
                                        <span class="badge bg-light text-secondary border">Direct Return</span>
                                    @endif
                                </td>
                                <td class="py-3 text-dark fw-semibold">{{ $ret->customer->name ?? '—' }}</td>
                                <td class="pe-4 py-3 text-end font-monospace fw-bold text-danger">Rs. {{ number_format($ret->total_amount, 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-secondary">No returns recorded yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ONE-MONTH ZERO/NEGATIVE STOCK ALERT BANNER -->
    @if($oneMonthDepletedProducts->count() > 0)
    <div class="card border-danger-subtle bg-danger-subtle shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-danger text-white rounded-3 p-3 d-flex align-items-center justify-center flex-shrink-0" style="width: 48px; height: 48px;">
                        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-danger mb-1">
                            Critical Attention: One-Month Depleted Stock Alert ({{ $oneMonthDepletedProducts->count() }} Products)
                        </h5>
                        <p class="text-danger-emphasis small mb-0">
                            These items have remained depleted (&le; 0 stock) for 30+ days. Per inventory policy, products remain active.
                        </p>
                    </div>
                </div>
                <div>
                    <a href="{{ route('stock.index', ['status' => 'depleted_month']) }}" class="btn btn-danger btn-sm fw-bold whitespace-nowrap">
                        Review Depleted Stock &rarr;
                    </a>
                </div>
            </div>

            <!-- Compact Alert Items Grid -->
            <div class="row g-2 mt-3">
                @foreach($oneMonthDepletedProducts as $depProduct)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="bg-white rounded-3 p-3 border d-flex justify-content-between align-items-center shadow-xs">
                        <div>
                            <span class="fw-bold text-dark small d-block text-truncate" style="max-width: 200px;">{{ $depProduct->title }}</span>
                            <span class="font-monospace text-secondary small">SKU: {{ $depProduct->sku_code }}</span>
                        </div>
                        <div class="text-end">
                            <span class="badge {{ $depProduct->stock_quantity < 0 ? 'bg-danger text-white' : 'bg-warning text-dark' }} px-2 py-1 font-monospace">
                                {{ $depProduct->stock_quantity }} units
                            </span>
                            <span class="text-secondary small d-block mt-0.5">{{ $depProduct->depleted_days }}d depleted</span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Bee Comfort vs China Comparison Chart (Revenue, Cost, Profit)
        const compCtx = document.getElementById('categoryComparisonChart')?.getContext('2d');
        if (compCtx) {
            new Chart(compCtx, {
                type: 'bar',
                data: {
                    labels: ['Bee Comfort Bills', 'China Bills'],
                    datasets: [
                        {
                            label: 'Revenue (Rs.)',
                            data: [{{ $bcRevenue }}, {{ $chRevenue }}],
                            backgroundColor: '#0d6efd',
                            borderRadius: 6,
                            barPercentage: 0.6,
                        },
                        {
                            label: 'Estimated Cost (Rs.)',
                            data: [{{ $bcCost }}, {{ $chCost }}],
                            backgroundColor: '#6c757d',
                            borderRadius: 6,
                            barPercentage: 0.6,
                        },
                        {
                            label: 'Gross Profit (Rs.)',
                            data: [{{ $bcProfit }}, {{ $chProfit }}],
                            backgroundColor: '#198754',
                            borderRadius: 6,
                            barPercentage: 0.6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return ' ' + context.dataset.label + ': Rs. ' + Number(context.parsed.y).toLocaleString();
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: { callback: v => 'Rs. ' + v.toLocaleString() }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        // 2. Top 10 Selling Products Bar Chart
        const topProdCtx = document.getElementById('topProductsBarChart')?.getContext('2d');
        if (topProdCtx) {
            new Chart(topProdCtx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($topProductsLabels) !!},
                    datasets: [{
                        label: 'Sold Quantity (Units)',
                        data: {!! json_encode($topProductsQtys) !!},
                        backgroundColor: '#0d6efd',
                        borderRadius: 6,
                        barPercentage: 0.65,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y', // horizontal bar chart for clear product title readability!
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return ' ' + context.parsed.x + ' units sold';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: { precision: 0 }
                        },
                        y: {
                            grid: { display: false },
                            ticks: {
                                font: { weight: '600', size: 11 },
                                callback: function(val, index) {
                                    let label = this.getLabelForValue(val);
                                    return label.length > 25 ? label.substr(0, 25) + '...' : label;
                                }
                            }
                        }
                    }
                }
            });
        }

        // 3. Sales vs Returns Activity Chart
        const trendCtx = document.getElementById('salesTrendChart')?.getContext('2d');
        if (trendCtx) {
            new Chart(trendCtx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($chartDates) !!},
                    datasets: [
                        {
                            label: 'Sales (Rs.)',
                            data: {!! json_encode($salesTrend) !!},
                            backgroundColor: '#0d6efd',
                            borderRadius: 6,
                            barPercentage: 0.6,
                        },
                        {
                            label: 'Returns (Rs.)',
                            data: {!! json_encode($returnsTrend) !!},
                            backgroundColor: '#ffc107',
                            borderRadius: 6,
                            barPercentage: 0.6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: { callback: v => 'Rs. ' + v }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        // 4. Category Stock Doughnut Chart
        const catCtx = document.getElementById('categoryStockChart')?.getContext('2d');
        if (catCtx) {
            const catData = {!! json_encode($categoriesStock) !!};
            new Chart(catCtx, {
                type: 'doughnut',
                data: {
                    labels: catData.map(c => c.name),
                    datasets: [{
                        data: catData.map(c => c.stock),
                        backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#0dcaf0', '#6f42c1'],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } }
                    },
                    cutout: '70%'
                }
            });
        }
    });
</script>
@endpush
