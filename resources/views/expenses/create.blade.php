@extends('layouts.app')

@section('title', 'Record Operating Expense')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Record Operating Expense</h3>
        <p class="text-secondary small mb-0">Record shop operating costs for accurate net profit and P&L calculations.</p>
    </div>
    <div>
        <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Expenses
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="content-card">
            <div class="content-card-header">
                <h5 class="content-card-title fs-6">
                    <i class="bi bi-wallet2 text-primary"></i>
                    <span>Expense Details</span>
                </h5>
            </div>
            <div class="p-4">
                <form action="{{ route('expenses.store') }}" method="POST">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Expense Category <span class="text-danger">*</span></label>
                            <select name="expense_category_id" class="form-select @error('expense_category_id') is-invalid @enderror" required>
                                <option value="">-- Choose Category --</option>
                                @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('expense_category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                                @endforeach
                            </select>
                            @error('expense_category_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Expense Date <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control @error('date') is-invalid @enderror" 
                                   value="{{ old('date', date('Y-m-d')) }}" required>
                            @error('date')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Amount (ETB) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">ETB</span>
                                <input type="number" step="0.01" min="0.01" name="amount" 
                                       class="form-control fw-bold fs-5 text-danger @error('amount') is-invalid @enderror" 
                                       placeholder="0.00" value="{{ old('amount') }}" required>
                            </div>
                            @error('amount')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                                <option value="cash" {{ old('payment_method') == 'cash' ? 'selected' : '' }}>Cash Drawer</option>
                                <option value="telebirr" {{ old('payment_method') == 'telebirr' ? 'selected' : '' }}>Telebirr</option>
                                <option value="bank" {{ old('payment_method') == 'bank' ? 'selected' : '' }}>Bank Transfer (CBE / Awash)</option>
                            </select>
                            @error('payment_method')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Receipt # / Invoice Reference (Optional)</label>
                            <input type="text" name="receipt_reference" class="form-control" 
                                   placeholder="e.g. Electric bill receipt #98234 or Landlord rent receipt" value="{{ old('receipt_reference') }}">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Description / Purpose</label>
                            <textarea name="description" class="form-control" rows="3" 
                                      placeholder="Explain the expenditure (e.g. Monthly shop rent payment for Meskerem, or 5 bundles of plastic bags)">{{ old('description') }}</textarea>
                        </div>

                        <div class="col-12 mt-4 pt-2 border-top d-flex justify-content-end gap-2">
                            <a href="{{ route('expenses.index') }}" class="btn btn-light border">Cancel</a>
                            <button type="submit" class="btn btn-primary fw-semibold px-4">
                                <i class="bi bi-check2-circle me-1"></i> Save Expense
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
