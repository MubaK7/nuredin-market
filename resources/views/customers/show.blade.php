@extends('layouts.app')

@section('title', 'Customer Statement: ' . $customer->name)

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h3 class="fw-bold mb-0">{{ $customer->name }}</h3>
            @if($customer->current_debt > 0)
                <span class="badge badge-soft-warning fs-6">Debt: ETB {{ number_format($customer->current_debt, 2) }}</span>
            @else
                <span class="badge badge-soft-success">Zero Balance</span>
            @endif
            <span class="badge {{ $customer->is_active ? 'badge-soft-success' : 'badge-soft-danger' }}">
                {{ $customer->is_active ? 'Active' : 'Suspended' }}
            </span>
        </div>
        <p class="text-secondary small mb-0">Customer Account Statement, Credit Sales & Repayment Vouchers</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Customers
        </a>
        <button type="button" class="btn btn-light border btn-sm" data-bs-toggle="modal" data-bs-target="#editCustomerModal">
            <i class="bi bi-pencil me-1"></i> Edit Info
        </button>
        @if($customer->current_debt > 0)
        <button type="button" class="btn btn-success btn-sm text-white" data-bs-toggle="modal" data-bs-target="#repayModal">
            <i class="bi bi-cash-coin me-1"></i> Receive Repayment
        </button>
        @endif
        <button onclick="window.print()" class="btn btn-light border btn-sm">
            <i class="bi bi-printer me-1"></i> Print Statement
        </button>
    </div>
</div>

