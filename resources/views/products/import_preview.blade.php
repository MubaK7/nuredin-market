@extends('layouts.app')

@section('title', 'Spreadsheet Import Preview')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Spreadsheet Import Preview & Validation</h3>
        <p class="text-secondary small mb-0">Verify parsed rows before saving to the database. Duplicates and invalid rows are clearly highlighted.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('products.import.show') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Cancel & Re-upload
        </a>
        @if($stats['valid'] > 0)
        <form action="{{ route('products.import.confirm') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm">
                <i class="bi bi-check2-circle me-1"></i> Confirm Import ({{ $stats['valid'] }} items)
            </button>
        </form>
        @endif
    </div>
</div>

<!-- Validation Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card py-3">
            <div class="stat-title">Total Rows Detected</div>
            <div class="fs-3 fw-bold text-dark">{{ $stats['total'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card py-3 border-success">
            <div class="stat-title">Ready to Import</div>
            <div class="fs-3 fw-bold text-success">{{ $stats['valid'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card py-3 border-warning">
            <div class="stat-title">Duplicates Flagged</div>
            <div class="fs-3 fw-bold text-warning">{{ $stats['duplicates'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card py-3 border-danger">
            <div class="stat-title">Invalid / Missing Data</div>
            <div class="fs-3 fw-bold text-danger">{{ $stats['errors'] }}</div>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="content-card-header">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-table text-primary"></i>
            <span>Parsed Row Details</span>
        </h5>
        <span class="badge bg-light text-dark border">Pre-Import Audit</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Row</th>
                    <th>Status</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th>Purchase Cost</th>
                    <th>Selling Price</th>
                    <th>Initial Stock</th>
                    <th>Min Level</th>
                    <th class="pe-3 text-end">Validation Notes</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                <tr class="{{ $row['status'] === 'duplicate' ? 'table-warning bg-opacity-25' : ($row['status'] === 'error' ? 'table-danger bg-opacity-25' : '') }}">
                    <td class="ps-3 text-muted small">{{ $row['row_number'] }}</td>
                    <td>
                        @if($row['status'] === 'valid')
                            <span class="badge badge-soft-success"><i class="bi bi-check me-1"></i>Valid</span>
                        @elseif($row['status'] === 'duplicate')
                            <span class="badge badge-soft-warning"><i class="bi bi-copy me-1"></i>Duplicate</span>
                        @else
                            <span class="badge badge-soft-danger"><i class="bi bi-x me-1"></i>Invalid</span>
                        @endif
                    </td>
                    <td class="fw-bold text-dark">{{ $row['name'] ?: '— (Missing Name)' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $row['category'] }}</span></td>
                    <td>{{ $row['unit'] }}</td>
                    <td>ETB {{ number_format($row['purchase_price'], 2) }}</td>
                    <td class="fw-bold text-primary">ETB {{ number_format($row['selling_price'], 2) }}</td>
                    <td>{{ $row['initial_stock'] }}</td>
                    <td class="text-muted small">{{ $row['min_stock'] }}</td>
                    <td class="pe-3 text-end">
                        @if(!empty($row['errors']))
                            <div class="small text-danger fw-semibold">
                                {{ implode(', ', $row['errors']) }}
                            </div>
                        @else
                            <span class="small text-success"><i class="bi bi-check2"></i> Passed</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($stats['valid'] > 0)
    <div class="p-3 border-top bg-light d-flex justify-content-between align-items-center">
        <span class="text-muted small">Only the <strong>{{ $stats['valid'] }}</strong> verified rows will be created in the database. Duplicates and invalid rows will be safely omitted.</span>
        <form action="{{ route('products.import.confirm') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm">
                <i class="bi bi-check2-circle me-1"></i> Confirm & Import Now
            </button>
        </form>
    </div>
    @endif
</div>
@endsection
