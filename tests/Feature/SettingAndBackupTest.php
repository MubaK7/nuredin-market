<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use Tests\TestCase;

class SettingAndBackupTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    public function test_owner_can_view_and_update_settings()
    {
        $owner = $this->getOwner();

        $response = $this->actingAs($owner)->get(route('settings.index'));
        $response->assertStatus(200);
        $response->assertSeeText('Store & System Settings', false);
        $response->assertSeeText('Thermal Paper Roll Width', false);

        $updateResponse = $this->actingAs($owner)->post(route('settings.update'), [
            'shop_name' => 'Nuredin Mini Market (Bole Branch)',
            'currency_symbol' => 'ETB',
            'shop_phone' => '0911000111',
            'shop_address' => 'Addis Ababa, Bole',
            'receipt_paper_width' => '58',
            'receipt_footer' => 'Thank you for your visit!',
            'low_stock_threshold' => 10,
            'cashier_max_discount' => 15,
        ]);

        $updateResponse->assertSessionHasNoErrors();

        // Verify updated setting in cache/DB
        $this->assertEquals('Nuredin Mini Market (Bole Branch)', SystemSetting::get('shop_name'));
        $this->assertEquals('58', SystemSetting::get('receipt_paper_width'));
        $this->assertEquals(10, SystemSetting::get('low_stock_threshold'));
    }

    public function test_owner_can_download_database_backup()
    {
        $owner = $this->getOwner();

        $response = $this->actingAs($owner)->get(route('settings.backup'));
        $response->assertStatus(200);
        $this->assertStringContainsString('nuredin_backup_', $response->headers->get('content-disposition'));
    }

    public function test_cashier_is_forbidden_from_settings_and_backup()
    {
        $cashier = $this->getCashier();

        $response = $this->actingAs($cashier)->get(route('settings.index'));
        $response->assertStatus(403);

        $responseBackup = $this->actingAs($cashier)->get(route('settings.backup'));
        $responseBackup->assertStatus(403);
    }
}
