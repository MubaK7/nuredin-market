@extends('layouts.app')

@section('title', 'Stock Movements')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Inventory & Stock Movement Audit</h3>
        <p class="text-secondary small mb-0">Every stock increase, decrease, damage, or adjustment is permanently logged with reason and user.</p>
    </div>
</div>

<div class="content-card">
    <div class="content-card-header">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-clock-history text-primary"></i>
            <span>Recorded Stock Movements</span>
        </h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Date & Time</th>
                    <th>Product</th>
                    <th>Movement Type</th>
                    <th>Change Quantity</th>
                    <th>Stock Before</th>
                    <th>Stock After</th>
                    <th>Reason / Reference</th>
                    <th class="pe-3 text-end">Recorded By</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $m)
                <tr>
                    <td class="ps-3 small text-muted">{{ $m->created_at->format('M d, Y h:i A') }}</td>
                    <td class="fw-bold text-dark">{{ $m->product->name ?? 'Unknown Product' }}</td>
                    <td>
                        @switch($m->type)
                            @case('sale')
                                <span class="badge bg-danger bg-opacity-10 text-danger">Sale Deduction</span>
                                @break
                            @case('purchase')
                                <span class="badge bg-success bg-opacity-10 text-success">Purchase Stock</span>
                                @break
                            @case('initial_stock')
                                <span class="badge bg-info bg-opacity-10 text-info text-dark">Initial Digitization</span>
                                @break
                            @case('adjustment_add')
                                <span class="badge bg-primary bg-opacity-10 text-primary">Manual Addition</span>
                                @break
                            @case('adjustment_sub')
                                <span class="badge bg-warning bg-opacity-10 text-dark">Manual Reduction</span>
                                @break
                            @case('damaged')
                                <span class="badge bg-danger">Damaged Goods</span>
                                @break
                            @case('expired')
                                <span class="badge bg-secondary">Expired</span>
                                @break
                            @default
                                <span class="badge bg-light text-dark border">{{ ucfirst($m->type) }}</span>
                        @endswitch
                    </td>
                    <td class="fw-bold {{ $m->quantity > 0 ? 'text-success' : 'text-danger' }}">
                        {{ $m->quantity > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($m->quantity, 3), '0'), '.') }} {{ $m->product->unit->symbol ?? '' }}
                    </td>
                    <td class="text-secondary small">{{ rtrim(rtrim(number_format($m->stock_before, 3), '0'), '.') }}</td>
                    <td class="fw-semibold text-dark">{{ rtrim(rtrim(number_format($m->stock_after, 3), '0'), '.') }}</td>
                    <td class="small text-muted">{{ $m->reason }}</td>
                    <td class="pe-3 text-end small fw-semibold">{{ $m->user->name ?? 'System' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        No stock movement logs recorded yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($movements->hasPages())
    <div class="p-3 border-top d-flex justify-content-center">
        {{ $movements->links() }}
    </div>
    @endif
</div>
@endsection
