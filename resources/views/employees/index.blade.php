@extends('layouts.app')

@section('title', 'Employee Management')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Employees & Access Control</h3>
        <p class="text-secondary small mb-0">Manage shop staff credentials, role-based backend authorization, and account states.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#newEmployeeModal">
            <i class="bi bi-person-plus"></i>
            <span>Register New Staff</span>
        </button>
    </div>
</div>

<div class="content-card">
    <div class="content-card-header d-flex justify-content-between align-items-center">
        <h5 class="content-card-title fs-6">
            <i class="bi bi-people text-primary"></i>
            <span>Staff Directory</span>
        </h5>
        <span class="badge bg-light text-dark border">{{ $employees->total() }} accounts</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th class="ps-3">Name</th>
                    <th>Username</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Account Status</th>
                    <th class="text-center">Sales Processed</th>
                    <th class="pe-3 text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($employees as $emp)
                <tr>
                    <td class="ps-3 fw-bold text-dark">{{ $emp->name }}</td>
                    <td class="font-monospace text-primary fw-semibold">{{ $emp->username }}</td>
                    <td class="font-monospace small text-secondary">{{ $emp->phone ?? '—' }}</td>
                    <td>
                        <span class="badge {{ $emp->role === 'owner' ? 'bg-dark' : 'bg-warning text-dark' }} text-uppercase">
                            {{ $emp->role }}
                        </span>
                    </td>
                    <td>
                        @if($emp->is_active)
                            <span class="badge badge-soft-success">Active</span>
                        @else
                            <span class="badge badge-soft-danger">Deactivated</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge bg-light text-dark border">{{ $emp->sales_count }} sales</span>
                    </td>
                    <td class="pe-3 text-end">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-light border py-1 px-2" data-bs-toggle="modal" data-bs-target="#editEmpModal-{{ $emp->id }}" title="Edit Info">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button type="button" class="btn btn-light border py-1 px-2" data-bs-toggle="modal" data-bs-target="#pwdEmpModal-{{ $emp->id }}" title="Reset Password">
                                <i class="bi bi-key"></i>
                            </button>
                            @if($emp->id !== auth()->id())
                            <form action="{{ route('employees.toggle_status', $emp) }}" method="POST" class="d-inline" onsubmit="return confirm('Change active status for {{ $emp->name }}?');">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $emp->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} py-1 px-2" title="{{ $emp->is_active ? 'Deactivate' : 'Activate' }}">
                                    <i class="bi {{ $emp->is_active ? 'bi-person-x' : 'bi-person-check' }}"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>

                <!-- Modal: Edit Employee -->
                <div class="modal fade" id="editEmpModal-{{ $emp->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('employees.update', $emp) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title fs-6 fw-bold">Edit Staff: {{ $emp->name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body text-start">
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" value="{{ $emp->name }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                                        <input type="text" name="username" class="form-control font-monospace" value="{{ $emp->username }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Phone Number</label>
                                        <input type="text" name="phone" class="form-control" value="{{ $emp->phone }}">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Email Address (Optional)</label>
                                        <input type="email" name="email" class="form-control" value="{{ $emp->email }}">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">System Role <span class="text-danger">*</span></label>
                                        <select name="role" class="form-select" {{ $emp->id === auth()->id() ? 'disabled' : '' }}>
                                            <option value="cashier" {{ $emp->role === 'cashier' ? 'selected' : '' }}>Cashier / Employee (Sales & Receipts only)</option>
                                            <option value="owner" {{ $emp->role === 'owner' ? 'selected' : '' }}>Owner / Administrator (Full System Access)</option>
                                        </select>
                                        @if($emp->id === auth()->id())
                                        <input type="hidden" name="role" value="owner">
                                        @endif
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Account Status</label>
                                        <select name="is_active" class="form-select">
                                            <option value="1" {{ $emp->is_active ? 'selected' : '' }}>Active</option>
                                            <option value="0" {{ !$emp->is_active ? 'selected' : '' }}>Deactivated / Suspended</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-sm btn-primary">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Modal: Reset Password -->
                <div class="modal fade" id="pwdEmpModal-{{ $emp->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('employees.reset_password', $emp) }}" method="POST">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title fs-6 fw-bold">Reset Password: {{ $emp->name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body text-start">
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">New Password <span class="text-danger">*</span></label>
                                        <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                                        <input type="password" name="password_confirmation" class="form-control" placeholder="Re-type new password" required>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-sm btn-warning fw-bold">Update Password</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($employees->hasPages())
    <div class="p-3 border-top d-flex justify-content-center">
        {{ $employees->links() }}
    </div>
    @endif
</div>

<!-- Modal: New Employee -->
<div class="modal fade" id="newEmployeeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('employees.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold">Register New Staff Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Dawit Kebede" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Login Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control font-monospace" placeholder="e.g. dawit" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="e.g. 0911223344">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Address (Optional)</label>
                        <input type="email" name="email" class="form-control" placeholder="e.g. dawit@nuredinmarket.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">System Role <span class="text-danger">*</span></label>
                        <select name="role" class="form-select" required>
                            <option value="cashier" selected>Cashier / Employee (Sales & Receipts only)</option>
                            <option value="owner">Owner / Administrator (Full System Access)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Initial Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Save Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
