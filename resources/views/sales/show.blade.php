@extends('layouts.app')

@section('title', 'Sale ' . $sale->invoice_number)

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h3 class="fw-bold mb-1">Invoice #{{ $sale->invoice_number }}</h3>
            <span class="badge {{ $sale->status === 'completed' ? 'badge-soft-success' : 'badge-soft-danger' }} fs-6">
                {{ ucfirst($sale->status) }}
            </span>
        </div>
        <p class="text-secondary small mb-0">Recorded on {{ $sale->created_at->format('l, F d, Y \a\t h:i A') }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('sales.receipt', $sale->id) }}" target="_blank" class="btn btn-warning fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-printer-fill"></i>
            <span>Print Thermal Receipt</span>
        </a>
        @if(auth()->user()->isOwner() && $sale->status === 'completed')
        <button type="button" class="btn btn-outline-danger fw-semibold d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#voidSaleModal">
            <i class="bi bi-x-circle"></i>
            <span>Void Transaction</span>
        </button>
        @endif
        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Sales
        </a>
    </div>
</div>

@if($sale->status === 'voided')
<div class="alert alert-danger d-flex align-items-center gap-3 mb-4 shadow-sm" role="alert">
    <i class="bi bi-exclamation-octagon-fill fs-3"></i>
    <div>
        <div class="fw-bold">This sale transaction has been VOIDED.</div>
        <div class="small">
            Reason: <em>"{{ $sale->void_reason }}"</em> &middot; 
            Voided by: <strong>{{ $sale->voidedByUser->name ?? 'Owner' }}</strong> on {{ $sale->voided_at ? $sale->voided_at->format('M d, Y h:i A') : '—' }}. 
            Product stock has been restored to inventory.
        </div>
    </div>
</div>
@endif

