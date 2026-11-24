@extends('layouts.app')

@section('title', 'Excel Product Import')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h3 class="fw-bold mb-1">Import Products from Excel / CSV</h3>
                <p class="text-secondary small mb-0">Digitize product records from notebooks and Excel spreadsheets safely.</p>
            </div>
            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Products
            </a>
        </div>

        <div class="content-card mb-4">
            <div class="content-card-header bg-light">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-info-circle text-primary"></i>
                    <span>Template Instructions & Guidelines</span>
                </h5>
                <a href="{{ route('products.import.template') }}" class="btn btn-sm btn-outline-primary fw-semibold">
                    <i class="bi bi-download me-1"></i> Download Template (.csv)
                </a>
            </div>
            <div class="content-card-body">
                <p class="small text-secondary mb-3">To ensure accurate digitizing without corrupting stock or pricing, your spreadsheet columns must match this exact format:</p>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm small mb-0 text-center">
                        <thead class="table-secondary">
                            <tr>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Unit</th>
                                <th>Purchase Price</th>
                                <th>Selling Price</th>
                                <th>Initial Stock</th>
                                <th>Minimum Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Chef Cooking Oil 5L</td>
                                <td>Food & Groceries</td>
                                <td>bottle</td>
                                <td>1100.00</td>
                                <td>1250.00</td>
                                <td>25</td>
                                <td>5</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="content-card">
            <div class="content-card-body p-4 text-center">
                <form action="{{ route('products.import.preview') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="p-5 border border-2 border-dashed rounded-3 bg-light mb-3">
                        <i class="bi bi-cloud-arrow-up text-primary" style="font-size: 3rem;"></i>
                        <h5 class="fw-bold mt-2">Upload Completed Excel or CSV Spreadsheet</h5>
                        <p class="text-muted small">Supports .xlsx, .xls, and .csv files up to 10MB</p>
                        <input type="file" name="file" class="form-control w-75 mx-auto mt-3" accept=".xlsx,.xls,.csv" required>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('products.index') }}" class="btn btn-light border px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-bold" style="background-color: #0c2333;">
                            <i class="bi bi-eye me-1"></i> Preview & Validate File
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
