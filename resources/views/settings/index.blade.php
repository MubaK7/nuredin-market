@extends('layouts.app')

@section('title', 'Store & System Settings')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Store & System Settings</h3>
        <p class="text-secondary small mb-0">Configure store metadata, thermal receipt formats, inventory thresholds, and database backups.</p>
    </div>
    <div>
        <a href="{{ route('settings.backup') }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-2">
            <i class="bi bi-database-down"></i>
            <span>Download Database Backup</span>
        </a>
    </div>
</div>

<form action="{{ route('settings.update') }}" method="POST">
    @csrf

    <div class="row g-4">
        <!-- Left: General Store & POS Settings -->
        <div class="col-lg-7">
            <!-- Business Profile Card -->
            <div class="content-card mb-4">
                <div class="content-card-header">
                    <h5 class="content-card-title fs-6">
                        <i class="bi bi-shop text-primary"></i>
                        <span>Business Identity & Contact</span>
                    </h5>
                </div>
                <div class="p-3">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Store / Business Name <span class="text-danger">*</span></label>
                            <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $settings['shop_name']) }}" required>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Currency Symbol <span class="text-danger">*</span></label>
                            <input type="text" name="currency_symbol" class="form-control font-monospace" value="{{ old('currency_symbol', $settings['currency_symbol']) }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Store Contact Phone</label>
                            <input type="text" name="shop_phone" class="form-control" value="{{ old('shop_phone', $settings['shop_phone']) }}">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Physical Location / Address</label>
                            <input type="text" name="shop_address" class="form-control" value="{{ old('shop_address', $settings['shop_address']) }}">
                        </div>
                    </div>
                </div>
            </div>

            <!-- POS & Thermal Printer Settings -->
            <div class="content-card mb-4">
                <div class="content-card-header">
                    <h5 class="content-card-title fs-6">
                        <i class="bi bi-printer text-primary"></i>
                        <span>POS Counter & Thermal Printer</span>
                    </h5>
                </div>
                <div class="p-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Thermal Paper Roll Width <span class="text-danger">*</span></label>
                            <select name="receipt_paper_width" class="form-select">
                                <option value="80" {{ $settings['receipt_paper_width'] == '80' ? 'selected' : '' }}>80mm Standard Thermal Paper (Recommended)</option>
                                <option value="58" {{ $settings['receipt_paper_width'] == '58' ? 'selected' : '' }}>58mm Compact Receipt Paper</option>
                            </select>
                            <small class="text-muted" style="font-size: 0.75rem;">Adjust according to your installed POS printer paper roll.</small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Cashier Max Discount Limit (%) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="1" min="0" max="100" name="cashier_max_discount" class="form-control" 
                                       value="{{ old('cashier_max_discount', $settings['cashier_max_discount']) }}" required>
                                <span class="input-group-text">%</span>
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">Protects business by capping cashier discounts without owner override.</small>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Receipt Footer Message</label>
                            <textarea name="receipt_footer" class="form-control" rows="2">{{ old('receipt_footer', $settings['receipt_footer']) }}</textarea>
                            <small class="text-muted" style="font-size: 0.75rem;">Prints at the very bottom of every customer receipt.</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Inventory Threshold Settings -->
            <div class="content-card mb-4">
                <div class="content-card-header">
                    <h5 class="content-card-title fs-6">
                        <i class="bi bi-box-seam text-primary"></i>
                        <span>Inventory Controls</span>
                    </h5>
                </div>
                <div class="p-3">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Default Low-Stock Threshold <span class="text-danger">*</span></label>
                            <input type="number" step="1" min="1" name="low_stock_threshold" class="form-control" 
                                   value="{{ old('low_stock_threshold', $settings['low_stock_threshold']) }}" required>
                            <small class="text-muted" style="font-size: 0.75rem;">Products below this level trigger dashboard warning badges.</small>
                        </div>

                        <div class="col-md-6 d-flex align-items-center">
                            <div class="form-check form-switch mt-3">
                                <input class="form-check-input" type="checkbox" name="enable_negative_stock" id="negStockSwitch" value="1" 
                                       {{ $settings['enable_negative_stock'] ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold ms-2" for="negStockSwitch">
                                    Allow Sales Beyond Available Stock
                                </label>
                                <small class="text-muted d-block" style="font-size: 0.75rem;">
                                    If disabled (default), cashier is blocked from checkout when stock is 0.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-4">
                <button type="submit" class="btn btn-primary fw-semibold px-4 py-2">
                    <i class="bi bi-check2-circle me-1"></i> Save Store Settings
                </button>
            </div>
        </div>

        <!-- Right: Backup, Security & Disaster Recovery -->
        <div class="col-lg-5">
            <!-- Database Backup Card -->
            <div class="content-card mb-4 border-start border-4 border-primary">
                <div class="content-card-header">
                    <h5 class="content-card-title fs-6">
                        <i class="bi bi-shield-lock-fill text-primary"></i>
                        <span>Database Backup & Protection</span>
                    </h5>
                </div>
                <div class="p-3">
                    <p class="small text-secondary mb-3">
                        Protect Nuredin Mini Market against computer hardware failures, power surges, or disk crashes by regularly saving offline copies.
                    </p>

                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <div class="d-flex align-items-center gap-3">
                            <div class="fs-2 text-primary">
                                <i class="bi bi-database-check"></i>
                            </div>
                            <div>
                                <span class="fw-bold d-block small">Instant Database Snapshot</span>
                                <small class="text-muted">Generates a complete SQLite snapshot file containing all sales, inventory, customers, and financial audit logs.</small>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('settings.backup') }}" class="btn btn-primary w-100 py-2 fw-semibold mb-3">
                        <i class="bi bi-download me-1"></i> Download Database Backup File (.sqlite)
                    </a>

                    <div class="alert alert-info py-2 small mb-0" style="font-size: 0.8rem;">
                        <i class="bi bi-info-circle me-1"></i>
                        <strong>Owner Best Practice:</strong> Plug in a USB thumb drive once a week and download a backup file to keep in your wallet or at home.
                    </div>
                </div>
            </div>

            <!-- Disaster Recovery Steps Card -->
            <div class="content-card">
                <div class="content-card-header">
                    <h5 class="content-card-title fs-6">
                        <i class="bi bi-arrow-clockwise text-success"></i>
                        <span>Disaster Recovery Guide</span>
                    </h5>
                </div>
                <div class="p-3">
                    <ol class="small text-secondary ps-3 mb-0" style="line-height: 1.6;">
                        <li class="mb-2"><strong>If the shop computer crashes:</strong> Install XAMPP / PHP on the replacement computer.</li>
                        <li class="mb-2"><strong>Clone or copy the application:</strong> Copy the system folder to the new computer.</li>
                        <li class="mb-2"><strong>Restore database:</strong> Copy your downloaded <code>nuredin_backup_*.sqlite</code> file into <code>database/database.sqlite</code>.</li>
                        <li><strong>Launch:</strong> Run <code>php artisan serve</code> and log in with your existing owner username and password. All past sales, debts, and inventory are completely restored.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
