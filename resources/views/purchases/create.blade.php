@extends('layouts.app')

@section('title', 'Record New Purchase')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Record New Purchase</h3>
        <p class="text-secondary small mb-0">Record incoming stock batches, auto-update purchase costs, and track payments.</p>
    </div>
    <div>
        <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Purchases
        </a>
    </div>
</div>

<form action="{{ route('purchases.store') }}" method="POST" id="purchaseForm">
    @csrf

    <div class="row g-4">
        <!-- Left: Purchase Details & Items -->
        <div class="col-lg-8">
            <div class="content-card mb-4">
                <div class="content-card-header">
                    <h5 class="content-card-title fs-6">
                        <i class="bi bi-truck text-primary"></i>
                        <span>Supplier & Order Info</span>
                    </h5>
                </div>
                <div class="p-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Supplier <span class="text-danger">*</span></label>
                            <select name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror" required>
                                <option value="">-- Select Supplier --</option>
                                @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ old('supplier_id') == $s->id ? 'selected' : '' }}>
                                    {{ $s->name }} (Debt: ETB {{ number_format($s->current_debt, 2) }})
                                </option>
                                @endforeach
                            </select>
                            @error('supplier_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Purchase Date <span class="text-danger">*</span></label>
                            <input type="date" name="purchase_date" class="form-control @error('purchase_date') is-invalid @enderror" 
                                   value="{{ old('purchase_date', date('Y-m-d')) }}" required>
                            @error('purchase_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Order Notes (Optional)</label>
                            <input type="text" name="notes" class="form-control" placeholder="e.g. Invoice #9823 from wholesale market" value="{{ old('notes') }}">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <div class="content-card">
                <div class="content-card-header d-flex justify-content-between align-items-center">
                    <h5 class="content-card-title fs-6">
                        <i class="bi bi-box-seam text-primary"></i>
                        <span>Products to Restock</span>
                    </h5>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addItemBtn">
                        <i class="bi bi-plus me-1"></i> Add Product
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0" id="itemsTable">
                        <thead class="table-light small text-uppercase text-secondary">
                            <tr>
                                <th style="width: 45%;">Product</th>
                                <th style="width: 20%;">Quantity</th>
                                <th style="width: 20%;">Unit Cost (ETB)</th>
                                <th style="width: 15%;" class="text-end">Subtotal</th>
                                <th style="width: 5%;"></th>
                            </tr>
                        </thead>
                        <tbody id="itemsBody">
                            <!-- Rows injected via JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Summary & Payment -->
        <div class="col-lg-4">
            <div class="content-card mb-4">
                <div class="content-card-header">
                    <h5 class="content-card-title fs-6">
                        <i class="bi bi-wallet2 text-primary"></i>
                        <span>Payment & Total</span>
                    </h5>
                </div>
                <div class="p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="text-secondary small">Total Items:</span>
                        <span class="fw-bold" id="totalItemsCount">0</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <span class="text-secondary small">Purchase Total:</span>
                        <span class="fs-5 fw-bold text-dark" id="totalAmountDisplay">ETB 0.00</span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Amount Paid Upfront</label>
                        <div class="input-group">
                            <span class="input-group-text small">ETB</span>
                            <input type="number" step="0.01" min="0" name="paid_amount" id="paidAmountInput" 
                                   class="form-control fw-bold text-success" value="{{ old('paid_amount', '0.00') }}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Payment Method</label>
                        <select name="payment_method" class="form-select form-select-sm">
                            <option value="cash">Cash</option>
                            <option value="telebirr">Telebirr</option>
                            <option value="bank">Bank Transfer (CBE / Awash)</option>
                            <option value="credit">Purchase on Credit (Unpaid)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Payment Reference # (Optional)</label>
                        <input type="text" name="payment_reference" class="form-control form-control-sm" placeholder="e.g. TXN-8932489 or Receipt #">
                    </div>

                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small fw-semibold text-secondary">Balance Due (Payable):</span>
                            <span class="fw-bold text-danger fs-6" id="balanceDueDisplay">ETB 0.00</span>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                            Unpaid balance will automatically be added to this supplier's outstanding debt.
                        </small>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Confirm & Restock Inventory
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Product Options Data -->
<script>
    const productsData = @json($products);
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const itemsBody = document.getElementById('itemsBody');
    const addItemBtn = document.getElementById('addItemBtn');
    const totalAmountDisplay = document.getElementById('totalAmountDisplay');
    const totalItemsCount = document.getElementById('totalItemsCount');
    const paidAmountInput = document.getElementById('paidAmountInput');
    const balanceDueDisplay = document.getElementById('balanceDueDisplay');

    let rowIndex = 0;

    function addRow(productId = '', qty = 1, cost = 0) {
        const tr = document.createElement('tr');
        tr.id = `row-${rowIndex}`;

        let optionsHtml = '<option value="">-- Choose Product --</option>';
        productsData.forEach(p => {
            const selected = (p.id == productId) ? 'selected' : '';
            const unit = p.unit ? p.unit.symbol : 'pcs';
            optionsHtml += `<option value="${p.id}" data-cost="${p.purchase_price}" data-unit="${unit}" ${selected}>
                ${p.name} (${unit})
            </option>`;
        });

        tr.innerHTML = `
            <td>
                <select name="items[${rowIndex}][product_id]" class="form-select form-select-sm product-select" required>
                    ${optionsHtml}
                </select>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <input type="number" step="0.001" min="0.001" name="items[${rowIndex}][quantity]" 
                           class="form-control qty-input" value="${qty}" required>
                    <span class="input-group-text unit-label text-muted" style="min-width: 45px;">pcs</span>
                </div>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text text-muted">ETB</span>
                    <input type="number" step="0.01" min="0" name="items[${rowIndex}][unit_cost]" 
                           class="form-control cost-input" value="${cost}" required>
                </div>
            </td>
            <td class="text-end fw-bold subtotal-display text-dark">
                ETB 0.00
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 remove-row-btn">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        itemsBody.appendChild(tr);

        // Events for new row
        const select = tr.querySelector('.product-select');
        const qtyInput = tr.querySelector('.qty-input');
        const costInput = tr.querySelector('.cost-input');
        const unitLabel = tr.querySelector('.unit-label');
        const removeBtn = tr.querySelector('.remove-row-btn');

        select.addEventListener('change', function () {
            const selectedOpt = select.options[select.selectedIndex];
            if (selectedOpt && selectedOpt.value) {
                const defCost = selectedOpt.getAttribute('data-cost') || 0;
                const unit = selectedOpt.getAttribute('data-unit') || 'pcs';
                costInput.value = parseFloat(defCost).toFixed(2);
                unitLabel.textContent = unit;
            }
            calculateTotals();
        });

        qtyInput.addEventListener('input', calculateTotals);
        costInput.addEventListener('input', calculateTotals);

        removeBtn.addEventListener('click', function () {
            if (itemsBody.querySelectorAll('tr').length > 1) {
                tr.remove();
                calculateTotals();
            } else {
                alert('At least one item is required.');
            }
        });

        // Trigger change if pre-selected
        if (productId) {
            select.dispatchEvent(new Event('change'));
        }

        rowIndex++;
        calculateTotals();
    }

    function calculateTotals() {
        let total = 0;
        let count = 0;

        itemsBody.querySelectorAll('tr').forEach(tr => {
            const qty = parseFloat(tr.querySelector('.qty-input').value) || 0;
            const cost = parseFloat(tr.querySelector('.cost-input').value) || 0;
            const subtotal = qty * cost;
            tr.querySelector('.subtotal-display').textContent = 'ETB ' + subtotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            total += subtotal;
            if (tr.querySelector('.product-select').value) {
                count++;
            }
        });

        totalAmountDisplay.textContent = 'ETB ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        totalItemsCount.textContent = count;

        let paid = parseFloat(paidAmountInput.value) || 0;
        if (paid > total) {
            paid = total;
            paidAmountInput.value = total.toFixed(2);
        }

        const due = Math.max(0, total - paid);
        balanceDueDisplay.textContent = 'ETB ' + due.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    paidAmountInput.addEventListener('input', calculateTotals);
    addItemBtn.addEventListener('click', () => addRow());

    // Add first row by default
    addRow();
});
</script>
@endsection
