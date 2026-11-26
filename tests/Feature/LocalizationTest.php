<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_default_locale_is_english()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Sign In to System');
        $response->assertSee('Nuredin Mini Market');
    }

    public function test_can_switch_locale_to_amharic()
    {
        $response = $this->get(route('lang.switch', 'am'));
        $response->assertRedirect();
        $response->assertSessionHas('locale', 'am');

        $amResponse = $this->withSession(['locale' => 'am'])->get('/login');
        $amResponse->assertStatus(200);
        $amResponse->assertSee('ኑረዲን ሚኒ ማርኬት');
        $amResponse->assertSee('የተጠቃሚ ስም ወይም ኢሜይል');
        $amResponse->assertSee('ወደ ሲስተሙ ግባ');
    }

    public function test_can_switch_locale_back_to_english()
    {
        $response = $this->withSession(['locale' => 'am'])->get(route('lang.switch', 'en'));
        $response->assertRedirect();
        $response->assertSessionHas('locale', 'en');

        $enResponse = $this->withSession(['locale' => 'en'])->get('/login');
        $enResponse->assertStatus(200);
        $enResponse->assertSee('Nuredin Mini Market');
        $enResponse->assertSee('Sign In to System');
    }

    public function test_invalid_locale_is_ignored()
    {
        $response = $this->get(route('lang.switch', 'fr'));
        $response->assertRedirect();
        $response->assertSessionMissing('locale');
    }

    public function test_authenticated_dashboard_renders_in_amharic()
    {
        $owner = User::where('role', 'owner')->first();

        $response = $this->actingAs($owner)
            ->withSession(['locale' => 'am'])
            ->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('የንግድ አጠቃላይ እይታ');
        $response->assertSee('የዛሬ ሽያጭ');
    }
}
