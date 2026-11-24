<div id="sidebar-wrapper" class="d-flex flex-column">
    <div class="sidebar-brand">
        <i class="bi bi-shop text-warning fs-4"></i>
        <div>
            <div class="lh-1">Nuredin Market</div>
            <small class="text-muted fw-normal" style="font-size: 0.7rem;">Addis Ababa, Ethiopia</small>
        </div>
        <span class="brand-badge ms-auto">{{ strtoupper(auth()->user()->role) }}</span>
    </div>

    <div class="sidebar-nav flex-grow-1 overflow-auto">
        @if(auth()->user()->isOwner())
        <div class="sidebar-heading">Management</div>
        <a href="{{ route('dashboard') }}" class="nav-link-custom {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>
        @endif

        <div class="sidebar-heading">Sales & Counter</div>
        <a href="{{ route('pos.index') }}" class="nav-link-custom {{ request()->routeIs('pos.*') ? 'active' : '' }}">
            <i class="bi bi-cart4 text-warning"></i>
            <span class="fw-bold">Point of Sale (POS)</span>
        </a>
        <a href="{{ route('sales.index') }}" class="nav-link-custom {{ request()->routeIs('sales.*') ? 'active' : '' }}">
            <i class="bi bi-receipt"></i>
            <span>Sales History</span>
        </a>

        @if(auth()->user()->isOwner())
        <div class="sidebar-heading">Inventory & Catalog</div>
        <a href="{{ route('products.index') }}" class="nav-link-custom {{ request()->routeIs('products.*') ? 'active' : '' }}">
            <i class="bi bi-box-seam"></i>
            <span>Products</span>
        </a>
        <a href="{{ route('categories.index') }}" class="nav-link-custom {{ request()->routeIs('categories.*') ? 'active' : '' }}">
            <i class="bi bi-tags"></i>
            <span>Categories & Units</span>
        </a>
        <a href="{{ route('inventory.index') }}" class="nav-link-custom {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
            <i class="bi bi-arrow-left-right"></i>
            <span>Stock Movements</span>
        </a>
        <a href="{{ route('products.import.show') }}" class="nav-link-custom {{ request()->routeIs('products.import.*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-spreadsheet text-success"></i>
            <span>Excel Product Import</span>
        </a>

        <div class="sidebar-heading">Purchasing & Suppliers</div>
        <a href="{{ route('purchases.index') }}" class="nav-link-custom {{ request()->routeIs('purchases.*') ? 'active' : '' }}">
            <i class="bi bi-bag-check"></i>
            <span>Purchases</span>
        </a>
        <a href="{{ route('suppliers.index') }}" class="nav-link-custom {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
            <i class="bi bi-truck"></i>
            <span>Suppliers & Debts</span>
        </a>

        <div class="sidebar-heading">Customers & Finance</div>
        <a href="{{ route('customers.index') }}" class="nav-link-custom {{ request()->routeIs('customers.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i>
            <span>Customers & Credit</span>
        </a>
        <a href="{{ route('expenses.index') }}" class="nav-link-custom {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
            <i class="bi bi-wallet2"></i>
            <span>Daily Expenses</span>
        </a>
        <a href="{{ route('reports.index') }}" class="nav-link-custom {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <i class="bi bi-graph-up"></i>
            <span>Financial Reports</span>
        </a>
        @endif

        <div class="sidebar-heading">Daily Operations</div>
        <a href="{{ route('closings.index') }}" class="nav-link-custom {{ request()->routeIs('closings.*') ? 'active' : '' }}">
            <i class="bi bi-calendar2-check"></i>
            <span>Daily Cash Closing</span>
        </a>

        @if(auth()->user()->isOwner())
        <div class="sidebar-heading">Administration</div>
        <a href="{{ route('employees.index') }}" class="nav-link-custom {{ request()->routeIs('employees.*') ? 'active' : '' }}">
            <i class="bi bi-person-badge"></i>
            <span>Employees</span>
        </a>
        <a href="{{ route('audit-logs.index') }}" class="nav-link-custom {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
            <i class="bi bi-shield-check"></i>
            <span>Audit Logs</span>
        </a>
        <a href="{{ route('settings.index') }}" class="nav-link-custom {{ request()->routeIs('settings.*') ? 'active' : '' }}">
            <i class="bi bi-gear"></i>
            <span>System Settings</span>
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
                <small class="text-muted text-capitalize d-block">{{ auth()->user()->role }}</small>
            </div>
        </div>
    </div>
</div>
