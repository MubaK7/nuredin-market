@extends('layouts.app')

@section('title', 'Suppliers & Accounts Payable')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Suppliers & Accounts Payable</h3>
        <p class="text-secondary small mb-0">Manage wholesale distributors, track purchases, and settle outstanding balances.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#newSupplierModal">
            <i class="bi bi-plus-circle"></i>
            <span>Register Supplier</span>
        </button>
        <a href="{{ route('purchases.create') }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-2">
            <i class="bi bi-box-seam"></i>
            <span>New Restock Order</span>
        </a>
    </div>
</div>

<!-- Payable Summary Metric Banner -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-4">
        <div class="metric-card border-start border-4 border-danger">
            <div class="metric-card-header">
                <span class="metric-card-label">Total Accounts Payable (Supplier Debt)</span>
                <div class="metric-card-icon text-danger bg-danger bg-opacity-10">
                    <i class="bi bi-receipt-cutoff"></i>
                </div>
            </div>
            <div class="metric-card-value text-danger">
                ETB {{ number_format($totalPayable, 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                Outstanding balance owed to all wholesale suppliers
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="content-card mb-4">
    <div class="p-3">
        <form method="GET" action="{{ route('suppliers.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small text-secondary mb-1">Search Suppliers</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search by name, contact person, or phone...">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-secondary mb-1">Debt Status</label>
                <select name="has_debt" class="form-select form-select-sm">
                    <option value="">All Suppliers</option>
                    <option value="yes" {{ request('has_debt') == 'yes' ? 'selected' : '' }}>Has Outstanding Debt</option>
                    <option value="no" {{ request('has_debt') == 'no' ? 'selected' : '' }}>Settled / Zero Debt</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-fill">
                    <i class="bi bi-funnel me-1"></i> Search & Filter
                </button>
                <a href="{{ route('suppliers.index') }}" class="btn btn-sm btn-light border text-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Suppliers Table -->
<div class="content-card">
    <div class="content-card-header d-flex justify-content-between align-items-center">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-building text-primary"></i>
            <span>Registered Suppliers Directory</span>
        </h5>
        <span class="badge bg-light text-dark border">{{ $suppliers->total() }} Total</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Supplier Name</th>
                    <th>Contact Person</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th class="text-center">Orders</th>
                    <th class="text-end">Current Balance Owed</th>
                    <th class="pe-3 text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($suppliers as $s)
                <tr>
                    <td class="ps-3 fw-bold text-dark">
                        <a href="{{ route('suppliers.show', $s) }}" class="text-primary text-decoration-none">
                            {{ $s->name }}
                        </a>
                    </td>
                    <td class="text-secondary">{{ $s->contact_person ?? '—' }}</td>
                    <td class="font-monospace small">{{ $s->phone ?? '—' }}</td>
                    <td class="text-secondary small">{{ Str::limit($s->address ?? '—', 30) }}</td>
                    <td class="text-center">
                        <span class="badge bg-light text-dark border">{{ $s->purchases_count }} orders</span>
                    </td>
                    <td class="text-end">
                        @if($s->current_debt > 0)
                            <span class="badge badge-soft-danger fs-6 fw-bold">
                                ETB {{ number_format($s->current_debt, 2) }}
                            </span>
                        @else
                            <span class="badge badge-soft-success">ETB 0.00 (Settled)</span>
                        @endif
                    </td>
                    <td class="pe-3 text-end">
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('suppliers.show', $s) }}" class="btn btn-light border" title="View Statement">
                                <i class="bi bi-file-text"></i> Statement
                            </a>
                            @if($s->current_debt > 0)
                            <button type="button" class="btn btn-success text-white" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#paySupplierModal-{{ $s->id }}" 
                                    title="Record Debt Payment">
                                <i class="bi bi-cash-coin me-1"></i> Pay
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>

                @if($s->current_debt > 0)
                <!-- Pay Supplier Modal -->
                <div class="modal fade" id="paySupplierModal-{{ $s->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('suppliers.payments.store', $s) }}" method="POST">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title fs-6 fw-bold">Pay Supplier: {{ $s->name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body text-start">
                                    <div class="alert alert-warning py-2 small mb-3">
                                        Current Debt Balance: <strong>ETB {{ number_format($s->current_debt, 2) }}</strong>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Payment Amount (ETB) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0.01" max="{{ $s->current_debt }}" name="amount" 
                                               class="form-control fw-bold text-success fs-5" value="{{ $s->current_debt }}" required>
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
                                        <label class="form-label small fw-semibold">Reference # / Check # (Optional)</label>
                                        <input type="text" name="reference_number" class="form-control" placeholder="e.g. CBE-TXN-12938">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Notes (Optional)</label>
                                        <input type="text" name="notes" class="form-control" placeholder="e.g. Cleared invoice for wheat flour batch">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="bi bi-check2-circle me-1"></i> Record Debt Payment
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
                        No suppliers registered yet. Click <strong>"Register Supplier"</strong> to add your first supplier.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($suppliers->hasPages())
    <div class="p-3 border-top d-flex justify-content-center">
        {{ $suppliers->links() }}
    </div>
    @endif
</div>

<!-- Modal: New Supplier -->
<div class="modal fade" id="newSupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('suppliers.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold">Register New Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Supplier / Company Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Addis Edible Oil Wholesalers" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Contact Person</label>
                        <input type="text" name="contact_person" class="form-control" placeholder="e.g. Ato Girma">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="e.g. 0911234567">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Address / Location</label>
                        <input type="text" name="address" class="form-control" placeholder="e.g. Merkato, Military Tera">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Notes (Optional)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Delivery schedule, terms, etc."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Save Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
