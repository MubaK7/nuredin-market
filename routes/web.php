<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DailyClosingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Nuredin Mini Market Management System Routes
|--------------------------------------------------------------------------
*/

// Health Check Endpoint (Render & Uptime Monitors)
Route::get('/health', function () {
    return response('OK', 200)->header('Content-Type', 'text/plain');
});

// Language Switcher (English & Amharic)
Route::get('/lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'am'])) {
        session(['locale' => $locale]);
    }
    return redirect()->back();
})->name('lang.switch');

// Authentication Routes (Guest Only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // POS & Counter Routes (Cashier & Owner)
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::get('/pos/search', [PosController::class, 'search'])->name('pos.search');
    Route::post('/pos/sale', [PosController::class, 'store'])->name('pos.store');
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');

    // Daily Closings (Owner and Cashier)
    Route::get('/closings', [DailyClosingController::class, 'index'])->name('closings.index');
    Route::get('/closings/create', [DailyClosingController::class, 'create'])->name('closings.create');
    Route::post('/closings', [DailyClosingController::class, 'store'])->name('closings.store');

    // Owner-Only Management Routes
    Route::middleware('role:owner')->group(function () {
        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Products & Catalog
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::post('/products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle_status');
        Route::get('/products/{product}/adjust-stock', [ProductController::class, 'adjustStockForm'])->name('products.adjust_stock.form');
        Route::post('/products/{product}/adjust-stock', [ProductController::class, 'processStockAdjustment'])->name('products.adjust_stock.process');

        // Excel & CSV Product Import
        Route::get('/products/import', [ProductController::class, 'showImport'])->name('products.import.show');
        Route::get('/products/import/template', [ProductController::class, 'downloadTemplate'])->name('products.import.template');
        Route::post('/products/import/preview', [ProductController::class, 'previewImport'])->name('products.import.preview');
        Route::post('/products/import/confirm', [ProductController::class, 'confirmImport'])->name('products.import.confirm');

        // Categories & Units
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::post('/categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('categories.toggle_status');
        Route::post('/units', [CategoryController::class, 'storeUnit'])->name('units.store');
        Route::put('/units/{unit}', [CategoryController::class, 'updateUnit'])->name('units.update');

        // Inventory & Stock Movements
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');

        // Purchasing & Restocking
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');

        // Suppliers & Accounts Payable
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::post('/suppliers/{supplier}/payments', [SupplierController::class, 'storePayment'])->name('suppliers.payments.store');

        // Customers & Credit Management
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::post('/customers/{customer}/payments', [CustomerController::class, 'storePayment'])->name('customers.payments.store');
        Route::get('/customers/payments/{payment}/receipt', [CustomerController::class, 'paymentReceipt'])->name('customers.payments.receipt');

        // Operating Expenses
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::post('/expenses/categories', [ExpenseController::class, 'storeCategory'])->name('expenses.categories.store');

        // Financial Reports & Analytics
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

        // Sales Voiding (Owner Only)
        Route::post('/sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');

        // Employees & Administration
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::put('/employees/{user}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::post('/employees/{user}/toggle-status', [EmployeeController::class, 'toggleStatus'])->name('employees.toggle_status');
        Route::post('/employees/{user}/reset-password', [EmployeeController::class, 'resetPassword'])->name('employees.reset_password');

        // Audit Logs & System Activity
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        // System Settings & Database Backup
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/settings/backup', [SettingController::class, 'backup'])->name('settings.backup');
    });
});
