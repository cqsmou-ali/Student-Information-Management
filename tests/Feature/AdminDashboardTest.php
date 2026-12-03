<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_dashboard_shows_existing_system_summaries(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Administrator dashboard')
            ->assertSee('Registered students')
            ->assertSee('Currently enrolled')
            ->assertSee('Staff accounts')
            ->assertSee('Courses / programs')
            ->assertSee('Students by course')
            ->assertSee('Recent system activity')
            ->assertSee('Recently registered students')
            ->assertSee('Academic summary')
            ->assertSee('Juan');
    }

    public function test_admin_dashboard_shows_recent_activity_actor_and_details(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        ActivityLog::record('admin_dashboard_test', 'Test activity visible on the administrator dashboard', $admin->id, 'admin');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Admin Dashboard Test')
            ->assertSee('Test activity visible on the administrator dashboard')
            ->assertSee('admin');
    }

    public function test_non_admin_roles_cannot_open_admin_dashboard(): void
    {
        $staff = User::where('username', 'registrar1')->firstOrFail();
        $student = User::where('username', '2023-0001')->firstOrFail();
        $student->forceFill(['must_change_password' => false])->save();

        $this->actingAs($staff)->get('/admin')->assertForbidden();
        $this->actingAs($student)->get('/admin')->assertForbidden();
    }
}
