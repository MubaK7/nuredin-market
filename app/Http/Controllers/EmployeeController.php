<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = User::withCount('sales')->latest()->paginate(15);
        return view('employees.index', compact('employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'nullable|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:50',
            'role' => ['required', Rule::in(['owner', 'cashier'])],
            'password' => 'required|string|min:6',
        ]);

        $employee = User::create([
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        AuditLog::log('employee_create', "Registered employee '{$employee->name}' ({$employee->role})", $employee);

        return redirect()->route('employees.index')->with('success', "Employee {$employee->name} registered successfully.");
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable|string|max:50',
            'role' => ['required', Rule::in(['owner', 'cashier'])],
            'is_active' => 'required|boolean',
        ]);

        $oldValues = $user->toArray();
        $user->update([
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        AuditLog::log('employee_update', "Updated employee details for '{$user->name}'", $user, $oldValues, $user->toArray());

        return back()->with('success', "Employee information updated.");
    }

    public function toggleStatus(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $statusStr = $user->is_active ? 'activated' : 'deactivated';
        AuditLog::log('employee_status_toggle', "Employee '{$user->name}' was {$statusStr}.", $user);

        return back()->with('success', "Employee account {$statusStr}.");
    }

    public function resetPassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user->password = Hash::make($validated['password']);
        $user->save();

        AuditLog::log('employee_password_reset', "Reset password for user '{$user->name}'", $user);

        return back()->with('success', "Password for {$user->name} reset successfully.");
    }
}
