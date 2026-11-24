@extends('layouts.app')

@section('title', 'Sales History')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Sales History</h3>
        <p class="text-secondary small mb-0">Audit records of completed, credit, and voided sales transactions.</p>
    </div>
    <a href="{{ route('pos.index') }}" class="btn btn-warning fw-bold d-flex align-items-center gap-2">
        <i class="bi bi-cart-plus-fill"></i>
        <span>New Sale</span>
    </a>
</div>

<div class="content-card mb-4">
    <div class="content-card-body p-3">
        <form method="GET" action="{{ route('sales.index') }}" class="row g-2">
            <div class="col-12 col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by invoice number (e.g. INV-20261124-0001)..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-12 col-md-3">
                <button type="submit" class="btn btn-secondary w-100 fw-semibold">Search</button>
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Invoice #</th>
                    <th>Cashier</th>
                    <th>Customer</th>
                    <th>Grand Total</th>
                    <th>Paid</th>
                    <th>Method</th>
                    <th>Date & Time</th>
                    <th>Status</th>
                    <th class="pe-3 text-end">Receipt</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sales as $sale)
                <tr>
                    <td class="ps-3 fw-bold text-dark font-monospace">{{ $sale->invoice_number }}</td>
                    <td>{{ $sale->user->name ?? 'Cashier' }}</td>
                    <td>{{ $sale->customer->name ?? 'Walk-in' }}</td>
                    <td class="fw-bold text-primary">ETB {{ number_format($sale->grand_total, 2) }}</td>
                    <td>ETB {{ number_format($sale->paid_amount, 2) }}</td>
                    <td>
                        <span class="badge {{ $sale->payment_method === 'cash' ? 'bg-success' : ($sale->payment_method === 'telebirr' ? 'bg-info text-dark' : 'bg-secondary') }} text-uppercase">
                            {{ $sale->payment_method }}
                        </span>
                    </td>
                    <td class="small text-muted">{{ $sale->created_at->format('M d, Y h:i A') }}</td>
                    <td>
                        @if($sale->status === 'completed')
                            <span class="badge badge-soft-success">Completed</span>
                        @else
                            <span class="badge badge-soft-danger">Voided</span>
                        @endif
                    </td>
                    <td class="pe-3 text-end">
                        <a href="{{ route('sales.show', $sale->id) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" title="View details and print">
                            <i class="bi bi-eye"></i> Details
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        No sales transactions recorded yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($sales->hasPages())
    <div class="p-3 border-top d-flex justify-content-center">
        {{ $sales->links() }}
    </div>
    @endif
</div>
@endsection
