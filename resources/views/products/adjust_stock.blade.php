@extends('layouts.app')

@section('title', 'Adjust Stock - ' . $product->name)

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1">Adjust Inventory: {{ $product->name }}</h3>
                <p class="text-secondary small mb-0">Record manual adjustments, damages, or expirations with mandatory audit reasons.</p>
            </div>
            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>

        <div class="content-card mb-4">
            <div class="content-card-body p-3 bg-light">
                <div class="row text-center">
                    <div class="col-6 border-end">
                        <small class="text-secondary text-uppercase fw-semibold d-block">Current Stock Level</small>
                        <span class="fs-4 fw-bold text-dark">{{ rtrim(rtrim(number_format($product->stock_quantity, 3), '0'), '.') }} {{ $product->unit->symbol ?? '' }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-secondary text-uppercase fw-semibold d-block">Minimum Reorder Alert</small>
                        <span class="fs-4 fw-bold text-muted">{{ rtrim(rtrim(number_format($product->min_stock, 3), '0'), '.') }} {{ $product->unit->symbol ?? '' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="content-card">
            <div class="content-card-body p-4">
                <form action="{{ route('products.adjust_stock.process', $product->id) }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Adjustment Type <span class="text-danger">*</span></label>
                        <select name="type" id="adjustType" class="form-select" required onchange="updatePreview()">
                            <option value="adjustment_add">Manual Stock Addition (+) (e.g. Found uncounted stock)</option>
                            <option value="adjustment_sub">Manual Stock Reduction (-) (e.g. Physical recount correction)</option>
                            <option value="damaged">Damaged / Broken Goods (-) (e.g. Dropped bottle, torn bag)</option>
                            <option value="expired">Expired Goods (-) (Past expiration date)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Quantity to Adjust <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="{{ $product->unit->allow_decimals ? '0.001' : '1' }}" min="0.001" id="adjustQty" name="quantity" class="form-control" placeholder="0" required oninput="updatePreview()">
                            <span class="input-group-text">{{ $product->unit->symbol ?? 'pcs' }}</span>
                        </div>
                    </div>

                    <!-- Live Calculated New Stock Preview -->
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold small">Projected New Stock:</span>
                            <span class="fw-bold fs-5 text-primary" id="previewStock">
                                {{ rtrim(rtrim(number_format($product->stock_quantity, 3), '0'), '.') }} {{ $product->unit->symbol ?? '' }}
                            </span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Audit Reason / Explanation <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="3" placeholder="Provide an explicit explanation for this inventory adjustment..." required minlength="4"></textarea>
                        <div class="form-text">Every adjustment is permanently logged with your name and timestamp for shop audit trail.</div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('products.index') }}" class="btn btn-light border px-4">Cancel</a>
                        <button type="submit" class="btn btn-warning px-4 fw-bold shadow-sm">
                            <i class="bi bi-check-circle-fill me-1"></i> Confirm Adjustment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function updatePreview() {
        const current = {{ (float) $product->stock_quantity }};
        const unit = "{{ $product->unit->symbol ?? '' }}";
        const type = document.getElementById('adjustType').value;
        const qty = parseFloat(document.getElementById('adjustQty').value) || 0;
        let newStock = current;

        if (type === 'adjustment_add') {
            newStock = current + qty;
        } else {
            newStock = current - qty;
        }

        const previewEl = document.getElementById('previewStock');
        previewEl.textContent = newStock.toFixed(2).replace(/\.?0+$/, '') + ' ' + unit;
        if (newStock < 0) {
            previewEl.className = 'fw-bold fs-5 text-danger';
        } else {
            previewEl.className = 'fw-bold fs-5 text-primary';
        }
    }
</script>
@endsection
