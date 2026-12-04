<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModulesIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_navigation_and_all_five_module_routes_render_together(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $navigation = $this->actingAs($admin)->get('/admin')->assertOk();
        foreach (['/admin/students', '/admin/academics', '/admin/reports', '/admin/users', '/admin/activity-logs'] as $url) {
            $navigation->assertSee($url, false);
            $this->get($url)->assertOk();
        }
    }
}
