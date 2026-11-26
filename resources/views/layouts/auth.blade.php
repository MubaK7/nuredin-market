<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('app.auth.sign_in')) | {{ __('app.auth.market_name') }}</title>

    <!-- Early Theme Detection (Zero FOUC) -->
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.25s ease, color 0.25s ease;
            background: radial-gradient(at 0% 0%, #e0e7ff 0px, transparent 50%), radial-gradient(at 100% 100%, #fef3c7 0px, transparent 50%), #f1f5f9;
            color: #0f172a;
        }

        [data-theme="dark"] body {
            background: radial-gradient(circle at 85% 15%, rgba(245, 158, 11, 0.08) 0%, transparent 40%),
                        radial-gradient(circle at 15% 85%, rgba(56, 189, 248, 0.08) 0%, transparent 40%),
                        linear-gradient(135deg, #050811 0%, #0a0f1d 50%, #0d1527 100%);
            color: #f8fafc;
        }

        .auth-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 20px 45px -10px rgba(15, 23, 42, 0.12), 0 0 1px 1px rgba(15, 23, 42, 0.05);
            overflow: hidden;
            width: 100%;
            max-width: 440px;
            transition: all 0.25s ease;
        }

        [data-theme="dark"] .auth-card {
            background: #111a2e;
            border: 1px solid #1f2f4a;
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.8), inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }

        .auth-header {
            background: linear-gradient(135deg, #0c2333 0%, #16384f 100%);
            color: #ffffff;
            padding: 2.25rem 2rem 1.75rem;
            text-align: center;
            border-bottom: 3px solid #f59e0b;
        }

        [data-theme="dark"] .auth-header {
            background: linear-gradient(135deg, #060a14 0%, #0e1628 100%);
            border-bottom: 3px solid #f59e0b;
        }

        .auth-body {
            padding: 2rem;
        }

        .auth-topbar-controls {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 999;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .auth-btn-pill {
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            border-radius: 50rem;
            padding: 0.4rem 1rem;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.825rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .auth-btn-pill:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
            color: #0f172a;
        }

        [data-theme="dark"] .auth-btn-pill {
            background: #142035;
            color: #f8fafc;
            border: 1px solid #243754;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
        }

        [data-theme="dark"] .auth-btn-pill:hover {
            color: #ffffff;
            border-color: #3b557d;
        }

        /* Form styling inside auth */
        .auth-submit-btn {
            background: linear-gradient(135deg, #0c2333 0%, #16384f 100%);
            border: 1px solid #0c2333;
            color: #ffffff;
            font-weight: 700;
            transition: all 0.2s ease;
        }

        .auth-submit-btn:hover {
            background: linear-gradient(135deg, #16384f 0%, #1e4a68 100%);
            border-color: #16384f;
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(12, 35, 51, 0.25);
        }

        [data-theme="dark"] .auth-submit-btn {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            border: 1px solid #d97706;
            color: #000000;
        }

        [data-theme="dark"] .auth-submit-btn:hover {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            box-shadow: 0 4px 20px rgba(245, 158, 11, 0.35);
            color: #000000;
        }

        .auth-info-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1rem;
        }

        [data-theme="dark"] .auth-info-box {
            background: #0b1220;
            border: 1px solid #1f2f4a;
        }
    </style>
</head>
<body>
    <div class="auth-topbar-controls">
        <!-- Language Switcher -->
        <a href="{{ route('lang.switch', app()->getLocale() == 'am' ? 'en' : 'am') }}" class="auth-btn-pill" title="Switch Language (English / አማርኛ)">
            <i class="bi bi-translate text-primary"></i>
            <span>{{ app()->getLocale() == 'am' ? 'English 🇬🇧' : 'አማርኛ 🇪🇹' }}</span>
        </a>

        <!-- Dark / Light Theme Toggle -->
        <button type="button" class="auth-btn-pill" onclick="toggleAuthTheme()" id="authThemeBtn">
            <i class="bi bi-moon-stars-fill text-warning" id="authThemeIcon"></i>
            <span id="authThemeLabel">{{ app()->getLocale() == 'am' ? 'ጨለማ ሞድ' : 'Dark Mode' }}</span>
        </button>
    </div>

    <div class="container p-3">
        @yield('content')
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const isAmharic = {{ app()->getLocale() == 'am' ? 'true' : 'false' }};

        function updateAuthThemeUI(theme) {
            const icon = document.getElementById('authThemeIcon');
            const label = document.getElementById('authThemeLabel');
            if (!icon || !label) return;
            if (theme === 'dark') {
                icon.className = 'bi bi-sun-fill text-warning';
                label.textContent = isAmharic ? 'ብርሃን ሞድ' : 'Light Mode';
            } else {
                icon.className = 'bi bi-moon-stars-fill text-warning';
                label.textContent = isAmharic ? 'ጨለማ ሞድ' : 'Dark Mode';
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
