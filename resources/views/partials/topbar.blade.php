<nav class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="topbar-date d-none d-md-flex">
            <i class="bi bi-geo-alt-fill text-danger"></i>
            <span>{{ __('app.common.addis_ababa') }}: <strong id="live-ethiopia-time">{{ now('Africa/Addis_Ababa')->format('h:i A') }}</strong></span>
            <span class="text-muted ms-1">({{ now('Africa/Addis_Ababa')->format('l, M d, Y') }})</span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 gap-md-3">
        <!-- Live Online / Offline Network Badge -->
        <div id="connectivity-status" class="connectivity-pill online">
            <span class="connectivity-dot"></span>
            <span id="connectivity-label">{{ __('app.common.online') }}</span>
        </div>

        <!-- Language Switcher Dropdown (English & Amharic) -->
        <div class="dropdown">
            <button class="btn btn-sm btn-light border d-flex align-items-center gap-2 shadow-sm px-2 dropdown-toggle theme-toggle-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('app.common.language') }}">
                <i class="bi bi-translate text-primary"></i>
                <span class="small fw-semibold">{{ app()->getLocale() == 'am' ? 'አማርኛ 🇪🇹' : 'English 🇬🇧' }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width: 150px;">
                <li>
                    <a class="dropdown-item d-flex align-items-center justify-content-between small py-2 {{ app()->getLocale() == 'en' ? 'active fw-bold' : '' }}" href="{{ route('lang.switch', 'en') }}">
                        <span>🇬🇧 English</span>
                        @if(app()->getLocale() == 'en') <i class="bi bi-check-lg text-success"></i> @endif
                    </a>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center justify-content-between small py-2 {{ app()->getLocale() == 'am' ? 'active fw-bold' : '' }}" href="{{ route('lang.switch', 'am') }}">
                        <span>🇪🇹 አማርኛ (Amharic)</span>
                        @if(app()->getLocale() == 'am') <i class="bi bi-check-lg text-success"></i> @endif
                    </a>
                </li>
            </ul>
        </div>

        <!-- Dark / Light Theme Toggle -->
        <button type="button" class="btn btn-sm btn-light border d-flex align-items-center gap-2 shadow-sm px-2 theme-toggle-btn" id="themeToggleBtn" title="Toggle Light / Dark Mode" onclick="toggleTheme()">
            <i class="bi bi-moon-stars-fill text-warning fs-6" id="themeIcon"></i>
            <span class="d-none d-md-inline small fw-semibold" id="themeLabel">{{ app()->getLocale() == 'am' ? __('app.common.dark_mode') : 'Dark Mode' }}</span>
        </button>

        <!-- Quick POS Shortcut -->
        <a href="{{ route('pos.index') }}" class="btn btn-warning btn-sm fw-bold px-3 d-flex align-items-center gap-2 shadow-sm">
            <i class="bi bi-cart-fill"></i>
            <span class="d-none d-sm-inline">{{ __('app.nav.open_pos') }}</span>
        </a>

        <!-- User Dropdown -->
        <div class="dropdown">
            <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center gap-2 border" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-person-circle fs-6"></i>
                <span class="d-none d-sm-inline fw-semibold">{{ auth()->user()->username }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><h6 class="dropdown-header">{{ auth()->user()->name }} ({{ ucfirst(auth()->user()->role) }})</h6></li>
                <li><hr class="dropdown-divider"></li>
                @if(auth()->user()->isOwner())
                <li><a class="dropdown-item" href="{{ route('settings.index') }}"><i class="bi bi-gear me-2"></i>{{ __('app.nav.settings') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('audit-logs.index') }}"><i class="bi bi-shield-check me-2"></i>{{ __('app.nav.audit_logs') }}</a></li>
                <li><hr class="dropdown-divider"></li>
                @endif
                <li>
                    <form action="{{ route('logout') }}" method="POST" id="logout-form">
                        @csrf
                        <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#logoutModal">
                            <i class="bi bi-box-arrow-right me-2"></i>{{ __('app.nav.sign_out') }}
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Sign Out Confirmation Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fs-6 fw-bold" id="logoutModalLabel">{{ __('app.common.confirm_logout') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3 text-secondary">
                {{ __('app.common.logout_question') }}
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">{{ __('app.common.cancel') }}</button>
                <button type="button" class="btn btn-sm btn-danger px-3" onclick="document.getElementById('logout-form').submit();">{{ __('app.nav.sign_out') }}</button>
            </div>
        </div>
    </div>
</div>
