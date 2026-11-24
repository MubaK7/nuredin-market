<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'shop_name' => SystemSetting::get('shop_name', 'Nuredin Mini Market'),
            'shop_phone' => SystemSetting::get('shop_phone', '+251 91 123 4567'),
            'shop_address' => SystemSetting::get('shop_address', 'Addis Ababa, Ethiopia'),
            'currency_symbol' => SystemSetting::get('currency_symbol', 'ETB'),
            'receipt_paper_width' => SystemSetting::get('receipt_paper_width', '80'),
            'receipt_footer' => SystemSetting::get('receipt_footer', 'Thank you for shopping at Nuredin Mini Market! Please come again.'),
            'low_stock_threshold' => SystemSetting::get('low_stock_threshold', 5),
            'cashier_max_discount' => SystemSetting::get('cashier_max_discount', 10),
            'enable_negative_stock' => SystemSetting::get('enable_negative_stock', false),
        ];

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'shop_name' => 'required|string|max:255',
            'shop_phone' => 'nullable|string|max:50',
            'shop_address' => 'nullable|string|max:255',
            'currency_symbol' => 'required|string|max:10',
            'receipt_paper_width' => 'required|in:58,80',
            'receipt_footer' => 'nullable|string|max:500',
            'low_stock_threshold' => 'required|numeric|min:1',
            'cashier_max_discount' => 'required|numeric|min:0|max:100',
            'enable_negative_stock' => 'nullable|boolean',
        ]);

        SystemSetting::set('shop_name', $validated['shop_name'], 'string', 'general', 'Shop store name');
        SystemSetting::set('shop_phone', $validated['shop_phone'] ?? '', 'string', 'general', 'Customer care phone');
        SystemSetting::set('shop_address', $validated['shop_address'] ?? '', 'string', 'general', 'Physical store location');
        SystemSetting::set('currency_symbol', $validated['currency_symbol'], 'string', 'general', 'Base currency symbol');
        SystemSetting::set('receipt_paper_width', $validated['receipt_paper_width'], 'string', 'pos', 'Thermal paper width in mm');
        SystemSetting::set('receipt_footer', $validated['receipt_footer'] ?? '', 'string', 'pos', 'Receipt footer message');
        SystemSetting::set('low_stock_threshold', (float) $validated['low_stock_threshold'], 'decimal', 'inventory', 'Default low stock alert trigger');
        SystemSetting::set('cashier_max_discount', (float) $validated['cashier_max_discount'], 'decimal', 'pos', 'Maximum allowed cashier percentage discount');
        SystemSetting::set('enable_negative_stock', $request->has('enable_negative_stock'), 'boolean', 'inventory', 'Allow POS to sell beyond stock');

        AuditLog::log('settings_update', 'Updated store configuration and POS printer settings.');

        return back()->with('success', 'Store configuration and POS settings updated successfully.');
    }

    public function backup(): BinaryFileResponse
    {
        $dbPath = database_path('database.sqlite');

        if (!file_exists($dbPath)) {
            abort(404, "Database file not found for backup.");
        }

        $timestamp = date('Ymd_His');
        $filename = "nuredin_backup_{$timestamp}.sqlite";

        AuditLog::log('database_backup', "Downloaded manual database snapshot: {$filename}");

        return response()->download($dbPath, $filename, [
            'Content-Type' => 'application/x-sqlite3',
        ]);
    }
}
