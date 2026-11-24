@extends('layouts.app')

@section('title', 'End-of-Day Cash Closing')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1">Daily Cash Closing</h3>
                <p class="text-secondary small mb-0">Reconcile counter drawer cash against expected system sales.</p>
            </div>
            <a href="{{ route('closings.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to History
            </a>
        </div>

        @if($existingClosing)
        <div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>
                <strong>Notice:</strong> A daily closing has already been submitted for this date (Counted: ETB {{ number_format($existingClosing->counted_cash, 2) }}, Difference: ETB {{ number_format($existingClosing->cash_difference, 2) }}). Submitting again will update the closing record.
            </div>
        </div>
        @endif

        <!-- Date Selector Card -->
        <div class="content-card mb-4">
            <div class="p-3">
                <form method="GET" action="{{ route('closings.create') }}" class="row g-2 align-items-center">
                    <div class="col-auto">
                        <label class="form-label small fw-semibold mb-0">Select Business Date:</label>
                    </div>
                    <div class="col-auto">
                        <input type="date" name="date" value="{{ $date->format('Y-m-d') }}" class="form-control form-control-sm" onchange="this.form.submit()">
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-primary">Load Day</button>
                    </div>
                    <div class="col text-end text-muted small">
                        Reconciling: <strong>{{ $date->format('l, F d, Y') }}</strong>
                    </div>
                </form>
            </div>
        </div>

        <!-- System Drawer Figures Card -->
        <div class="content-card mb-4">
            <div class="content-card-header bg-light">
                <h6 class="mb-0 fw-bold"><i class="bi bi-calculator me-1 text-primary"></i> System Cash Drawer Reconciliation</h6>
            </div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-md-3 border-end">
                        <span class="text-secondary small d-block">1. Opening Drawer Cash</span>
                        <strong class="fs-6 text-dark">ETB {{ number_format($openingCash, 2) }}</strong>
                    </div>
                    <div class="col-md-3 border-end">
                        <span class="text-secondary small d-block">2. (+) Cash Sales</span>
                        <strong class="fs-6 text-success">+ ETB {{ number_format($cashSales, 2) }}</strong>
                    </div>
                    <div class="col-md-3 border-end">
                        <span class="text-secondary small d-block">3. (+) Cash Debt Repaid</span>
                        <strong class="fs-6 text-success">+ ETB {{ number_format($cashRepayments, 2) }}</strong>
                    </div>
                    <div class="col-md-3">
                        <span class="text-secondary small d-block">4. (-) Cash Expenses</span>
                        <strong class="fs-6 text-danger">- ETB {{ number_format($cashExpenses, 2) }}</strong>
                    </div>
                </div>

                <hr class="my-3">

                <div class="row align-items-center">
                    <div class="col-md-6">
                        <span class="small fw-semibold text-secondary text-uppercase d-block">Calculated Expected Cash in Drawer:</span>
                        <span class="fs-3 fw-bold text-primary" id="expectedCashVal" data-val="{{ $expectedCash }}">
                            ETB {{ number_format($expectedCash, 2) }}
                        </span>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <span class="badge bg-light text-dark border p-2">
                            <span class="text-secondary">Transactions:</span> <strong>{{ $transactionsCount }} sales</strong>
                        </span>
                        <span class="badge bg-light text-dark border p-2 ms-1">
                            <span class="text-secondary">Total Sales:</span> <strong>ETB {{ number_format($totalSalesAmount, 2) }}</strong>
                        </span>
                    </div>
                </div>

                <!-- Digital Sales Metrics -->
                <div class="row g-2 mt-3 pt-3 border-top text-center">
                    <div class="col-4">
                        <small class="text-secondary d-block">Telebirr Sales</small>
                        <span class="fw-bold text-info">ETB {{ number_format($telebirrTotal, 2) }}</span>
                    </div>
                    <div class="col-4">
                        <small class="text-secondary d-block">Bank Transfer</small>
                        <span class="fw-bold text-primary">ETB {{ number_format($bankTotal, 2) }}</span>
                    </div>
                    <div class="col-4">
                        <small class="text-secondary d-block">Credit (Unpaid)</small>
                        <span class="fw-bold text-warning">ETB {{ number_format($creditTotal, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Closing Input Form -->
        <div class="content-card">
            <div class="content-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-cash-coin me-1 text-success"></i> Physical Cash Count & Settlement</h6>
            </div>
            <div class="p-4">
                <form action="{{ route('closings.store') }}" method="POST" id="closingForm">
                    @csrf

                    <!-- Hidden system values -->
                    <input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}">
                    <input type="hidden" name="opening_cash" value="{{ $openingCash }}">
                    <input type="hidden" name="expected_cash" value="{{ $expectedCash }}">
                    <input type="hidden" name="telebirr_total" value="{{ $telebirrTotal }}">
                    <input type="hidden" name="bank_total" value="{{ $bankTotal }}">
                    <input type="hidden" name="credit_total" value="{{ $creditTotal }}">
                    <input type="hidden" name="total_sales_amount" value="{{ $totalSalesAmount }}">
                    <input type="hidden" name="total_expenses_amount" value="{{ $totalExpensesAmount }}">
                    <input type="hidden" name="transactions_count" value="{{ $transactionsCount }}">

                    <div class="mb-3">
                        <label class="form-label fw-bold">Actual Counted Physical Cash in Drawer (ETB) <span class="text-danger">*</span></label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text fw-bold">ETB</span>
                            <input type="number" step="0.01" min="0" name="counted_cash" id="countedCashInput" 
                                   class="form-control fw-bold text-success" 
                                   placeholder="0.00" 
                                   value="{{ old('counted_cash', $existingClosing->counted_cash ?? '') }}" required autofocus>
                        </div>
                        <small class="text-muted">Count all physical banknotes and coins currently in the cash drawer.</small>
                    </div>

                    <!-- Live Difference Indicator -->
                    <div id="diffAlert" class="alert p-3 mb-3 d-none">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold d-block" id="diffLabel">Cash Difference:</span>
                                <small id="diffExplanation" class="text-muted"></small>
                            </div>
                            <span class="fs-4 fw-bold" id="diffValue">ETB 0.00</span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Discrepancy Explanation / Closing Notes</label>
                        <textarea name="notes" class="form-control" rows="3" 
                                  placeholder="Provide reason for any cash shortage or surplus, customer debt notes, or shift handover remarks...">{{ old('notes', $existingClosing->notes ?? '') }}</textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('closings.index') }}" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-warning fw-bold px-4">
                            <i class="bi bi-lock-fill me-1"></i> Confirm & Close Business Day
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const expected = parseFloat(document.getElementById('expectedCashVal').getAttribute('data-val')) || 0;
    const countedInput = document.getElementById('countedCashInput');
    const diffAlert = document.getElementById('diffAlert');
    const diffLabel = document.getElementById('diffLabel');
    const diffValue = document.getElementById('diffValue');
    const diffExplanation = document.getElementById('diffExplanation');

    function updateDiff() {
        if (countedInput.value === '') {
            diffAlert.classList.add('d-none');
            return;
        }

        const counted = parseFloat(countedInput.value) || 0;
        const diff = counted - expected;
        const absDiff = Math.abs(diff).toFixed(2);

        diffAlert.classList.remove('d-none', 'alert-success', 'alert-danger', 'alert-info');

        if (Math.abs(diff) < 0.01) {
            diffAlert.classList.add('alert-success');
            diffLabel.textContent = 'Drawer Perfectly Balanced!';
            diffValue.textContent = 'ETB 0.00';
            diffExplanation.textContent = 'Actual counted cash exactly matches expected drawer receipts.';
        } else if (diff > 0) {
            diffAlert.classList.add('alert-info');
            diffLabel.textContent = 'Cash Surplus (Over)';
            diffValue.textContent = '+ ETB ' + parseFloat(absDiff).toLocaleString('en-US', { minimumFractionDigits: 2 });
            diffExplanation.textContent = 'Drawer has more physical cash than recorded sales.';
        } else {
            diffAlert.classList.add('alert-danger');
            diffLabel.textContent = 'Cash Shortage (Under)';
            diffValue.textContent = '- ETB ' + parseFloat(absDiff).toLocaleString('en-US', { minimumFractionDigits: 2 });
            diffExplanation.textContent = 'Drawer is missing physical cash compared to recorded sales.';
        }
    }

    countedInput.addEventListener('input', updateDiff);
    if (countedInput.value !== '') {
        updateDiff();
    }
});
</script>
@endsection
