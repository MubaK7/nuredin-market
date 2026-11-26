<div id="sidebar-wrapper" class="d-flex flex-column">
    <div class="sidebar-brand">
        <i class="bi bi-shop text-warning fs-4"></i>
        <div>
            <div class="lh-1">{{ __('app.auth.market_name') }}</div>
            <small class="text-muted fw-normal" style="font-size: 0.7rem;">{{ __('app.common.addis_ababa') }}, Ethiopia</small>
        </div>
        <span class="brand-badge ms-auto">{{ strtoupper(auth()->user()->role) }}</span>
    </div>

    <div class="sidebar-nav flex-grow-1 overflow-auto">
        @if(auth()->user()->isOwner())
        <div class="sidebar-heading">{{ __('app.nav.management') }}</div>
        <a href="{{ route('dashboard') }}" class="nav-link-custom {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i>
            <span>{{ __('app.nav.dashboard') }}</span>
        </a>
        @endif

        <div class="sidebar-heading">{{ __('app.nav.sales_counter') }}</div>
        <a href="{{ route('pos.index') }}" class="nav-link-custom {{ request()->routeIs('pos.*') ? 'active' : '' }}">
            <i class="bi bi-cart4 text-warning"></i>
            <span class="fw-bold">{{ __('app.nav.pos') }}</span>
        </a>
        <a href="{{ route('sales.index') }}" class="nav-link-custom {{ request()->routeIs('sales.*') ? 'active' : '' }}">
            <i class="bi bi-receipt"></i>
            <span>{{ __('app.nav.sales_history') }}</span>
        </a>

        @if(auth()->user()->isOwner())
        <div class="sidebar-heading">{{ __('app.nav.catalog') }}</div>
        <a href="{{ route('products.index') }}" class="nav-link-custom {{ request()->routeIs('products.*') ? 'active' : '' }}">
            <i class="bi bi-box-seam"></i>
            <span>{{ __('app.nav.products') }}</span>
        </a>
        <a href="{{ route('categories.index') }}" class="nav-link-custom {{ request()->routeIs('categories.*') ? 'active' : '' }}">
            <i class="bi bi-tags"></i>
            <span>{{ __('app.nav.categories_units') }}</span>
        </a>
        <a href="{{ route('inventory.index') }}" class="nav-link-custom {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
            <i class="bi bi-arrow-left-right"></i>
            <span>{{ __('app.nav.stock_movements') }}</span>
        </a>
        <a href="{{ route('products.import.show') }}" class="nav-link-custom {{ request()->routeIs('products.import.*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-spreadsheet text-success"></i>
            <span>{{ __('app.nav.excel_import') }}</span>
        </a>

        <div class="sidebar-heading">{{ __('app.nav.purchasing') }}</div>
        <a href="{{ route('purchases.index') }}" class="nav-link-custom {{ request()->routeIs('purchases.*') ? 'active' : '' }}">
            <i class="bi bi-bag-check"></i>
            <span>{{ __('app.nav.purchases') }}</span>
        </a>
        <a href="{{ route('suppliers.index') }}" class="nav-link-custom {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
            <i class="bi bi-truck"></i>
            <span>{{ __('app.nav.suppliers_debts') }}</span>
        </a>

        <div class="sidebar-heading">{{ __('app.nav.finance') }}</div>
        <a href="{{ route('customers.index') }}" class="nav-link-custom {{ request()->routeIs('customers.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i>
            <span>{{ __('app.nav.customers_credit') }}</span>
        </a>
        <a href="{{ route('expenses.index') }}" class="nav-link-custom {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
            <i class="bi bi-wallet2"></i>
            <span>{{ __('app.nav.daily_expenses') }}</span>
        </a>
        <a href="{{ route('reports.index') }}" class="nav-link-custom {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <i class="bi bi-graph-up"></i>
            <span>{{ __('app.nav.financial_reports') }}</span>
        </a>
        @endif

        <div class="sidebar-heading">{{ __('app.nav.daily_operations') }}</div>
        <a href="{{ route('closings.index') }}" class="nav-link-custom {{ request()->routeIs('closings.*') ? 'active' : '' }}">
            <i class="bi bi-calendar2-check"></i>
            <span>{{ __('app.nav.daily_closing') }}</span>
        </a>

        @if(auth()->user()->isOwner())
        <div class="sidebar-heading">{{ __('app.nav.admin') }}</div>
        <a href="{{ route('employees.index') }}" class="nav-link-custom {{ request()->routeIs('employees.*') ? 'active' : '' }}">
            <i class="bi bi-person-badge"></i>
            <span>{{ __('app.nav.employees') }}</span>
        </a>
        <a href="{{ route('audit-logs.index') }}" class="nav-link-custom {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
            <i class="bi bi-shield-check"></i>
            <span>{{ __('app.nav.audit_logs') }}</span>
        </a>
        <a href="{{ route('settings.index') }}" class="nav-link-custom {{ request()->routeIs('settings.*') ? 'active' : '' }}">
            <i class="bi bi-gear"></i>
            <span>{{ __('app.nav.settings') }}</span>
        </a>
        @endif
    </div>

    <div class="p-3 border-top border-secondary border-opacity-25 bg-dark bg-opacity-25">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle bg-warning text-dark fw-bold d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <div class="overflow-hidden">
                <div class="text-truncate fw-semibold text-white fs-6">{{ auth()->user()->name }}</div>
                <small class="text-muted text-capitalize d-block">{{ auth()->user()->role == 'owner' ? (app()->getLocale() == 'am' ? 'ባለቤት' : 'Owner') : (app()->getLocale() == 'am' ? 'ገንዘብ ተቀባይ' : 'Cashier') }}</small>
            </div>
        </div>
    </div>
</div>
