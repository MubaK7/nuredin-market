@extends('layouts.app')

@section('title', __('app.nav.dashboard'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1 text-dark">{{ __('app.dashboard.business_overview') }}</h3>
        <p class="text-secondary small mb-0">{{ __('app.dashboard.overview_subtitle') }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('pos.index') }}" class="btn btn-warning fw-bold d-flex align-items-center gap-2 shadow-sm">
            <i class="bi bi-cart-plus-fill"></i>
            <span>{{ __('app.dashboard.start_sale') }}</span>
        </a>
        <a href="{{ route('products.create') }}" class="btn btn-outline-dark fw-semibold d-flex align-items-center gap-2">
            <i class="bi bi-plus-circle"></i>
            <span>{{ __('app.dashboard.add_product') }}</span>
        </a>
        <a href="{{ route('expenses.create') }}" class="btn btn-outline-danger fw-semibold d-flex align-items-center gap-2">
            <i class="bi bi-cash-stack"></i>
            <span>{{ __('app.dashboard.record_expense') }}</span>
        </a>
    </div>
</div>

<!-- Primary Financial & Operational KPI Cards -->
<div class="row g-3 mb-4">
    <!-- Today's Total Sales -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-title">{!! __('app.dashboard.todays_sales') !!}</div>
                    <div class="stat-value text-primary">
                        <span class="fs-5 fw-normal text-muted">ETB</span> {{ number_format($todaySalesTotal, 2) }}
                    </div>
                </div>
                <div class="stat-icon-wrapper bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-currency-exchange"></i>
                </div>
            </div>
            <div class="stat-subtitle d-flex align-items-center justify-content-between">
                <span><i class="bi bi-receipt me-1"></i> {{ $todayTransactionsCount }} {{ __('app.dashboard.completed_orders') }}</span>
                <span class="badge bg-light text-dark border">Live</span>
            </div>
        </div>
    </div>

    <!-- Estimated Gross Profit -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-title">{{ __('app.dashboard.est_gross_profit') }}</div>
                    <div class="stat-value text-success">
                        <span class="fs-5 fw-normal text-muted">ETB</span> {{ number_format($estimatedGrossProfit, 2) }}
                    </div>
                </div>
                <div class="stat-icon-wrapper bg-success bg-opacity-10 text-success">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
            </div>
            <div class="stat-subtitle text-muted">
                <i class="bi bi-info-circle me-1"></i> {{ __('app.dashboard.gross_profit_desc') }}
            </div>
        </div>
    </div>

    <!-- Today's Expenses -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-title">{!! __('app.dashboard.todays_expenses') !!}</div>
                    <div class="stat-value text-danger">
                        <span class="fs-5 fw-normal text-muted">ETB</span> {{ number_format($todayExpenses, 2) }}
                    </div>
                </div>
                <div class="stat-icon-wrapper bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-wallet-fill"></i>
                </div>
            </div>
            <div class="stat-subtitle text-muted">
                <span>{{ __('app.dashboard.expenses_desc') }}</span>
            </div>
        </div>
    </div>

    <!-- Net Operating Result -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-title">{{ __('app.dashboard.net_result') }}</div>
                    <div class="stat-value {{ $netOperatingResult >= 0 ? 'text-success' : 'text-danger' }}">
                        <span class="fs-5 fw-normal text-muted">ETB</span> {{ number_format($netOperatingResult, 2) }}
                    </div>
                </div>
                <div class="stat-icon-wrapper bg-warning bg-opacity-10 text-dark">
                    <i class="bi bi-pie-chart-fill"></i>
                </div>
            </div>
            <div class="stat-subtitle text-muted">
                <span>Gross Profit minus Operating Expenses</span>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Metrics: Inventory & Outstanding Debts -->
<div class="row g-3 mb-4">
    <!-- Active Products -->
    <div class="col-6 col-md-3">
        <div class="stat-card py-3">
            <div class="stat-title">Active Products</div>
            <div class="d-flex align-items-baseline gap-2">
                <span class="fs-3 fw-bold text-dark">{{ number_format($totalProducts) }}</span>
                <span class="text-secondary small">in catalog</span>
            </div>
        </div>
    </div>

    <!-- Low Stock Warning -->
    <div class="col-6 col-md-3">
        <div class="stat-card py-3 border-{{ $lowStockProductsCount > 0 ? 'warning' : 'light' }}">
            <div class="stat-title">Low Stock Alerts</div>
            <div class="d-flex align-items-baseline gap-2">
                <span class="fs-3 fw-bold text-warning">{{ $lowStockProductsCount }}</span>
                <span class="text-muted small">items need reorder</span>
            </div>
        </div>
    </div>

    <!-- Customer Debts -->
    <div class="col-6 col-md-3">
        <div class="stat-card py-3">
            <div class="stat-title">Customer Debts</div>
            <div class="d-flex align-items-baseline gap-2">
                <span class="fs-4 fw-bold text-dark">{{ number_format($customerOutstandingDebts, 2) }}</span>
                <span class="etb-badge">ETB</span>
            </div>
        </div>
    </div>

    <!-- Supplier Debts -->
    <div class="col-6 col-md-3">
        <div class="stat-card py-3">
            <div class="stat-title">Supplier Balances</div>
            <div class="d-flex align-items-baseline gap-2">
                <span class="fs-4 fw-bold text-dark">{{ number_format($supplierOutstandingDebts, 2) }}</span>
                <span class="etb-badge">ETB</span>
            </div>
        </div>
    </div>
</div>

<!-- Today's Payment Method Channels -->
<div class="content-card mb-4">
    <div class="content-card-header">
        <h5 class="content-card-title">
            <i class="bi bi-credit-card-2-front text-primary"></i>
            <span>Today's Sales Breakdown by Payment Channel</span>
        </h5>
        <span class="badge bg-light text-dark border">Addis Ababa Counter</span>
    </div>
    <div class="content-card-body p-3">
        <div class="row g-3 text-center">
            <div class="col-6 col-md-3 border-end">
                <div class="text-secondary small fw-semibold text-uppercase mb-1"><i class="bi bi-cash-coin text-success me-1"></i> Cash</div>
                <div class="fs-4 fw-bold text-dark">ETB {{ number_format($todayCashSales, 2) }}</div>
            </div>
            <div class="col-6 col-md-3 border-end">
                <div class="text-secondary small fw-semibold text-uppercase mb-1"><i class="bi bi-phone text-info me-1"></i> Telebirr</div>
                <div class="fs-4 fw-bold text-dark">ETB {{ number_format($todayTelebirrSales, 2) }}</div>
            </div>
            <div class="col-6 col-md-3 border-end">
                <div class="text-secondary small fw-semibold text-uppercase mb-1"><i class="bi bi-bank text-primary me-1"></i> Bank Transfer (CBE, etc.)</div>
                <div class="fs-4 fw-bold text-dark">ETB {{ number_format($todayBankSales, 2) }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-secondary small fw-semibold text-uppercase mb-1"><i class="bi bi-person-exclamation text-danger me-1"></i> Credit (Debt)</div>
                <div class="fs-4 fw-bold text-dark">ETB {{ number_format($todayCreditSales, 2) }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Analytics & Low Stock Row -->
<div class="row g-4 mb-4">
    <!-- Sales & Profit Chart (7 Days) -->
    <div class="col-12 col-lg-8">
        <div class="content-card h-100 mb-0">
            <div class="content-card-header">
                <h5 class="content-card-title">
                    <i class="bi bi-bar-chart-line text-primary"></i>
                    <span>7-Day Sales & Profit Performance</span>
                </h5>
                <span class="badge bg-light text-dark border">Daily Trend</span>
            </div>
            <div class="content-card-body">
                <div style="height: 310px; position: relative;">
                    <canvas id="salesTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Low-Stock Alerts List -->
    <div class="col-12 col-lg-4">
        <div class="content-card h-100 mb-0">
            <div class="content-card-header">
                <h5 class="content-card-title text-warning">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>Low Stock Attention</span>
                </h5>
                <a href="{{ route('products.index', ['filter' => 'low_stock']) }}" class="small fw-semibold text-decoration-none">View All</a>
            </div>
            <div class="content-card-body p-0">
                @if($lowStockProducts->count() > 0)
                <div class="list-group list-group-flush">
                    @foreach($lowStockProducts as $prod)
                    <div class="list-group-item d-flex justify-content-between align-items-center py-3 px-3">
                        <div>
                            <div class="fw-bold text-dark">{{ $prod->name }}</div>
                            <small class="text-muted">{{ $prod->category->name ?? 'General' }} &middot; Min: {{ rtrim(rtrim(number_format($prod->min_stock, 2), '0'), '.') }} {{ $prod->unit->symbol ?? '' }}</small>
                        </div>
                        <div class="text-end">
                            <span class="badge {{ $prod->stock_quantity <= 0 ? 'bg-danger' : 'bg-warning text-dark' }} px-2 py-1">
                                {{ rtrim(rtrim(number_format($prod->stock_quantity, 2), '0'), '.') }} {{ $prod->unit->symbol ?? '' }}
                            </span>
                            <div class="small text-muted mt-1">ETB {{ number_format($prod->selling_price, 2) }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="p-4 text-center text-muted">
                    <i class="bi bi-check-circle text-success fs-1 mb-2 d-block"></i>
                    <p class="mb-0">All products have healthy inventory levels.</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Recent Transactions and Recent Purchases -->
<div class="row g-4">
    <!-- Recent Sales Table -->
    <div class="col-12 col-lg-7">
        <div class="content-card mb-0">
            <div class="content-card-header">
                <h5 class="content-card-title">
                    <i class="bi bi-clock-history text-primary"></i>
                    <span>Recent Sales Transactions</span>
                </h5>
                <a href="{{ route('sales.index') }}" class="small fw-semibold text-decoration-none">View Full History</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-3">Invoice #</th>
                            <th>Cashier</th>
                            <th>Total</th>
                            <th>Method</th>
                            <th>Time</th>
                            <th class="pe-3 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentSales as $sale)
                        <tr>
                            <td class="ps-3 fw-bold text-dark font-monospace">{{ $sale->invoice_number }}</td>
                            <td><small>{{ $sale->user->name ?? 'Cashier' }}</small></td>
                            <td class="fw-semibold">ETB {{ number_format($sale->grand_total, 2) }}</td>
                            <td>
                                <span class="badge {{ $sale->payment_method === 'cash' ? 'bg-success' : ($sale->payment_method === 'telebirr' ? 'bg-info text-dark' : 'bg-secondary') }} text-uppercase">
                                    {{ $sale->payment_method }}
                                </span>
                            </td>
                            <td><small class="text-muted">{{ $sale->created_at->format('h:i A') }}</small></td>
                            <td class="pe-3 text-end">
                                <a href="{{ route('sales.show', $sale->id) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" title="View details and print receipt">
                                    <i class="bi bi-receipt"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="bi bi-cart-x fs-3 d-block text-secondary mb-1"></i>
                                No sales transactions recorded today yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Purchases Table -->
    <div class="col-12 col-lg-5">
        <div class="content-card mb-0">
            <div class="content-card-header">
                <h5 class="content-card-title">
                    <i class="bi bi-truck text-secondary"></i>
                    <span>Recent Supplier Purchases</span>
                </h5>
                <a href="{{ route('purchases.index') }}" class="small fw-semibold text-decoration-none">View Purchases</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-3">Supplier</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="pe-3 text-end">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentPurchases as $purchase)
                        <tr>
                            <td class="ps-3 fw-semibold text-dark">{{ $purchase->supplier->name ?? 'Unknown Supplier' }}</td>
                            <td>ETB {{ number_format($purchase->total_amount, 2) }}</td>
                            <td>
                                <span class="badge {{ $purchase->payment_status === 'paid' ? 'badge-soft-success' : 'badge-soft-warning' }}">
                                    {{ ucfirst($purchase->payment_status) }}
                                </span>
                            </td>
                            <td class="pe-3 text-end text-muted small">{{ $purchase->purchase_date->format('M d') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                No purchases recorded recently.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('salesTrendChart');
        if (!ctx) return;

        const chartDates = @json($chartDates);
        const chartSalesData = @json($chartSalesData);
        const chartProfitData = @json($chartProfitData);

        function getThemeConfig(theme) {
            const isDark = theme === 'dark';
            return {
                gridColor: isDark ? 'rgba(31, 47, 74, 0.7)' : '#e2e8f0',
                textColor: isDark ? '#94a3b8' : '#64748b',
                salesBg: isDark ? 'rgba(56, 189, 248, 0.85)' : 'rgba(14, 116, 144, 0.85)',
                salesBorder: isDark ? '#38bdf8' : '#0e7490',
                profitBg: 'rgba(245, 158, 11, 0.85)',
                profitBorder: '#f59e0b'
            };
        }

        const initialTheme = document.documentElement.getAttribute('data-theme') || 'light';
        let cfg = getThemeConfig(initialTheme);

        const salesChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartDates,
                datasets: [
                    {
                        label: 'Total Sales (ETB)',
                        data: chartSalesData,
                        backgroundColor: cfg.salesBg,
                        borderColor: cfg.salesBorder,
                        borderRadius: 6,
                        borderWidth: 1,
                        barPercentage: 0.65,
                    },
                    {
                        label: 'Net Result (ETB)',
                        data: chartProfitData,
                        backgroundColor: cfg.profitBg,
                        borderColor: cfg.profitBorder,
                        borderRadius: 6,
                        borderWidth: 1,
                        barPercentage: 0.65,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: { family: 'system-ui', size: 12 },
                            color: cfg.textColor,
                            usePointStyle: true,
                            boxWidth: 8
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += 'ETB ' + context.parsed.y.toLocaleString('en-US', { minimumFractionDigits: 2 });
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: cfg.textColor,
                            callback: function(value) {
                                return 'ETB ' + value.toLocaleString();
                            }
                        },
                        grid: {
                            color: cfg.gridColor
                        }
                    },
                    x: {
                        ticks: {
                            color: cfg.textColor
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        window.addEventListener('themeChanged', function(e) {
            const nextTheme = e.detail.theme;
            const newCfg = getThemeConfig(nextTheme);

            salesChart.data.datasets[0].backgroundColor = newCfg.salesBg;
            salesChart.data.datasets[0].borderColor = newCfg.salesBorder;
            salesChart.options.plugins.legend.labels.color = newCfg.textColor;
            salesChart.options.scales.y.ticks.color = newCfg.textColor;
            salesChart.options.scales.y.grid.color = newCfg.gridColor;
            salesChart.options.scales.x.ticks.color = newCfg.textColor;
            salesChart.update();
        });
    });
</script>
@endpush
