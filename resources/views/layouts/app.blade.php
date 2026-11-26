<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('app.nav.dashboard')) | {{ __('app.auth.market_name') }}</title>

    <!-- PWA Manifest & Mobile Meta -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0c2333">

    <!-- Early Theme Detection & Application (Prevents FOUC) -->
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

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    @stack('styles')
</head>
<body>
    <div class="d-flex" id="wrapper">
        <!-- Sidebar Navigation -->
        @include('partials.sidebar')

        <!-- Main Content Area -->
        <div id="page-content-wrapper">
            <!-- Topbar Navigation -->
            @include('partials.topbar')

            <!-- Sticky Offline Alert Banner -->
            <div id="offline-sticky-banner" class="alert alert-warning border-0 rounded-0 mb-0 py-2 text-center small fw-semibold d-none" role="alert">
                <i class="bi bi-wifi-off me-1"></i> {{ __('app.common.offline_banner') }}
            </div>

            <!-- Dynamic Body Content -->
            <main class="container-fluid px-3 px-md-4 py-4 flex-grow-1">
                @include('partials.alerts')
                @yield('content')
            </main>

            <!-- Application Footer -->
            <footer class="bg-white border-top py-3 px-4 text-center text-sm-start d-flex flex-column flex-sm-row justify-content-between align-items-center text-secondary small">
                <div>
                    &copy; {{ date('Y') }} <strong>{{ __('app.auth.market_name') }}</strong> &middot; {{ __('app.common.addis_ababa') }}, Ethiopia
                </div>
                <div class="mt-2 mt-sm-0">
                    <span class="badge bg-light text-dark border">{{ __('app.common.version') }}</span>
                </div>
            </footer>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Core App JS -->
    <script>
        const isAmharic = {{ app()->getLocale() == 'am' ? 'true' : 'false' }};

        // Mobile Sidebar Toggle
        const sidebarToggle = document.getElementById('sidebarToggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('sidebar-wrapper').classList.toggle('toggled');
            });
        }

        // Live Network Online / Offline Detection
        function updateOnlineStatus() {
            const statusPill = document.getElementById('connectivity-status');
            const statusLabel = document.getElementById('connectivity-label');
            const offlineBanner = document.getElementById('offline-sticky-banner');
            if (navigator.onLine) {
                if (statusPill) statusPill.className = 'connectivity-pill online';
                if (statusLabel) statusLabel.textContent = isAmharic ? 'መስመር ላይ' : 'Online';
                if (offlineBanner) offlineBanner.classList.add('d-none');
            } else {
                if (statusPill) statusPill.className = 'connectivity-pill offline';
                if (statusLabel) statusLabel.textContent = isAmharic ? 'ከመስመር ውጭ (Local)' : 'Offline (Local)';
                if (offlineBanner) offlineBanner.classList.remove('d-none');
            }
        }
        window.addEventListener('online', updateOnlineStatus);
        window.addEventListener('offline', updateOnlineStatus);
        updateOnlineStatus();

        // Register Progressive Web App Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then(reg => console.log('PWA Service Worker registered:', reg.scope))
                    .catch(err => console.log('Service Worker registration failed:', err));
            });
        }

        // Live Addis Ababa clock updater
        function updateClock() {
            const clockEl = document.getElementById('live-ethiopia-time');
            if (!clockEl) return;
            const now = new Date();
            // Time in UTC + 3 (Africa/Addis_Ababa)
            const utc = now.getTime() + (now.getTimezoneOffset() * 60000);
            const addisTime = new Date(utc + (3600000 * 3));
            let hours = addisTime.getHours();
            const minutes = String(addisTime.getMinutes()).padStart(2, '0');
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12;
            clockEl.textContent = `${hours}:${minutes} ${ampm}`;
        }
        setInterval(updateClock, 30000);

        // Theme Toggle Controller (Light <-> Dark)
        function updateThemeToggleUI(theme) {
            const icon = document.getElementById('themeIcon');
            const label = document.getElementById('themeLabel');
            const btn = document.getElementById('themeToggleBtn');
            if (!icon || !label) return;

            if (theme === 'dark') {
                icon.className = 'bi bi-sun-fill text-warning fs-6';
                label.textContent = isAmharic ? 'ብርሃን ሞድ' : 'Light Mode';
                if (btn) btn.title = isAmharic ? 'ወደ ብርሃን ሞድ ቀይር' : 'Switch to Daytime Light Mode';
            } else {
                icon.className = 'bi bi-moon-stars-fill text-warning fs-6';
                label.textContent = isAmharic ? 'ጨለማ ሞድ' : 'Dark Mode';
                if (btn) btn.title = isAmharic ? 'ወደ ጨለማ ሞድ ቀይር' : 'Switch to Evening Dark Mode';
            }
        }

        function toggleTheme() {
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
            const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', nextTheme);
            localStorage.setItem('nuredin_theme', nextTheme);
            updateThemeToggleUI(nextTheme);
            window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: nextTheme } }));
        }

        // Initialize toggle button state on load
        document.addEventListener('DOMContentLoaded', function() {
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
            updateThemeToggleUI(currentTheme);
        });
    </script>

    @stack('scripts')
</body>
</html>
