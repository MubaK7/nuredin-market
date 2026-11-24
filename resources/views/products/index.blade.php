@extends('layouts.app')

@section('title', 'Product Management')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Products & Catalog</h3>
        <p class="text-secondary small mb-0">Manage 1,000–3,000 store products, prices, and inventory reorder alerts.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('products.import.show') }}" class="btn btn-outline-success fw-semibold d-flex align-items-center gap-2">
            <i class="bi bi-file-earmark-spreadsheet"></i>
            <span>Import Excel / CSV</span>
        </a>
        <a href="{{ route('products.create') }}" class="btn btn-primary fw-bold d-flex align-items-center gap-2" style="background-color: #0c2333;">
            <i class="bi bi-plus-circle-fill text-warning"></i>
            <span>Add New Product</span>
        </a>
    </div>
</div>

<div class="content-card mb-4">
    <div class="content-card-body p-3">
        <form method="GET" action="{{ route('products.index') }}" class="row g-2">
            <div class="col-12 col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search product by name..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <select name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <select name="filter" class="form-select">
                    <option value="">All Stock Levels</option>
                    <option value="low_stock" {{ request('filter') == 'low_stock' ? 'selected' : '' }}>Low Stock Alerts</option>
                    <option value="out_of_stock" {{ request('filter') == 'out_of_stock' ? 'selected' : '' }}>Out of Stock (0)</option>
                    <option value="inactive" {{ request('filter') == 'inactive' ? 'selected' : '' }}>Deactivated Only</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-secondary w-100 fw-semibold">Filter</button>
                @if(request()->hasAny(['search', 'category_id', 'filter']))
                    <a href="{{ route('products.index') }}" class="btn btn-light border"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Product Name</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th>Selling Price</th>
                    <th>Purchase Cost</th>
                    <th>Current Stock</th>
                    <th>Min Alert</th>
                    <th>Status</th>
                    <th class="pe-3 text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $prod)
                <tr class="{{ !$prod->is_active ? 'opacity-75 bg-light' : '' }}">
                    <td class="ps-3 fw-bold text-dark">
                        {{ $prod->name }}
                        @if($prod->description)
                            <div class="small text-muted fw-normal">{{ Str::limit($prod->description, 45) }}</div>
                        @endif
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ $prod->category->name ?? 'Uncategorized' }}</span></td>
                    <td>{{ $prod->unit->name ?? 'piece' }} ({{ $prod->unit->symbol ?? '' }})</td>
                    <td class="fw-bold text-primary">ETB {{ number_format($prod->selling_price, 2) }}</td>
                    <td class="text-secondary small">ETB {{ number_format($prod->purchase_price, 2) }}</td>
                    <td>
                        <span class="badge {{ $prod->stock_quantity <= 0 ? 'bg-danger' : ($prod->isLowStock() ? 'bg-warning text-dark' : 'bg-success') }} px-2 py-1">
                            {{ rtrim(rtrim(number_format($prod->stock_quantity, 3), '0'), '.') }}
                        </span>
                    </td>
                    <td class="text-muted small">{{ rtrim(rtrim(number_format($prod->min_stock, 3), '0'), '.') }}</td>
                    <td>
                        @if($prod->is_active)
                            <span class="badge badge-soft-success">Active</span>
                        @else
                            <span class="badge badge-soft-danger">Deactivated</span>
                        @endif
                    </td>
                    <td class="pe-3 text-end">
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('products.adjust_stock.form', $prod->id) }}" class="btn btn-outline-warning" title="Adjust Stock (Count/Damage/Expired)">
                                <i class="bi bi-sliders"></i>
                            </a>
                            <a href="{{ route('products.edit', $prod->id) }}" class="btn btn-outline-secondary" title="Edit Product">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="{{ route('products.toggle_status', $prod->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-{{ $prod->is_active ? 'danger' : 'success' }}" title="{{ $prod->is_active ? 'Deactivate' : 'Activate' }}">
                                    <i class="bi bi-{{ $prod->is_active ? 'pause-circle' : 'play-circle' }}"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="bi bi-box-seam fs-1 d-block text-secondary mb-2"></i>
                        No products found matching your search.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($products->hasPages())
    <div class="p-3 border-top d-flex justify-content-center">
        {{ $products->links() }}
    </div>
    @endif
</div>
@endsection
