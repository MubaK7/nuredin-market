@extends('layouts.app')

@section('title', 'Daily Cash Closing')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Daily Cash Closing</h3>
        <p class="text-secondary small mb-0">Reconcile expected cash drawer receipts against actual counted physical cash.</p>
    </div>
    <a href="{{ route('closings.create') }}" class="btn btn-warning fw-bold d-flex align-items-center gap-2">
        <i class="bi bi-calculator"></i>
        <span>Perform End-of-Day Closing</span>
    </a>
</div>

<div class="content-card">
    <div class="content-card-header">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-calendar-check text-primary"></i>
            <span>Daily Reconciliation History</span>
        </h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Closing Date</th>
                    <th>Expected Cash</th>
                    <th>Counted Cash</th>
                    <th>Difference</th>
                    <th>Telebirr Sales</th>
                    <th>Bank Sales</th>
                    <th>Credit Sales</th>
                    <th>Transactions</th>
                    <th class="pe-3 text-end">Closed By</th>
                </tr>
            </thead>
            <tbody>
                @forelse($closings as $c)
                <tr>
                    <td class="ps-3 fw-bold text-dark">{{ $c->date->format('M d, Y') }}</td>
                    <td>ETB {{ number_format($c->expected_cash, 2) }}</td>
                    <td class="fw-semibold">ETB {{ number_format($c->counted_cash, 2) }}</td>
                    <td>
                        @if($c->cash_difference == 0)
                            <span class="badge badge-soft-success">Balanced (0.00)</span>
                        @elseif($c->cash_difference > 0)
                            <span class="badge badge-soft-info">+{{ number_format($c->cash_difference, 2) }} (Over)</span>
                        @else
                            <span class="badge badge-soft-danger">{{ number_format($c->cash_difference, 2) }} (Shortage)</span>
                        @endif
                    </td>
                    <td class="small">ETB {{ number_format($c->telebirr_total, 2) }}</td>
                    <td class="small">ETB {{ number_format($c->bank_total, 2) }}</td>
                    <td class="small">ETB {{ number_format($c->credit_total, 2) }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $c->transactions_count }}</span></td>
                    <td class="pe-3 text-end small">{{ $c->closedByUser->name ?? 'Cashier' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        No daily closings recorded yet. Perform today's closing at the end of the shift.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($closings->hasPages())
    <div class="p-3 border-top d-flex justify-content-center">
        {{ $closings->links() }}
    </div>
    @endif
</div>
@endsection
