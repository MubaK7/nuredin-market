@extends('layouts.app')

@section('title', 'Supplier Statement: ' . $supplier->name)

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h3 class="fw-bold mb-0">{{ $supplier->name }}</h3>
            @if($supplier->current_debt > 0)
                <span class="badge badge-soft-danger fs-6">Payable: ETB {{ number_format($supplier->current_debt, 2) }}</span>
            @else
                <span class="badge badge-soft-success">Account Settled</span>
            @endif
        </div>
        <p class="text-secondary small mb-0">Supplier Statement, Purchases History & Payment Records</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Suppliers
        </a>
        <button type="button" class="btn btn-light border btn-sm" data-bs-toggle="modal" data-bs-target="#editSupplierModal">
            <i class="bi bi-pencil me-1"></i> Edit Info
        </button>
        @if($supplier->current_debt > 0)
        <button type="button" class="btn btn-success btn-sm text-white" data-bs-toggle="modal" data-bs-target="#paySupplierModal">
            <i class="bi bi-cash-coin me-1"></i> Record Debt Payment
        </button>
        @endif
        <button onclick="window.print()" class="btn btn-light border btn-sm">
            <i class="bi bi-printer me-1"></i> Print Statement
        </button>
    </div>
</div>

<!-- Supplier Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="metric-card border-start border-4 {{ $supplier->current_debt > 0 ? 'border-danger' : 'border-success' }}">
            <div class="metric-card-header">
                <span class="metric-card-label">Outstanding Payable</span>
                <div class="metric-card-icon {{ $supplier->current_debt > 0 ? 'text-danger bg-danger bg-opacity-10' : 'text-success bg-success bg-opacity-10' }}">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
            <div class="metric-card-value {{ $supplier->current_debt > 0 ? 'text-danger' : 'text-success' }}">
                ETB {{ number_format($supplier->current_debt, 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                Current unpaid balance owed to this supplier
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card border-start border-4 border-primary">
            <div class="metric-card-header">
                <span class="metric-card-label">Total Purchases Incurred</span>
                <div class="metric-card-icon text-primary bg-primary bg-opacity-10">
                    <i class="bi bi-cart-check"></i>
                </div>
            </div>
            <div class="metric-card-value text-dark">
                ETB {{ number_format($supplier->purchases->sum('total_amount'), 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                {{ $supplier->purchases->count() }} purchase orders recorded
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card border-start border-4 border-success">
            <div class="metric-card-header">
                <span class="metric-card-label">Total Payments Made</span>
                <div class="metric-card-icon text-success bg-success bg-opacity-10">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
            <div class="metric-card-value text-success">
                ETB {{ number_format($supplier->payments->sum('amount'), 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                {{ $supplier->payments->count() }} payment vouchers recorded
            </div>
        </div>
    </div>
</div>

<!-- Tabs: Purchases vs Payments -->
<div class="content-card">
    <div class="content-card-header p-0 border-bottom">
        <ul class="nav nav-tabs border-0 px-3 pt-2" id="supplierTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-semibold" id="purchases-tab" data-bs-toggle="tab" data-bs-target="#purchases-pane" type="button" role="tab">
                    <i class="bi bi-receipt me-1"></i> Purchase Orders ({{ $supplier->purchases->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="payments-tab" data-bs-toggle="tab" data-bs-target="#payments-pane" type="button" role="tab">
                    <i class="bi bi-cash-stack me-1"></i> Payment Vouchers ({{ $supplier->payments->count() }})
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content" id="supplierTabContent">
        <!-- Purchases Pane -->
        <div class="tab-pane fade show active" id="purchases-pane" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-3">PO Reference</th>
                            <th>Date</th>
                            <th class="text-end">Total Amount</th>
                            <th class="text-end">Paid Amount</th>
                            <th class="text-end">Balance Due</th>
                            <th class="text-center">Status</th>
                            <th class="pe-3 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($supplier->purchases as $p)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold">
                                <a href="{{ route('purchases.show', $p) }}" class="text-primary text-decoration-none">
                                    {{ $p->reference_number }}
                                </a>
                            </td>
                            <td class="small text-secondary">{{ $p->purchase_date->format('M d, Y') }}</td>
                            <td class="text-end fw-bold text-dark">ETB {{ number_format($p->total_amount, 2) }}</td>
                            <td class="text-end text-success">ETB {{ number_format($p->paid_amount, 2) }}</td>
                            <td class="text-end {{ $p->due_amount > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                                ETB {{ number_format($p->due_amount, 2) }}
                            </td>
                            <td class="text-center">
                                @if($p->payment_status === 'paid')
                                    <span class="badge badge-soft-success">Paid</span>
                                @elseif($p->payment_status === 'partial')
                                    <span class="badge badge-soft-warning">Partial</span>
                                @else
                                    <span class="badge badge-soft-danger">Unpaid</span>
                                @endif
                            </td>
                            <td class="pe-3 text-end">
                                <a href="{{ route('purchases.show', $p) }}" class="btn btn-sm btn-light border py-1 px-2">
                                    <i class="bi bi-eye"></i> View
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                No purchases recorded with this supplier yet.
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
                            <th>Reference #</th>
                            <th>Method</th>
                            <th class="text-end">Amount Paid</th>
                            <th>Recorded By</th>
                            <th class="pe-3">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($supplier->payments as $pay)
                        <tr>
                            <td class="ps-3 small text-secondary">{{ $pay->payment_date->format('M d, Y') }}</td>
                            <td class="font-monospace small fw-bold">{{ $pay->reference_number ?? 'N/A' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ ucfirst($pay->payment_method) }}</span></td>
                            <td class="text-end fw-bold text-success fs-6">ETB {{ number_format($pay->amount, 2) }}</td>
                            <td class="small text-secondary">{{ $pay->paidByUser->name ?? 'Owner' }}</td>
                            <td class="pe-3 small text-muted">{{ $pay->notes ?? '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                No debt payments recorded yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Pay Supplier -->
@if($supplier->current_debt > 0)
<div class="modal fade" id="paySupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('suppliers.payments.store', $supplier) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold">Record Payment to {{ $supplier->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning py-2 small mb-3">
                        Total Payable: <strong>ETB {{ number_format($supplier->current_debt, 2) }}</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Payment Amount (ETB) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" max="{{ $supplier->current_debt }}" name="amount" 
                               class="form-control fw-bold text-success fs-5" value="{{ $supplier->current_debt }}" required>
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
                        <input type="text" name="reference_number" class="form-control" placeholder="e.g. CBE-TXN-12938">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Notes (Optional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Cleared pending invoice">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success">Record Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Modal: Edit Supplier -->
<div class="modal fade" id="editSupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('suppliers.update', $supplier) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold">Edit Supplier Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Supplier Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ $supplier->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Contact Person</label>
                        <input type="text" name="contact_person" class="form-control" value="{{ $supplier->contact_person }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" value="{{ $supplier->phone }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Address / Location</label>
                        <input type="text" name="address" class="form-control" value="{{ $supplier->address }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2">{{ $supplier->notes }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Update Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
