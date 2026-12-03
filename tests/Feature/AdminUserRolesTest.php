<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserRolesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('username', 'admin')->firstOrFail();
        $this->staff = User::where('username', 'registrar1')->firstOrFail();
    }

    public function test_admin_can_view_search_filter_and_inspect_user_roles(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/users?role=student&q=2023-0001');
        $response->assertOk()->assertSee('2023-0001')->assertSee('Student')->assertDontSee('registrar2');
        $this->assertSame(1, $response->viewData('users')->total());

        $this->get('/admin/users?q=Rosa')->assertOk()->assertSee('registrar1');
        $this->get('/admin/users?q=registrar1')->assertOk()->assertSee('registrar1');
        $this->get('/admin/users?q=registrar1%40cvsu.edu.ph')->assertOk()->assertSee('registrar1');
        $this->get('/admin/users/' . $this->staff->id)->assertOk()->assertSee('Account details')->assertSee('Staff / Registrar');
    }

    public function test_role_updates_are_validated_audited_and_change_effective_access(): void
    {
        $this->actingAs($this->admin)->patch("/admin/users/{$this->staff->id}/role", ['role' => 'admin'])->assertRedirect("/admin/users/{$this->staff->id}");
        $this->assertSame('admin', $this->staff->fresh()->role);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'user_role_changed', 'subject_type' => User::class, 'subject_id' => $this->staff->id,
        ]);
        $log = ActivityLog::where('action', 'user_role_changed')->firstOrFail();
        $this->assertSame(['from' => 'staff', 'to' => 'admin'], $log->field_changes['role']);

        $this->actingAs($this->staff->fresh())->get('/admin/reports')->assertOk();
        $this->get('/staff')->assertForbidden();

        $this->actingAs($this->admin)->patch("/admin/users/{$this->staff->id}/role", ['role' => 'student'])->assertRedirect();
        $this->actingAs($this->staff->fresh())->get('/student')->assertOk();
        $this->get('/admin')->assertForbidden();
        $this->get('/staff')->assertForbidden();
    }

    public function test_role_changes_cannot_escalate_from_non_admin_or_use_unknown_roles(): void
    {
        $this->actingAs($this->staff)->patch("/admin/users/{$this->staff->id}/role", ['role' => 'admin'])->assertForbidden();
        $this->assertSame('staff', $this->staff->fresh()->role);

        $this->actingAs($this->admin)->patch("/admin/users/{$this->staff->id}/role", ['role' => 'superuser'])->assertSessionHasErrors('role');
        $this->assertSame('staff', $this->staff->fresh()->role);
    }

    public function test_admin_cannot_demote_self_or_the_last_active_administrator(): void
    {
        $this->actingAs($this->admin)->patch("/admin/users/{$this->admin->id}/role", ['role' => 'staff'])
            ->assertRedirect()->assertSessionHasErrors('role');
        $this->assertSame('admin', $this->admin->fresh()->role);

        $this->patch("/admin/users/{$this->admin->id}/role", ['role' => 'student'])->assertSessionHasErrors('role');
        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_staff_and_students_cannot_access_user_role_management(): void
    {
        $this->actingAs($this->staff)->get('/admin/users')->assertForbidden();
        $this->patch("/admin/users/{$this->admin->id}/role", ['role' => 'staff'])->assertForbidden();

        $student = User::where('username', '2023-0001')->firstOrFail();
        $student->forceFill(['must_change_password' => false])->save();
        $this->actingAs($student)->get('/admin/users')->assertForbidden();
        $this->patch("/admin/users/{$this->admin->id}/role", ['role' => 'staff'])->assertForbidden();
    }
}
