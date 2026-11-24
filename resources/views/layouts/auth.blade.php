<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sign In') | Nuredin Mini Market</title>

    <!-- Early Theme Detection -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('nuredin_theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom Theme Styling -->
    <link href="{{ asset('css/app-custom.css') }}" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #071e30 0%, #0c2d48 50%, #145da0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .auth-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
            overflow: hidden;
            width: 100%;
            max-width: 440px;
            transition: all 0.2s ease;
        }
        [data-theme="dark"] .auth-card {
            background: #121e2d;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6);
            border: 1px solid #1e2f42;
        }
        [data-theme="dark"] .auth-header {
            background-color: #071522;
            border-bottom: 1px solid #1e2f42;
        }
        .auth-header {
            background-color: #0c2333;
            color: #ffffff;
            padding: 2.25rem 2rem 1.75rem;
            text-align: center;
        }
        .auth-body {
            padding: 2rem;
        }
        .auth-theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 999;
        }
    </style>
</head>
<body>
    <div class="auth-theme-toggle">
        <button type="button" class="btn btn-sm btn-dark bg-opacity-50 border-0 rounded-pill px-3 py-1 text-white shadow-sm" onclick="toggleAuthTheme()" id="authThemeBtn">
            <i class="bi bi-moon-stars-fill text-warning me-1" id="authThemeIcon"></i>
            <span id="authThemeLabel" class="small fw-semibold">Dark</span>
        </button>
    </div>

    <div class="container p-3">
        @yield('content')
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function updateAuthThemeUI(theme) {
            const icon = document.getElementById('authThemeIcon');
            const label = document.getElementById('authThemeLabel');
            if (!icon || !label) return;
            if (theme === 'dark') {
                icon.className = 'bi bi-sun-fill text-warning me-1';
                label.textContent = 'Light';
            } else {
                icon.className = 'bi bi-moon-stars-fill text-warning me-1';
                label.textContent = 'Dark';
            }
        }
        function toggleAuthTheme() {
            const current = document.documentElement.getAttribute('data-theme') || 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('nuredin_theme', next);
            updateAuthThemeUI(next);
        }
        document.addEventListener('DOMContentLoaded', function() {
            const theme = document.documentElement.getAttribute('data-theme') || 'light';
            updateAuthThemeUI(theme);
        });
    </script>
</body>
</html>
