@extends('layouts.app')

@section('title', 'Categories & Units')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Categories & Measurement Units</h3>
        <p class="text-secondary small mb-0">Organize mini market products and configure measurement units (kg, L, pcs, pkt, box).</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary fw-bold" style="background-color: #0c2333;" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="bi bi-folder-plus text-warning me-1"></i> Add Category
        </button>
        <button class="btn btn-outline-dark fw-bold" data-bs-toggle="modal" data-bs-target="#addUnitModal">
            <i class="bi bi-rulers me-1"></i> Add Unit
        </button>
    </div>
</div>

<div class="row g-4">
    <!-- Categories List -->
    <div class="col-12 col-lg-7">
        <div class="content-card">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-tags text-primary"></i>
                    <span>Product Categories</span>
                </h5>
                <span class="badge bg-light text-dark border">{{ $categories->count() }} categories</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-3">Category Name</th>
                            <th>Description</th>
                            <th>Products</th>
                            <th>Status</th>
                            <th class="pe-3 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categories as $category)
                        <tr class="{{ !$category->is_active ? 'opacity-75 bg-light' : '' }}">
                            <td class="ps-3 fw-bold text-dark">{{ $category->name }}</td>
                            <td class="small text-muted">{{ $category->description ?? '—' }}</td>
                            <td>
                                <a href="{{ route('products.index', ['category_id' => $category->id]) }}" class="badge bg-primary bg-opacity-10 text-primary fw-bold text-decoration-none">
                                    {{ $category->products_count }} items
                                </a>
                            </td>
                            <td>
                                @if($category->is_active)
                                    <span class="badge badge-soft-success">Active</span>
                                @else
                                    <span class="badge badge-soft-danger">Deactivated</span>
                                @endif
                            </td>
                            <td class="pe-3 text-end">
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-secondary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editCatModal{{ $category->id }}" title="Edit Category">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form action="{{ route('categories.toggle_status', $category->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-{{ $category->is_active ? 'danger' : 'success' }} py-0 px-2" title="{{ $category->is_active ? 'Deactivate' : 'Activate' }}">
                                            <i class="bi bi-{{ $category->is_active ? 'pause-circle' : 'play-circle' }}"></i>
                                        </button>
                                    </form>
                                </div>

                                <!-- Edit Category Modal -->
                                <div class="modal fade text-start" id="editCatModal{{ $category->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form action="{{ route('categories.update', $category->id) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold">Edit Category: {{ $category->name }}</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Category Name <span class="text-danger">*</span></label>
                                                        <input type="text" name="name" class="form-control" value="{{ $category->name }}" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Description</label>
                                                        <textarea name="description" class="form-control" rows="2">{{ $category->description }}</textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary btn-sm px-3" style="background-color: #0c2333;">Update Category</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Units List -->
    <div class="col-12 col-lg-5">
        <div class="content-card">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-rulers text-warning"></i>
                    <span>Measurement Units</span>
                </h5>
                <span class="badge bg-light text-dark border">{{ $units->count() }} units</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-3">Unit</th>
                            <th>Symbol</th>
                            <th>Decimals</th>
                            <th class="pe-3 text-end">Usage</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($units as $unit)
                        <tr>
                            <td class="ps-3 fw-semibold text-dark text-capitalize">{{ $unit->name }}</td>
                            <td><span class="badge bg-light text-dark border font-monospace">{{ $unit->symbol }}</span></td>
                            <td>
                                @if($unit->allow_decimals)
                                    <span class="badge bg-info text-dark">Fractional (kg, L)</span>
                                @else
                                    <span class="badge bg-light text-muted border">Whole only</span>
                                @endif
                            </td>
                            <td class="pe-3 text-end fw-semibold text-secondary">
                                {{ $unit->products_count }} products
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('categories.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-folder-plus text-primary me-1"></i> Add Product Category</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Baby Care, Bakery, Spices..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold" style="background-color: #0c2333;">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Unit Modal -->
<div class="modal fade" id="addUnitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('units.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-rulers text-warning me-1"></i> Add Measurement Unit</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Unit Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. carton, meter, gram, bundle" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Abbreviation / Symbol <span class="text-danger">*</span></label>
                        <input type="text" name="symbol" class="form-control" placeholder="e.g. ctn, m, g, bnd" required>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="allow_decimals" id="unit_decimals" value="1">
                        <label class="form-check-label small fw-semibold" for="unit_decimals">
                            Allow fractional quantities (e.g. 1.5, 0.75)
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark btn-sm px-3 fw-bold">Save Unit</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
