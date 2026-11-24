@extends('layouts.app')

@section('title', 'Purchase Order ' . $purchase->reference_number)

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h3 class="fw-bold mb-0">{{ $purchase->reference_number }}</h3>
            @if($purchase->payment_status === 'paid')
                <span class="badge badge-soft-success">Paid in Full</span>
            @elseif($purchase->payment_status === 'partial')
                <span class="badge badge-soft-warning">Partially Paid</span>
            @else
                <span class="badge badge-soft-danger">Unpaid</span>
            @endif
            <span class="badge badge-soft-info">Stock Received</span>
        </div>
        <p class="text-secondary small mb-0">
            Recorded on {{ $purchase->purchase_date->format('M d, Y') }} by {{ $purchase->user->name ?? 'Owner' }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Purchases
        </a>
        <button onclick="window.print()" class="btn btn-light border btn-sm">
            <i class="bi bi-printer me-1"></i> Print PO Invoice
        </button>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Items List -->
    <div class="col-lg-8">
        <div class="content-card mb-4">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-box-seam text-primary"></i>
                    <span>Items Restocked</span>
                </h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Product Name</th>
                            <th class="text-center">Quantity</th>
                            <th class="text-end">Unit Cost</th>
                            <th class="pe-3 text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchase->items as $idx => $item)
                        <tr>
                            <td class="ps-3 text-secondary small">{{ $idx + 1 }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $item->product->name ?? 'Product' }}</div>
                                <small class="text-secondary">{{ $item->product->category->name ?? 'General' }}</small>
                            </td>
                            <td class="text-center font-monospace">
                                {{ rtrim(rtrim(number_format($item->quantity, 3), '0'), '.') }} 
                                <span class="text-muted small">{{ $item->product->unit->symbol ?? 'pcs' }}</span>
                            </td>
                            <td class="text-end text-secondary">ETB {{ number_format($item->unit_cost, 2) }}</td>
                            <td class="pe-3 text-end fw-bold text-dark">ETB {{ number_format($item->subtotal, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th colspan="4" class="text-end fw-bold">Grand Total:</th>
                            <th class="pe-3 text-end fw-bold text-dark fs-6">ETB {{ number_format($purchase->total_amount, 2) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Supplier Payments History -->
        @if($purchase->payments->count() > 0)
        <div class="content-card">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-cash-stack text-success"></i>
                    <span>Payments Made for this Purchase</span>
                </h5>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-3">Payment Date</th>
                            <th>Method</th>
                            <th>Reference #</th>
                            <th class="text-end">Amount</th>
                            <th class="pe-3 text-end">Paid By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchase->payments as $pay)
                        <tr>
                            <td class="ps-3 small">{{ $pay->payment_date->format('M d, Y') }}</td>
                            <td><span class="badge bg-light text-dark border">{{ ucfirst($pay->payment_method) }}</span></td>
                            <td class="font-monospace small">{{ $pay->reference_number ?? 'N/A' }}</td>
                            <td class="text-end fw-bold text-success">ETB {{ number_format($pay->amount, 2) }}</td>
                            <td class="pe-3 text-end small text-secondary">{{ $pay->paidByUser->name ?? 'Owner' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <!-- Right Column: Supplier & Totals -->
    <div class="col-lg-4">
        <!-- Supplier Card -->
        <div class="content-card mb-4">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-building text-primary"></i>
                    <span>Supplier Information</span>
                </h5>
            </div>
            <div class="p-3">
                <h6 class="fw-bold text-dark mb-1">{{ $purchase->supplier->name ?? 'N/A' }}</h6>
                <div class="small text-secondary mb-2">
                    <i class="bi bi-person me-1"></i> {{ $purchase->supplier->contact_person ?? 'Contact Person' }}
                </div>
                <div class="small text-secondary mb-2">
                    <i class="bi bi-telephone me-1"></i> {{ $purchase->supplier->phone ?? 'No Phone' }}
                </div>
                @if($purchase->supplier->address)
                <div class="small text-secondary mb-2">
                    <i class="bi bi-geo-alt me-1"></i> {{ $purchase->supplier->address }}
                </div>
                @endif
                <div class="mt-3 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-secondary">Supplier Total Outstanding Debt:</span>
                        <span class="fw-bold text-danger">ETB {{ number_format($purchase->supplier->current_debt ?? 0, 2) }}</span>
                    </div>
                    <a href="{{ route('suppliers.show', $purchase->supplier_id) }}" class="btn btn-sm btn-outline-primary w-100 mt-2">
                        View Supplier Statement & Payables
                    </a>
                </div>
            </div>
        </div>

        <!-- Payment Breakdown Card -->
        <div class="content-card">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-pie-chart text-primary"></i>
                    <span>Financial Summary</span>
                </h5>
            </div>
            <div class="p-3">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary small">Total Purchase:</span>
                    <span class="fw-bold text-dark">ETB {{ number_format($purchase->total_amount, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary small">Total Paid:</span>
                    <span class="fw-bold text-success">ETB {{ number_format($purchase->paid_amount, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between pt-2 border-top">
                    <span class="fw-bold small text-dark">Balance Due:</span>
                    <span class="fw-bold {{ $purchase->due_amount > 0 ? 'text-danger fs-6' : 'text-secondary' }}">
                        ETB {{ number_format($purchase->due_amount, 2) }}
                    </span>
                </div>

                @if($purchase->notes)
                <div class="mt-3 pt-2 border-top">
                    <span class="small text-muted d-block fw-semibold">Notes:</span>
                    <p class="small text-secondary mb-0">{{ $purchase->notes }}</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
