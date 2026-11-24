@extends('layouts.app')

@section('title', 'Customers & Credit Management')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Customers & Credit Accounts</h3>
        <p class="text-secondary small mb-0">Manage customer accounts, track credit balances, and record debt repayments.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#newCustomerModal">
            <i class="bi bi-person-plus"></i>
            <span>Register Customer</span>
        </button>
    </div>
</div>

<!-- Receivable Metric Banner -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-4">
        <div class="metric-card border-start border-4 border-warning">
            <div class="metric-card-header">
                <span class="metric-card-label">Total Accounts Receivable (Customer Debt)</span>
                <div class="metric-card-icon text-warning bg-warning bg-opacity-10">
                    <i class="bi bi-person-lines-fill"></i>
                </div>
            </div>
            <div class="metric-card-value text-warning">
                ETB {{ number_format($totalReceivable, 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                Total outstanding credit balance owed by customers
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="content-card mb-4">
    <div class="p-3">
        <form method="GET" action="{{ route('customers.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small text-secondary mb-1">Search Customers</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search by customer name, phone, or neighborhood...">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-secondary mb-1">Debt Status</label>
                <select name="has_debt" class="form-select form-select-sm">
                    <option value="">All Customers</option>
                    <option value="yes" {{ request('has_debt') == 'yes' ? 'selected' : '' }}>Has Outstanding Debt</option>
                    <option value="no" {{ request('has_debt') == 'no' ? 'selected' : '' }}>Zero Balance (Settled)</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-fill">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <a href="{{ route('customers.index') }}" class="btn btn-sm btn-light border text-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Customers Table -->
<div class="content-card">
    <div class="content-card-header d-flex justify-content-between align-items-center">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-people text-primary"></i>
            <span>Customer Accounts Directory</span>
        </h5>
        <span class="badge bg-light text-dark border">{{ $customers->total() }} Total</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Customer Name</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th class="text-end">Credit Limit</th>
                    <th class="text-end">Outstanding Debt</th>
                    <th class="text-center">Status</th>
                    <th class="pe-3 text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $c)
                <tr>
                    <td class="ps-3 fw-bold text-dark">
                        <a href="{{ route('customers.show', $c) }}" class="text-primary text-decoration-none">
                            {{ $c->name }}
                        </a>
                    </td>
                    <td class="font-monospace small">{{ $c->phone ?? '—' }}</td>
                    <td class="text-secondary small">{{ Str::limit($c->address ?? '—', 25) }}</td>
                    <td class="text-end text-secondary">
                        {{ $c->credit_limit > 0 ? 'ETB ' . number_format($c->credit_limit, 2) : 'No Limit' }}
                    </td>
                    <td class="text-end">
                        @if($c->current_debt > 0)
                            <span class="badge badge-soft-warning fs-6 fw-bold">
                                ETB {{ number_format($c->current_debt, 2) }}
                            </span>
                        @else
                            <span class="badge badge-soft-success">ETB 0.00</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge {{ $c->is_active ? 'badge-soft-success' : 'badge-soft-danger' }}">
                            {{ $c->is_active ? 'Active' : 'Suspended' }}
                        </span>
                    </td>
                    <td class="pe-3 text-end">
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('customers.show', $c) }}" class="btn btn-light border" title="View Statement">
                                <i class="bi bi-file-text"></i> Statement
                            </a>
                            @if($c->current_debt > 0)
                            <button type="button" class="btn btn-success text-white" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#payCustomerModal-{{ $c->id }}" 
                                    title="Receive Debt Repayment">
                                <i class="bi bi-cash-coin me-1"></i> Repay
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>

                @if($c->current_debt > 0)
                <!-- Repay Debt Modal -->
                <div class="modal fade" id="payCustomerModal-{{ $c->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('customers.payments.store', $c) }}" method="POST">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title fs-6 fw-bold">Receive Repayment: {{ $c->name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body text-start">
                                    <div class="alert alert-warning py-2 small mb-3">
                                        Current Outstanding Debt: <strong>ETB {{ number_format($c->current_debt, 2) }}</strong>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Amount Received (ETB) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0.01" max="{{ $c->current_debt }}" name="amount" 
                                               class="form-control fw-bold text-success fs-5" value="{{ $c->current_debt }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Payment Method <span class="text-danger">*</span></label>
                                        <select name="payment_method" class="form-select" required>
                                            <option value="cash">Cash</option>
                                            <option value="telebirr">Telebirr</option>
                                            <option value="bank">Bank Transfer (CBE / Awash)</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                        <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Reference # (Optional)</label>
                                        <input type="text" name="reference_number" class="form-control" placeholder="e.g. Telebirr TXN # or Manual Voucher #">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Notes (Optional)</label>
                                        <input type="text" name="notes" class="form-control" placeholder="e.g. Cleared grocery debt for this month">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="bi bi-printer me-1"></i> Receive & Generate Voucher
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endif

                @empty
                <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                        No customers registered yet. Click <strong>"Register Customer"</strong> to create a customer account.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($customers->hasPages())
    <div class="p-3 border-top d-flex justify-content-center">
        {{ $customers->links() }}
    </div>
    @endif
</div>

<!-- Modal: New Customer -->
<div class="modal fade" id="newCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('customers.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold">Register New Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Customer Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Ato Bekele Tadesse" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="e.g. 0912345678">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Neighborhood / Address</label>
                        <input type="text" name="address" class="form-control" placeholder="e.g. Bole Subcity, Woreda 03, House 124">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Credit Limit (ETB)</label>
                        <div class="input-group">
                            <span class="input-group-text small">ETB</span>
                            <input type="number" step="0.01" min="0" name="credit_limit" class="form-control" placeholder="0.00 for no restriction or trusted neighbor" value="0.00">
                        </div>
                        <small class="text-muted" style="font-size: 0.75rem;">Leave 0.00 if you do not want to set an automatic ceiling.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Notes (Optional)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Customer notes, guarantor, workplace..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Save Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
