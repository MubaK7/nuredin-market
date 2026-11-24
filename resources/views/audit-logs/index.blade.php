@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">System Security & Audit Trail</h3>
        <p class="text-secondary small mb-0">Immutable records of user logins, price adjustments, voids, and administrative actions.</p>
    </div>
</div>

<div class="content-card">
    <div class="content-card-header">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-shield-check text-primary"></i>
            <span>Activity Log Trail</span>
        </h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Timestamp</th>
                    <th>Action</th>
                    <th>User</th>
                    <th>Details / Description</th>
                    <th class="pe-3 text-end">IP Address</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td class="ps-3 small text-muted">{{ $log->created_at->format('M d, Y h:i:s A') }}</td>
                    <td>
                        <span class="badge bg-light text-dark border font-monospace text-uppercase">
                            {{ $log->action }}
                        </span>
                    </td>
                    <td class="fw-semibold text-dark">{{ $log->user->name ?? 'System' }}</td>
                    <td class="small">{{ $log->description }}</td>
                    <td class="pe-3 text-end small font-monospace text-muted">{{ $log->ip_address ?? '127.0.0.1' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-5 text-muted">No audit logs recorded yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
    <div class="p-3 border-top d-flex justify-content-center">
        {{ $logs->links() }}
    </div>
    @endif
</div>
@endsection