<div class="row g-4">
    <!-- Sale Details & Items -->
    <div class="col-12 col-lg-8">
        <div class="content-card mb-4">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-basket text-primary"></i>
                    <span>Purchased Items</span>
                </h5>
                <span class="badge bg-light text-dark border">{{ $sale->items->count() }} items</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Product Name</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th class="pe-3 text-end">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sale->items as $index => $item)
                        <tr>
                            <td class="ps-3 text-muted">{{ $index + 1 }}</td>
                            <td class="fw-semibold text-dark">{{ $item->product_name }}</td>
                            <td>ETB {{ number_format($item->unit_price, 2) }}</td>
                            <td>{{ rtrim(rtrim(number_format($item->quantity, 3), '0'), '.') }}</td>
                            <td class="pe-3 text-end fw-bold">ETB {{ number_format($item->total, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="4" class="text-end fw-semibold">Subtotal:</td>
                            <td class="pe-3 text-end fw-semibold">ETB {{ number_format($sale->subtotal, 2) }}</td>
                        </tr>
                        @if($sale->discount_amount > 0)
                        <tr>
                            <td colspan="4" class="text-end text-danger fw-semibold">Discount:</td>
                            <td class="pe-3 text-end text-danger fw-semibold">- ETB {{ number_format($sale->discount_amount, 2) }}</td>
                        </tr>
                        @endif
                        <tr class="fs-6">
                            <td colspan="4" class="text-end fw-bold">Grand Total:</td>
                            <td class="pe-3 text-end fw-bold text-primary">ETB {{ number_format($sale->grand_total, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Payments Breakdown -->
        <div class="content-card">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-credit-card text-success"></i>
                    <span>Payment Records</span>
                </h5>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-3">Method</th>
                            <th>Amount</th>
                            <th>Reference Code</th>
                            <th>Recorded By</th>
                            <th class="pe-3 text-end">Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sale->payments as $payment)
                        <tr>
                            <td class="ps-3">
                                <span class="badge {{ $payment->payment_method === 'cash' ? 'bg-success' : ($payment->payment_method === 'telebirr' ? 'bg-info text-dark' : 'bg-primary') }} text-uppercase">
                                    {{ $payment->payment_method }}
                                </span>
                            </td>
                            <td class="fw-bold">ETB {{ number_format($payment->amount, 2) }}</td>
                            <td class="font-monospace small">{{ $payment->reference_number ?? '—' }}</td>
                            <td class="small">{{ $payment->user->name ?? 'Cashier' }}</td>
                            <td class="pe-3 text-end small text-muted">{{ $payment->created_at->format('h:i A') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">No payments recorded.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Meta Info & Thermal Preview -->
    <div class="col-12 col-lg-4">
        <div class="content-card mb-4">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-info-circle text-secondary"></i>
                    <span>Sale Information</span>
                </h5>
            </div>
            <div class="content-card-body p-3">
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-secondary">Cashier:</span>
                        <span class="fw-semibold">{{ $sale->user->name ?? 'Cashier' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-secondary">Customer:</span>
                        <span class="fw-semibold">{{ $sale->customer->name ?? 'Walk-in Customer' }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-secondary">Payment Method:</span>
                        <span class="fw-bold text-uppercase">{{ $sale->payment_method }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-secondary">Amount Paid:</span>
                        <span class="fw-semibold">ETB {{ number_format($sale->paid_amount, 2) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-secondary">Change Returned:</span>
                        <span class="fw-semibold">ETB {{ number_format($sale->change_amount, 2) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-secondary">Idempotency UUID:</span>
                        <span class="font-monospace text-muted" style="font-size: 0.7rem;">{{ Str::limit($sale->client_uuid, 16) }}</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Receipt Live Preview Card -->
        <div class="content-card text-center">
            <div class="content-card-header justify-content-center">
                <h6 class="mb-0 fw-bold"><i class="bi bi-receipt me-1"></i> Thermal Receipt Preview</h6>
            </div>
            <div class="content-card-body p-3 bg-light">
                <div class="receipt-paper receipt-80mm text-start mb-3">
                    <div class="text-center">
                        <div class="fw-bold fs-6">NUREDIN MINI MARKET</div>
                        <div>Addis Ababa, Ethiopia</div>
                        <div>Tel: +251 91 123 4567</div>
                        <div class="receipt-divider"></div>
                        <div class="small fw-bold">SALES RECEIPT</div>
                        <div>Inv: {{ $sale->invoice_number }}</div>
                        <div>{{ $sale->created_at->format('d/m/Y h:i A') }}</div>
                        <div>Cashier: {{ $sale->user->name ?? 'Cashier' }}</div>
                        <div class="receipt-divider"></div>
                    </div>
                    @foreach($sale->items as $item)
                    <div class="d-flex justify-content-between small">
                        <span>{{ Str::limit($item->product_name, 20) }}</span>
                        <span>{{ number_format($item->total, 2) }}</span>
                    </div>
                    <div class="text-muted" style="font-size: 10px;">
                        {{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }} x {{ number_format($item->unit_price, 2) }}
                    </div>
                    @endforeach
                    <div class="receipt-divider"></div>
                    <div class="d-flex justify-content-between fw-bold">
                        <span>TOTAL</span>
                        <span>ETB {{ number_format($sale->grand_total, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span>Method</span>
                        <span class="text-uppercase">{{ $sale->payment_method }}</span>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span>Paid</span>
                        <span>ETB {{ number_format($sale->paid_amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span>Change</span>
                        <span>ETB {{ number_format($sale->change_amount, 2) }}</span>
                    </div>
                    <div class="receipt-divider"></div>
                    <div class="text-center small mt-2">
                        Thank you for shopping at Nuredin Mini Market!<br>
                        Please come again.
                    </div>
                </div>

                <a href="{{ route('sales.receipt', $sale->id) }}" target="_blank" class="btn btn-sm btn-dark w-100">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Open Printable View
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Void Sale Modal (Owner Only) -->
@if(auth()->user()->isOwner() && $sale->status === 'completed')
<div class="modal fade" id="voidSaleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-start">
            <form action="{{ route('sales.void', $sale->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> Void Sale Transaction #{{ $sale->invoice_number }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning small mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Voiding this sale will:
                        <ul class="mb-0 ps-3 mt-1">
                            <li>Restore all sold items back into inventory stock.</li>
                            <li>Reverse customer credit debts if applicable.</li>
                            <li>Record an irreversible audit log entry with your name and explanation.</li>
                        </ul>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Audit Void Reason <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="3" placeholder="Explain why this transaction is being voided (e.g. Cashier mistake, customer cancel)..." required minlength="4"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3 fw-bold">Confirm & Void Sale</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
