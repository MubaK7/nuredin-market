<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_guests_are_redirected_to_login()
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');

        $response = $this->get('/products');
        $response->assertRedirect('/login');

        $response = $this->get('/pos');
        $response->assertRedirect('/login');
    }

    public function test_login_screen_renders()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Nuredin Mini Market');
        $response->assertSee('Sign In');
    }

    public function test_owner_can_login_with_username()
    {
        $response = $this->post('/login', [
            'login' => 'owner',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_cashier_can_login_and_is_redirected_to_pos()
    {
        $response = $this->post('/login', [
            'login' => 'cashier',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/pos');
        $this->assertAuthenticated();
    }

    public function test_invalid_login_is_rejected()
    {
        $response = $this->post('/login', [
            'login' => 'owner',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }
}
