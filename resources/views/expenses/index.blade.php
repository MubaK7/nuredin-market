@extends('layouts.app')

@section('title', 'Operating Expenses')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Operating Expenses</h3>
        <p class="text-secondary small mb-0">Track day-to-day store expenditures (rent, utilities, salaries, transport, supplies).</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('expenses.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
            <i class="bi bi-plus-circle"></i>
            <span>Record Expense</span>
        </a>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#newCategoryModal">
            <i class="bi bi-tags me-1"></i> New Category
        </button>
    </div>
</div>

<!-- Summary Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="metric-card border-start border-4 border-danger">
            <div class="metric-card-header">
                <span class="metric-card-label">Total Filtered Expenses</span>
                <div class="metric-card-icon text-danger bg-danger bg-opacity-10">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
            <div class="metric-card-value text-danger">
                ETB {{ number_format($totalExpenses, 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                {{ $expenses->total() }} expense transactions
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="metric-card border-start border-4 border-success">
            <div class="metric-card-header">
                <span class="metric-card-label">Cash Expenses</span>
                <div class="metric-card-icon text-success bg-success bg-opacity-10">
                    <i class="bi bi-cash"></i>
                </div>
            </div>
            <div class="metric-card-value text-dark">
                ETB {{ number_format($cashExpenses, 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                Deducted from cash drawer
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="metric-card border-start border-4 border-info">
            <div class="metric-card-header">
                <span class="metric-card-label">Telebirr Expenses</span>
                <div class="metric-card-icon text-info bg-info bg-opacity-10">
                    <i class="bi bi-phone"></i>
                </div>
            </div>
            <div class="metric-card-value text-dark">
                ETB {{ number_format($telebirrExpenses, 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                Paid from Telebirr merchant/wallet
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="metric-card border-start border-4 border-primary">
            <div class="metric-card-header">
                <span class="metric-card-label">Bank Expenses</span>
                <div class="metric-card-icon text-primary bg-primary bg-opacity-10">
                    <i class="bi bi-bank"></i>
                </div>
            </div>
            <div class="metric-card-value text-dark">
                ETB {{ number_format($bankExpenses, 2) }}
            </div>
            <div class="metric-card-footer text-secondary">
                Bank transfer expenditures
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="content-card mb-4">
    <div class="p-3">
        <form method="GET" action="{{ route('expenses.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-secondary mb-1">Expense Category</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-secondary mb-1">Payment Method</label>
                <select name="payment_method" class="form-select form-select-sm">
                    <option value="">All Methods</option>
                    <option value="cash" {{ request('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                    <option value="telebirr" {{ request('payment_method') == 'telebirr' ? 'selected' : '' }}>Telebirr</option>
                    <option value="bank" {{ request('payment_method') == 'bank' ? 'selected' : '' }}>Bank</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-secondary mb-1">From Date</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-select form-select-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-secondary mb-1">To Date</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-select form-select-sm">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-fill">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <a href="{{ route('expenses.index') }}" class="btn btn-sm btn-light border text-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Expenses Table -->
<div class="content-card">
    <div class="content-card-header d-flex justify-content-between align-items-center">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-journal-text text-primary"></i>
            <span>Expense Ledger</span>
        </h5>
        <span class="badge bg-light text-dark border">{{ $expenses->total() }} Records</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Date</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Receipt / Reference</th>
                    <th>Method</th>
                    <th class="text-end">Amount</th>
                    <th>Recorded By</th>
                    <th class="pe-3 text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($expenses as $e)
                <tr>
                    <td class="ps-3 small text-secondary">{{ $e->date->format('M d, Y') }}</td>
                    <td>
                        <span class="badge badge-soft-primary">
                            {{ $e->category->name ?? 'General' }}
                        </span>
                    </td>
                    <td class="text-dark">{{ $e->description ?? '—' }}</td>
                    <td class="font-monospace small text-muted">{{ $e->receipt_reference ?? '—' }}</td>
                    <td>
                        <span class="badge bg-light text-dark border">
                            {{ ucfirst($e->payment_method) }}
                        </span>
                    </td>
                    <td class="text-end fw-bold text-danger fs-6">
                        ETB {{ number_format($e->amount, 2) }}
                    </td>
                    <td class="small text-secondary">{{ $e->user->name ?? 'Owner' }}</td>
                    <td class="pe-3 text-end">
                        <form action="{{ route('expenses.destroy', $e) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this expense record?');" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete Expense">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        No expenses recorded for this filter. Click <strong>"Record Expense"</strong> to log an expenditure.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($expenses->hasPages())
    <div class="p-3 border-top d-flex justify-content-center">
        {{ $expenses->links() }}
    </div>
    @endif
</div>

<!-- Modal: New Category -->
<div class="modal fade" id="newCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('expenses.categories.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold">Add Expense Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Electricity & Water" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Description (Optional)</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Utility bills for shop"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
