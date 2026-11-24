@extends('layouts.auth')

@section('title', 'Sign In')

@section('content')
<div class="d-flex justify-content-center">
    <div class="auth-card">
        <div class="auth-header">
            <div class="d-inline-flex align-items-center justify-content-center bg-warning text-dark rounded-circle mb-3 p-3" style="width: 58px; height: 58px;">
                <i class="bi bi-shop fs-3"></i>
            </div>
            <h4 class="fw-bold mb-1">Nuredin Mini Market</h4>
            <p class="text-white-50 small mb-0">Management System &middot; Addis Ababa</p>
        </div>

        <div class="auth-body">
            @if(session('status'))
                <div class="alert alert-info py-2 small mb-3">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->has('login'))
                <div class="alert alert-danger py-2 small mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    {{ $errors->first('login') }}
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="login" class="form-label fw-semibold text-secondary small">Username or Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary"><i class="bi bi-person"></i></span>
                        <input type="text" name="login" id="login" class="form-control" value="{{ old('login') }}" placeholder="Enter your username" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold text-secondary small">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label text-secondary small" for="remember">
                            Remember this device
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm" style="background-color: #0c2333; border-color: #0c2333;">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to System
                </button>
            </form>

            <div class="mt-4 p-3 bg-light rounded-3 border">
                <div class="small fw-bold text-secondary mb-1"><i class="bi bi-key-fill text-warning me-1"></i> Default System Accounts:</div>
                <div class="d-flex justify-content-between text-muted small py-1 border-bottom">
                    <span><strong>Owner:</strong> <code>owner</code></span>
                    <span>Password: <code>password123</code></span>
                </div>
                <div class="d-flex justify-content-between text-muted small pt-1">
                    <span><strong>Cashier:</strong> <code>cashier</code></span>
                    <span>Password: <code>password123</code></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('togglePasswordIcon');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            toggleIcon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }
</script>
@endsection