<!-- Customer Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="metric-card border-start border-4 {{ $customer->current_debt > 0 ? 'border-warning' : 'border-success' }}">
            <div class="metric-card-header">
                <span class="metric-card-label">Current Debt Balance</span>
                <div class="metric-card-icon {{ $customer->current_debt > 0 ? 'text-warning bg-warning bg-opacity-10' : 'text-success bg-success bg-opacity-10' }}">
                    <i class="bi bi-credit-card-2-front"></i>
                </div>
            </div>
            <div class="metric-card-value {{ $customer->current_debt > 0 ? 'text-warning' : 'text-success' }}">
                ETB {{ number_format($customer->current_debt, 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                Outstanding balance owed by customer
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="metric-card border-start border-4 border-info">
            <div class="metric-card-header">
                <span class="metric-card-label">Credit Ceiling Limit</span>
                <div class="metric-card-icon text-info bg-info bg-opacity-10">
                    <i class="bi bi-shield-check"></i>
                </div>
            </div>
            <div class="metric-card-value text-dark">
                {{ $customer->credit_limit > 0 ? 'ETB ' . number_format($customer->credit_limit, 2) : 'No Limit' }}
            </div>
            <div class="metric-card-footer text-secondary">
                @if($customer->credit_limit > 0)
                    Available: ETB {{ number_format(max(0, $customer->credit_limit - $customer->current_debt), 2) }}
                @else
                    Unlimited credit authorized
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="metric-card border-start border-4 border-primary">
            <div class="metric-card-header">
                <span class="metric-card-label">Total Purchases Incurred</span>
                <div class="metric-card-icon text-primary bg-primary bg-opacity-10">
                    <i class="bi bi-cart3"></i>
                </div>
            </div>
            <div class="metric-card-value text-dark">
                ETB {{ number_format($customer->sales->sum('grand_total'), 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                {{ $customer->sales->count() }} sales transactions
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="metric-card border-start border-4 border-success">
            <div class="metric-card-header">
                <span class="metric-card-label">Total Debt Repaid</span>
                <div class="metric-card-icon text-success bg-success bg-opacity-10">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
            <div class="metric-card-value text-success">
                ETB {{ number_format($customer->payments->sum('amount'), 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                {{ $customer->payments->count() }} repayment vouchers
            </div>
        </div>
    </div>
</div>

<!-- Tabs: Sales vs Repayment Vouchers -->
<div class="content-card">
    <div class="content-card-header p-0 border-bottom">
        <ul class="nav nav-tabs border-0 px-3 pt-2" id="customerTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-semibold" id="sales-tab" data-bs-toggle="tab" data-bs-target="#sales-pane" type="button" role="tab">
                    <i class="bi bi-receipt me-1"></i> Sales & Credit Transactions ({{ $customer->sales->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="payments-tab" data-bs-toggle="tab" data-bs-target="#payments-pane" type="button" role="tab">
                    <i class="bi bi-wallet me-1"></i> Repayment Vouchers ({{ $customer->payments->count() }})
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content" id="customerTabContent">
        <!-- Sales Pane -->
        <div class="tab-pane fade show active" id="sales-pane" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-3">Invoice #</th>
                            <th>Date & Time</th>
                            <th class="text-end">Total Amount</th>
                            <th class="text-end">Paid Amount</th>
                            <th class="text-end">Credit Balance</th>
                            <th class="text-center">Status</th>
                            <th class="pe-3 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customer->sales as $sale)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold">
                                <a href="{{ route('sales.show', $sale) }}" class="text-primary text-decoration-none">
                                    {{ $sale->invoice_number }}
                                </a>
                            </td>
                            <td class="small text-secondary">{{ $sale->created_at->format('M d, Y h:i A') }}</td>
                            <td class="text-end fw-bold text-dark">ETB {{ number_format($sale->grand_total, 2) }}</td>
                            <td class="text-end text-success">ETB {{ number_format($sale->paid_amount, 2) }}</td>
                            <td class="text-end {{ ($sale->grand_total - $sale->paid_amount) > 0 ? 'text-warning fw-bold' : 'text-muted' }}">
                                ETB {{ number_format(max(0, $sale->grand_total - $sale->paid_amount), 2) }}
                            </td>
                            <td class="text-center">
                                @if($sale->payment_status === 'paid')
                                    <span class="badge badge-soft-success">Paid</span>
                                @elseif($sale->payment_status === 'partial')
                                    <span class="badge badge-soft-warning">Partial</span>
                                @else
                                    <span class="badge badge-soft-danger">Credit/Unpaid</span>
                                @endif
                            </td>
                            <td class="pe-3 text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('sales.show', $sale) }}" class="btn btn-light border py-1 px-2" title="View Sale">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('sales.receipt', $sale) }}" class="btn btn-light border py-1 px-2" title="Print Receipt">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                No sales transactions recorded for this customer.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payments Pane -->
        <div class="tab-pane fade" id="payments-pane" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-3">Payment Date</th>
                            <th>Voucher Reference #</th>
                            <th>Method</th>
                            <th class="text-end">Amount Repaid</th>
                            <th>Received By</th>
                            <th>Notes</th>
                            <th class="pe-3 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customer->payments as $pay)
                        <tr>
                            <td class="ps-3 small text-secondary">{{ $pay->payment_date->format('M d, Y') }}</td>
                            <td class="font-monospace small fw-bold">{{ $pay->reference_number }}</td>
                            <td><span class="badge bg-light text-dark border">{{ ucfirst($pay->payment_method) }}</span></td>
                            <td class="text-end fw-bold text-success fs-6">ETB {{ number_format($pay->amount, 2) }}</td>
                            <td class="small text-secondary">{{ $pay->receivedByUser->name ?? 'Cashier' }}</td>
                            <td class="small text-muted">{{ $pay->notes ?? '—' }}</td>
                            <td class="pe-3 text-end">
                                <a href="{{ route('customers.payments.receipt', $pay) }}" class="btn btn-sm btn-light border py-1 px-2">
                                    <i class="bi bi-printer me-1"></i> Voucher
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                No debt repayments recorded yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Repay Debt -->
@if($customer->current_debt > 0)
<div class="modal fade" id="repayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('customers.payments.store', $customer) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold">Receive Repayment: {{ $customer->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning py-2 small mb-3">
                        Total Outstanding Debt: <strong>ETB {{ number_format($customer->current_debt, 2) }}</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Amount Received (ETB) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" max="{{ $customer->current_debt }}" name="amount" 
                               class="form-control fw-bold text-success fs-5" value="{{ $customer->current_debt }}" required>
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
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Settled grocery debt">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success">
                        <i class="bi bi-printer me-1"></i> Receive & Print Voucher
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Modal: Edit Customer -->
<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('customers.update', $customer) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold">Edit Customer: {{ $customer->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Customer Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ $customer->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" value="{{ $customer->phone }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Neighborhood / Address</label>
                        <input type="text" name="address" class="form-control" value="{{ $customer->address }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Credit Limit (ETB)</label>
                        <input type="number" step="0.01" min="0" name="credit_limit" class="form-control" value="{{ $customer->credit_limit }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Account Status</label>
                        <select name="is_active" class="form-select">
                            <option value="1" {{ $customer->is_active ? 'selected' : '' }}>Active (Can Purchase on Credit)</option>
                            <option value="0" {{ !$customer->is_active ? 'selected' : '' }}>Suspended (No Credit Allowed)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2">{{ $customer->notes }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
