<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->seed();

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Reliable security solutions');
    }

    public function test_admin_dashboard_returns_security_metrics(): void
    {
        $this->seed();

        $response = $this->actingAs(User::where('role', 'admin')->first())->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('Admin Dashboard');
        $response->assertSee('Open quote pipeline');
        $response->assertSee('Action Queue');
    }
}
