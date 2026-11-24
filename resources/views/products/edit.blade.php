@extends('layouts.app')

@section('title', 'Edit ' . $product->name)

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1">Edit Product: {{ $product->name }}</h3>
                <p class="text-secondary small mb-0">Update selling prices, purchase cost, or catalog details.</p>
            </div>
            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Products
            </a>
        </div>

        <div class="content-card">
            <div class="content-card-body p-4">
                <form action="{{ route('products.update', $product->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Product Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
                        <div class="form-text">Changing the product name will update future sales only. Past receipts preserve historical snapshots.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Measurement Unit <span class="text-danger">*</span></label>
                            <select name="unit_id" class="form-select" required>
                                @foreach($units as $unit)
                                    <option value="{{ $unit->id }}" {{ old('unit_id', $product->unit_id) == $unit->id ? 'selected' : '' }}>
                                        {{ ucfirst($unit->name) }} ({{ $unit->symbol }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Purchase Cost (ETB) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">ETB</span>
                                <input type="number" step="0.01" name="purchase_price" class="form-control" value="{{ old('purchase_price', $product->purchase_price) }}" required>
                            </div>
                            <div class="form-text">Used for calculating Gross Profit and COGS.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Selling Price (ETB) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">ETB</span>
                                <input type="number" step="0.01" name="selling_price" class="form-control" value="{{ old('selling_price', $product->selling_price) }}" required>
                            </div>
                            <div class="form-text">Current price charged at the counter POS.</div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Current Stock (Read-Only)</label>
                            <div class="input-group">
                                <input type="text" class="form-control bg-light" value="{{ rtrim(rtrim(number_format($product->stock_quantity, 3), '0'), '.') }} {{ $product->unit->symbol ?? '' }}" readonly>
                                <a href="{{ route('products.adjust_stock.form', $product->id) }}" class="btn btn-outline-warning">
                                    <i class="bi bi-sliders me-1"></i> Adjust Stock
                                </a>
                            </div>
                            <div class="form-text">Stock is altered strictly via sales, purchases, or recorded adjustments.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Minimum Reorder Level</label>
                            <input type="number" step="0.001" name="min_stock" class="form-control" value="{{ old('min_stock', $product->min_stock) }}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description / Shelf Location</label>
                        <textarea name="description" class="form-control" rows="2">{{ old('description', $product->description) }}</textarea>
                    </div>

                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="is_active">
                                Active in Store (Available for POS sales)
                            </label>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteProductModal">
                            <i class="bi bi-trash me-1"></i> Delete / Deactivate
                        </button>
                        <div class="d-flex gap-2">
                            <a href="{{ route('products.index') }}" class="btn btn-light border px-4">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4 fw-bold" style="background-color: #0c2333;">Save Changes</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Safe Delete Modal -->
<div class="modal fade" id="deleteProductModal" tabindex="-1" aria-labelledby="deleteProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fs-6 fw-bold" id="deleteProductModalLabel">Delete or Deactivate Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3">
                <p class="text-secondary small mb-2">
                    Are you sure you want to remove <strong>{{ $product->name }}</strong>?
                </p>
                <div class="alert alert-warning small mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    If this product has existing sales or purchase records, it will be <strong>safely deactivated</strong> to preserve financial audit integrity and receipt history.
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                <form action="{{ route('products.destroy', $product->id) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger px-3">Confirm Deletion</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
