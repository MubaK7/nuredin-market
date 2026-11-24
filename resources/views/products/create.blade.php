@extends('layouts.app')

@section('title', 'Add New Product')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1">Add New Product</h3>
                <p class="text-secondary small mb-0">Record a new shop product with initial stock and price settings.</p>
            </div>
            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Catalog
            </a>
        </div>

        <div class="content-card">
            <div class="content-card-body p-4">
                <form action="#" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Product Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Coca-Cola 300ml Glass" required>
                        <div class="form-text">In Nuredin Mini Market, products are identified by clear names. Duplicate names will be prevented.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select Category...</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Measurement Unit <span class="text-danger">*</span></label>
                            <select name="unit_id" class="form-select" required>
                                <option value="">Select Unit...</option>
                                @foreach($units as $unit)
                                    <option value="{{ $unit->id }}">{{ ucfirst($unit->name) }} ({{ $unit->symbol }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Purchase Cost (ETB) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">ETB</span>
                                <input type="number" step="0.01" name="purchase_price" class="form-control" placeholder="0.00" required>
                            </div>
                            <div class="form-text">Used for calculating real Gross Profit and COGS.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Selling Price (ETB) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">ETB</span>
                                <input type="number" step="0.01" name="selling_price" class="form-control" placeholder="0.00" required>
                            </div>
                            <div class="form-text">Price charged to customer at counter.</div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Initial Stock Quantity</label>
                            <input type="number" step="0.001" name="stock_quantity" class="form-control" placeholder="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Minimum Reorder Level</label>
                            <input type="number" step="0.001" name="min_stock" class="form-control" value="5">
                            <div class="form-text">Triggers low-stock alerts on dashboard.</div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Description / Shelf Notes</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('products.index') }}" class="btn btn-light border px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-bold" style="background-color: #0c2333;">Save Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
