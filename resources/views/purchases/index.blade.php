@extends('layouts.app')

@section('title', 'Purchases & Restocking')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Purchases & Restocking</h3>
        <p class="text-secondary small mb-0">Record incoming inventory batches, update purchase costs, and track supplier payables.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('purchases.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
            <i class="bi bi-plus-circle"></i>
            <span>Record New Purchase</span>
        </a>
    </div>
</div>

<!-- Filters -->
<div class="content-card mb-4">
    <div class="p-3">
        <form method="GET" action="{{ route('purchases.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-secondary mb-1">Supplier</label>
                <select name="supplier_id" class="form-select form-select-sm">
                    <option value="">All Suppliers</option>
                    @foreach($suppliers as $s)
                    <option value="{{ $s->id }}" {{ request('supplier_id') == $s->id ? 'selected' : '' }}>
                        {{ $s->name }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-secondary mb-1">Payment Status</label>
                <select name="payment_status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="partial" {{ request('payment_status') == 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="unpaid" {{ request('payment_status') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-secondary mb-1">From Date</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-select form-select-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-secondary mb-1">To Date</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-select form-select-sm">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-fill">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <a href="{{ route('purchases.index') }}" class="btn btn-sm btn-light border text-secondary">
                    Reset
                </a>
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="content-card-header d-flex justify-content-between align-items-center">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-receipt text-primary"></i>
            <span>Purchase Orders History</span>
        </h5>
        <span class="badge bg-light text-dark border">{{ $purchases->total() }} Total</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Reference #</th>
                    <th>Supplier</th>
                    <th>Date</th>
                    <th class="text-end">Total Amount</th>
                    <th class="text-end">Paid Amount</th>
                    <th class="text-end">Balance Due</th>
                    <th class="text-center">Status</th>
                    <th class="pe-3 text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $p)
                <tr>
                    <td class="ps-3 font-monospace fw-bold">
                        <a href="{{ route('purchases.show', $p) }}" class="text-primary text-decoration-none">
                            {{ $p->reference_number }}
                        </a>
                    </td>
                    <td>
                        <div class="fw-semibold text-dark">{{ $p->supplier->name ?? 'Unknown' }}</div>
                        <small class="text-secondary">{{ $p->supplier->phone ?? '' }}</small>
                    </td>
                    <td class="small text-secondary">{{ $p->purchase_date->format('M d, Y') }}</td>
                    <td class="text-end fw-bold text-dark">ETB {{ number_format($p->total_amount, 2) }}</td>
                    <td class="text-end text-success fw-semibold">ETB {{ number_format($p->paid_amount, 2) }}</td>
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
                        <a href="{{ route('purchases.show', $p) }}" class="btn btn-sm btn-light border py-1 px-2" title="View Details">
                            <i class="bi bi-eye"></i> View
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <div class="mb-2"><i class="bi bi-bag-x fs-1 text-secondary"></i></div>
                        No purchase orders recorded yet. Click <strong>"Record New Purchase"</strong> to restock products.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($purchases->hasPages())
    <div class="p-3 border-top d-flex justify-content-center">
        {{ $purchases->links() }}
    </div>
    @endif
</div>
@endsection
