@extends('layouts.app')

@section('title', 'Financial Reports & Profitability')

@section('content')
<!-- Header & Action Buttons -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Financial Reports & Profitability</h3>
        <p class="text-secondary small mb-0">Audited P&L statements: Net Sales Revenue, Cost of Goods Sold (COGS), Gross Profit & Net Operating Result.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.export', request()->all()) }}" class="btn btn-outline-success btn-sm fw-semibold">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel (CSV)
        </a>
        <button onclick="window.print()" class="btn btn-outline-danger btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print / PDF Report
        </button>
    </div>
</div>

<!-- Filters Bar -->
<div class="content-card mb-4 no-print">
    <div class="p-3">
        <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-secondary mb-1">Report Period Preset</label>
                <select name="preset" class="form-select form-select-sm" onchange="if(this.value !== 'custom') this.form.submit()">
                    <option value="today" {{ $preset == 'today' ? 'selected' : '' }}>Today</option>
                    <option value="yesterday" {{ $preset == 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                    <option value="this_week" {{ $preset == 'this_week' ? 'selected' : '' }}>This Week</option>
                    <option value="this_month" {{ $preset == 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ $preset == 'last_month' ? 'selected' : '' }}>Last Month</option>
                    <option value="this_year" {{ $preset == 'this_year' ? 'selected' : '' }}>This Year</option>
                    <option value="custom" {{ $preset == 'custom' ? 'selected' : '' }}>Custom Date Range...</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small text-secondary mb-1">From Date</label>
                <input type="date" name="date_from" value="{{ request('date_from', $startDate->format('Y-m-d')) }}" class="form-select form-select-sm">
            </div>

            <div class="col-md-2">
                <label class="form-label small text-secondary mb-1">To Date</label>
                <input type="date" name="date_to" value="{{ request('date_to', $endDate->format('Y-m-d')) }}" class="form-select form-select-sm">
            </div>

            <div class="col-md-2">
                <label class="form-label small text-secondary mb-1">Cashier Filter</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">All Cashiers</option>
                    @foreach($users as $u)
                    <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                        {{ $u->name }} ({{ ucfirst($u->role) }})
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-fill">
                    <i class="bi bi-funnel me-1"></i> Apply Filter
                </button>
                <a href="{{ route('reports.index') }}" class="btn btn-sm btn-light border text-secondary">
                    Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Report Period Banner (Visible in Print as well) -->
<div class="alert alert-light border py-2 px-3 mb-4 d-flex justify-content-between align-items-center">
    <div class="small text-secondary">
        <i class="bi bi-calendar-event me-1 text-primary"></i>
        Reporting Period: <strong class="text-dark">{{ $startDate->format('M d, Y') }} — {{ $endDate->format('M d, Y') }}</strong>
    </div>
    <div class="small text-secondary">
        Transactions: <strong class="text-dark">{{ $transactionsCount }} completed sales</strong>
    </div>
</div>

<!-- Executive P&L Scorecard -->
<div class="row g-3 mb-4">
    <!-- 1. Net Revenue -->
    <div class="col-12 col-md-6 col-lg-3">
        <div class="metric-card border-start border-4 border-primary">
            <div class="metric-card-header">
                <span class="metric-card-label">Net Sales Revenue</span>
                <div class="metric-card-icon text-primary bg-primary bg-opacity-10">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
            <div class="metric-card-value text-primary">
                ETB {{ number_format($totalRevenue, 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                {{ $transactionsCount }} sales (Gross: ETB {{ number_format($grossSales, 2) }})
            </div>
        </div>
    </div>

    <!-- 2. Cost of Goods Sold -->
    <div class="col-12 col-md-6 col-lg-3">
        <div class="metric-card border-start border-4 border-secondary">
            <div class="metric-card-header">
                <span class="metric-card-label">Cost of Goods Sold (COGS)</span>
                <div class="metric-card-icon text-secondary bg-secondary bg-opacity-10">
                    <i class="bi bi-box-seam"></i>
                </div>
            </div>
            <div class="metric-card-value text-secondary">
                ETB {{ number_format($cogs, 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                Exact purchase cost of items sold
            </div>
        </div>
    </div>

    <!-- 3. Gross Profit -->
    <div class="col-12 col-md-6 col-lg-3">
        <div class="metric-card border-start border-4 border-success">
            <div class="metric-card-header">
                <span class="metric-card-label">Gross Profit</span>
                <div class="metric-card-icon text-success bg-success bg-opacity-10">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
            </div>
            <div class="metric-card-value text-success">
                ETB {{ number_format($grossProfit, 2) }}
            </div>
            <div class="metric-card-footer text-success fw-semibold">
                {{ $grossMarginPercent }}% Gross Profit Margin
            </div>
        </div>
    </div>

    <!-- 4. Net Operating Result -->
    <div class="col-12 col-md-6 col-lg-3">
        <div class="metric-card border-start border-4 {{ $netOperatingResult >= 0 ? 'border-warning' : 'border-danger' }}">
            <div class="metric-card-header">
                <span class="metric-card-label">Net Operating Result</span>
                <div class="metric-card-icon {{ $netOperatingResult >= 0 ? 'text-warning bg-warning bg-opacity-10' : 'text-danger bg-danger bg-opacity-10' }}">
                    <i class="bi bi-award"></i>
                </div>
            </div>
            <div class="metric-card-value {{ $netOperatingResult >= 0 ? 'text-dark' : 'text-danger' }}">
                ETB {{ number_format($netOperatingResult, 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                After ETB {{ number_format($totalExpenses, 2) }} expenses ({{ $netMarginPercent }}% net)
            </div>
        </div>
    </div>
</div>

<!-- Detailed P&L Statement Table -->
<div class="content-card mb-4">
    <div class="content-card-header">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-file-spreadsheet text-primary"></i>
            <span>Executive Profit & Loss Statement (P&L)</span>
        </h5>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th style="width: 50%;">Accounting Line Item</th>
                    <th class="text-end" style="width: 25%;">Amount (ETB)</th>
                    <th class="text-end" style="width: 25%;">% of Net Sales</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Gross Sales (Before Discounts)</strong></td>
                    <td class="text-end font-monospace">ETB {{ number_format($grossSales, 2) }}</td>
                    <td class="text-end text-muted">—</td>
                </tr>
                <tr>
                    <td class="ps-4 text-danger">Less: Cashier / Promotional Discounts</td>
                    <td class="text-end text-danger font-monospace">- ETB {{ number_format($discountsTotal, 2) }}</td>
                    <td class="text-end text-danger">{{ $totalRevenue > 0 ? number_format(($discountsTotal / $totalRevenue) * 100, 1) : 0 }}%</td>
                </tr>
                <tr class="table-light fw-bold">
                    <td>Total Net Sales Revenue</td>
                    <td class="text-end font-monospace text-primary fs-6">ETB {{ number_format($totalRevenue, 2) }}</td>
                    <td class="text-end text-primary">100.0%</td>
                </tr>
                <tr>
                    <td class="ps-4 text-secondary">Less: Cost of Goods Sold (COGS)</td>
                    <td class="text-end text-secondary font-monospace">- ETB {{ number_format($cogs, 2) }}</td>
                    <td class="text-end text-secondary">{{ $totalRevenue > 0 ? number_format(($cogs / $totalRevenue) * 100, 1) : 0 }}%</td>
                </tr>
                <tr class="table-success bg-opacity-25 fw-bold">
                    <td class="text-success fs-6">Gross Profit (Margin)</td>
                    <td class="text-end font-monospace text-success fs-6">ETB {{ number_format($grossProfit, 2) }}</td>
                    <td class="text-end text-success fs-6">{{ $grossMarginPercent }}%</td>
                </tr>
                <tr>
                    <td class="ps-4 text-danger">Less: Operating Expenses (Rent, Utilities, Wages, Supplies)</td>
                    <td class="text-end text-danger font-monospace">- ETB {{ number_format($totalExpenses, 2) }}</td>
                    <td class="text-end text-danger">{{ $totalRevenue > 0 ? number_format(($totalExpenses / $totalRevenue) * 100, 1) : 0 }}%</td>
                </tr>
                <tr class="table-dark fw-bold">
                    <td class="fs-6">Net Operating Result (Net Income / Profit)</td>
                    <td class="text-end font-monospace fs-5 {{ $netOperatingResult >= 0 ? 'text-warning' : 'text-danger' }}">
                        ETB {{ number_format($netOperatingResult, 2) }}
                    </td>
                    <td class="text-end fs-6 {{ $netOperatingResult >= 0 ? 'text-warning' : 'text-danger' }}">
                        {{ $netMarginPercent }}%
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Supporting Breakdowns -->
<div class="row g-4 mb-4">
    <!-- Payment Methods Breakdown -->
    <div class="col-lg-6">
        <div class="content-card h-100">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-wallet2 text-primary"></i>
                    <span>Sales by Payment Method</span>
                </h5>
            </div>
            <div class="p-3">
                @php
                    $collectedTotal = $paymentMethods->sum('total') + $creditSalesDue;
                @endphp
                @forelse($paymentMethods as $pm)
                @php
                    $pct = $collectedTotal > 0 ? round(($pm->total / $collectedTotal) * 100, 1) : 0;
                @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                        <span>{{ ucfirst($pm->payment_method) }}</span>
                        <span>ETB {{ number_format($pm->total, 2) }} ({{ $pct }}%)</span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar {{ $pm->payment_method === 'cash' ? 'bg-success' : ($pm->payment_method === 'telebirr' ? 'bg-info' : 'bg-primary') }}" 
                             style="width: {{ $pct }}%"></div>
                    </div>
                </div>
                @empty
                <p class="text-muted small py-3 text-center">No payment data in this range.</p>
                @endforelse

                @if($creditSalesDue > 0)
                @php
                    $creditPct = $collectedTotal > 0 ? round(($creditSalesDue / $collectedTotal) * 100, 1) : 0;
                @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                        <span class="text-warning">Credit (Accounts Receivable)</span>
                        <span class="text-warning">ETB {{ number_format($creditSalesDue, 2) }} ({{ $creditPct }}%)</span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-warning" style="width: {{ $creditPct }}%"></div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Operating Expenses by Category -->
    <div class="col-lg-6">
        <div class="content-card h-100">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-pie-chart text-danger"></i>
                    <span>Expenses Breakdown</span>
                </h5>
            </div>
            <div class="p-3">
                @forelse($expensesByCategory as $ec)
                @php
                    $expPct = $totalExpenses > 0 ? round(($ec->total_amount / $totalExpenses) * 100, 1) : 0;
                @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                        <span>{{ $ec->category->name ?? 'General' }}</span>
                        <span>ETB {{ number_format($ec->total_amount, 2) }} ({{ $expPct }}%)</span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-danger" style="width: {{ $expPct }}%"></div>
                    </div>
                </div>
                @empty
                <p class="text-muted small py-3 text-center">No operating expenses recorded in this period.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Working Capital & Inventory Valuation Snapshot -->
<div class="content-card mb-4">
    <div class="content-card-header">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-safe text-primary"></i>
            <span>Current Working Capital & Balance Sheet Snapshot</span>
        </h5>
    </div>
    <div class="p-4">
        <div class="row g-3 text-center">
            <div class="col-md-3 border-end">
                <small class="text-secondary text-uppercase fw-semibold d-block">Inventory at Cost Value</small>
                <span class="fs-5 fw-bold text-dark">ETB {{ number_format($inventoryCostValue, 2) }}</span>
                <small class="text-muted d-block mt-1">Capital invested in shelves</small>
            </div>
            <div class="col-md-3 border-end">
                <small class="text-secondary text-uppercase fw-semibold d-block">Inventory at Retail Value</small>
                <span class="fs-5 fw-bold text-success">ETB {{ number_format($inventoryRetailValue, 2) }}</span>
                <small class="text-muted d-block mt-1">Potential gross sales yield</small>
            </div>
            <div class="col-md-3 border-end">
                <small class="text-secondary text-uppercase fw-semibold d-block">Customer Receivables</small>
                <span class="fs-5 fw-bold text-warning">ETB {{ number_format($totalCustomerDebt, 2) }}</span>
                <small class="text-muted d-block mt-1">Owed by credit customers</small>
            </div>
            <div class="col-md-3">
                <small class="text-secondary text-uppercase fw-semibold d-block">Supplier Payables</small>
                <span class="fs-5 fw-bold text-danger">ETB {{ number_format($totalSupplierDebt, 2) }}</span>
                <small class="text-muted d-block mt-1">Owed to distributors</small>
            </div>
        </div>
    </div>
</div>

<!-- Top Selling Products Table -->
<div class="content-card">
    <div class="content-card-header d-flex justify-content-between align-items-center">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-trophy text-primary"></i>
            <span>Product Sales & Profit Contribution</span>
        </h5>
        <span class="badge bg-light text-dark border">Top {{ $topProducts->count() }} Products</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Product Name</th>
                    <th class="text-center">Quantity Sold</th>
                    <th class="text-end">Sales Revenue</th>
                    <th class="text-end">Cost of Goods</th>
                    <th class="text-end">Gross Profit</th>
                    <th class="pe-3 text-end">Profit Margin</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topProducts as $p)
                @php
                    $rev = (float) $p->total_revenue;
                    $prof = (float) $p->total_profit;
                    $margin = $rev > 0 ? round(($prof / $rev) * 100, 1) : 0;
                @endphp
                <tr>
                    <td class="ps-3 fw-bold text-dark">{{ $p->product_name }}</td>
                    <td class="text-center font-monospace">{{ rtrim(rtrim(number_format($p->total_qty, 3), '0'), '.') }}</td>
                    <td class="text-end fw-semibold text-dark">ETB {{ number_format($rev, 2) }}</td>
                    <td class="text-end text-secondary">ETB {{ number_format($p->total_cost, 2) }}</td>
                    <td class="text-end fw-bold text-success">ETB {{ number_format($prof, 2) }}</td>
                    <td class="pe-3 text-end">
                        <span class="badge {{ $margin >= 20 ? 'badge-soft-success' : ($margin >= 10 ? 'badge-soft-info' : 'badge-soft-warning') }}">
                            {{ $margin }}%
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        No product sales recorded in this period.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
