<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    public function test_user_roles_table_shows_only_a_mask_and_safe_password_status_for_each_role(): void
    {
        $student = User::where('username', '2023-0001')->firstOrFail();
        $accounts = collect([$this->admin, $this->staff, $student]);
        $passwords = ['Admin@12345', 'Staff@12345', 'Student@12345'];
        foreach ($accounts as $index => $account) {
            $this->assertTrue(Hash::check($passwords[$index], $account->password_hash));
        }

        $response = $this->actingAs($this->admin)->get('/admin/users')->assertOk()
            ->assertSee('Password')->assertSee('Password status')->assertSee('••••••••')
            ->assertSee('Configured')->assertSee('Must Change Password')->assertSee('data-password-hash-toggle')
            ->assertSee('data-password-hash-url');
        $listedAccounts = $response->viewData('users')->getCollection();
        $this->assertEqualsCanonicalizing(['admin', 'staff', 'student'], $listedAccounts->pluck('role')->unique()->values()->all());

        foreach ($accounts as $account) {
            $listed = $listedAccounts->firstWhere('id', $account->id);
            $this->assertNotNull($listed);
            $this->assertArrayNotHasKey('password_hash', $listed->getAttributes());
            $this->assertTrue((bool) $listed->has_configured_password);
            $response->assertDontSee($account->password_hash);
        }
        foreach ($passwords as $password) {
            $response->assertDontSee($password);
        }

        $detail = $this->get('/admin/users/'.$student->id)->assertOk()->assertSee('••••••••')
            ->assertSee('Must Change Password');
        $managedUser = $detail->viewData('managedUser');
        $this->assertArrayNotHasKey('password_hash', $managedUser->getAttributes());
        $detail->assertDontSee($student->password_hash)->assertDontSee('Student@12345');
    }

    public function test_admin_can_explicitly_retrieve_a_hash_without_exposing_it_in_the_table(): void
    {
        $hash = $this->staff->password_hash;
        $page = $this->actingAs($this->admin)->get('/admin/users')->assertOk();
        $page->assertDontSee($hash)->assertDontSee('Staff@12345');

        $response = $this->postJson('/admin/users/'.$this->staff->id.'/password-hash');
        $response->assertOk()->assertExactJson(['hash' => $hash]);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('Staff@12345', $response->getContent());
        $this->assertTrue(Hash::check('Staff@12345', $this->staff->fresh()->password_hash));
    }

    public function test_only_admins_can_retrieve_password_hashes(): void
    {
        $student = User::where('username', '2023-0001')->firstOrFail();
        $student->forceFill(['must_change_password' => false])->save();
        $url = '/admin/users/'.$this->staff->id.'/password-hash';

        $this->postJson($url)->assertUnauthorized();
        $this->actingAs($this->staff)->postJson($url)->assertForbidden();
        $this->actingAs($student)->postJson($url)->assertForbidden();
    }

    public function test_user_roles_table_marks_accounts_without_a_configured_password(): void
    {
        $account = User::create([
            'username' => 'no-password',
            'email' => 'no-password@cvsu.edu.ph',
            'password_hash' => '',
            'role' => 'staff',
        ]);
        DB::table('users')->where('id', $account->id)->update(['password_hash' => '']);

        $response = $this->actingAs($this->admin)->get('/admin/users')->assertOk()
            ->assertSee('no-password')->assertSee('Not configured');
        $listed = $response->viewData('users')->getCollection()->firstWhere('id', $account->id);
        $this->assertFalse((bool) $listed->has_configured_password);
        $this->assertArrayNotHasKey('password_hash', $listed->getAttributes());
        $this->assertStringNotContainsString('password_hash', $response->getContent());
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
