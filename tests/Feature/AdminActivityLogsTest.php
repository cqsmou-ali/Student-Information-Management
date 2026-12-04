<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminActivityLogsTest extends TestCase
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

    public function test_admin_can_list_recorded_activities_and_combine_search_role_type_module_and_dates(): void
    {
        $student = Student::where('student_number', '2023-0001')->firstOrFail();
        ActivityLog::forceCreate([
            'user_id' => $this->staff->id, 'role' => 'staff', 'action' => 'student_updated',
            'details' => 'Updated student details', 'subject_type' => Student::class, 'subject_id' => $student->id,
            'field_changes' => ['email' => ['from' => 'old@example.edu', 'to' => 'new@example.edu']], 'created_at' => '2026-05-10 09:00:00',
        ]);
        $target = ActivityLog::latest('id')->firstOrFail();
        $this->assertSame('2026-05-10', $target->created_at->format('Y-m-d'));
        ActivityLog::forceCreate([
            'user_id' => $this->staff->id, 'role' => 'staff', 'action' => 'report_generated',
            'details' => 'Generated report', 'created_at' => '2026-05-12 09:00:00',
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/activity-logs?' . http_build_query([
            'q' => 'registrar1', 'role' => 'staff', 'action' => 'student_updated', 'module' => 'students',
            'date_from' => '2026-05-10', 'date_to' => '2026-05-10',
        ]));
        $response->assertOk()->assertSee('Updated student details')->assertSee('Student #'.$student->id)
            ->assertSee('Student records')->assertDontSee('Generated report');
        $this->assertSame(1, $response->viewData('logs')->total());
        $this->get('/admin/activity-logs?q=Rosa')->assertOk()->assertSee('Updated student details');
    }

    public function test_activity_details_show_audit_changes_and_redact_authentication_secrets(): void
    {
        $student = Student::firstOrFail();
        ActivityLog::record('student_updated', 'Profile updated; password=do-not-show token=also-secret', $this->staff->id, 'staff', $student, [
            'email' => ['from' => 'old@example.edu', 'to' => 'new@example.edu'],
            'password_hash' => ['from' => 'old-hash', 'to' => 'new-hash'],
            'remember_token' => ['from' => 'old-token', 'to' => 'new-token'],
        ]);
        $log = ActivityLog::latest('id')->firstOrFail();

        $response = $this->actingAs($this->admin)->get("/admin/activity-logs/{$log->id}");
        $response->assertOk()->assertSee('Staff / Registrar')->assertSee('Student #'.$student->id)
            ->assertSee('Previous value')->assertSee('old@example.edu')->assertSee('[redacted]')
            ->assertDontSee('do-not-show')->assertDontSee('also-secret')->assertDontSee('old-hash')->assertDontSee('new-token');
    }

    public function test_new_activity_timestamps_are_stored_utc_and_displayed_in_philippine_time(): void
    {
        $before = now('UTC');
        ActivityLog::record('report_generated', 'New Philippine time activity', $this->staff->id, 'staff');
        $created = ActivityLog::where('details', 'New Philippine time activity')->latest('id')->firstOrFail();
        $rawUtc = DB::table('activity_logs')->where('id', $created->id)->value('created_at');
        $this->assertLessThanOrEqual(2, Carbon::parse($rawUtc, 'UTC')->diffInSeconds($before));

        // A UTC timestamp just before midnight must appear on the next Philippine calendar day.
        $log = ActivityLog::forceCreate([
            'user_id' => $this->staff->id,
            'role' => 'staff',
            'action' => 'report_generated',
            'details' => 'Near Philippine midnight',
            'created_at' => '2026-12-03 16:05:09',
        ]);
        $this->assertSame('Asia/Manila', config('app.timezone'));
        $this->assertSame('+00:00', config('database.connections.mysql.timezone'));
        $this->assertSame('2026-12-04 00:05:09', $log->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('Asia/Manila', $log->created_at->timezoneName);

        $activityText = $created->created_at->format('M j, Y g:i:s A \\P\\H\\T');
        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSee('New Philippine time activity')->assertSee($activityText);
        $this->get('/admin/activity-logs')->assertOk()->assertSee($activityText)->assertSee('New Philippine time activity');
        $this->get('/admin/activity-logs/'.$created->id)->assertOk()->assertSee($activityText);
        $nearMidnightText = $log->created_at->format('M j, Y g:i:s A \\P\\H\\T');
        $this->get('/admin/activity-logs?date_from=2026-12-04&date_to=2026-12-04')
            ->assertOk()->assertSee($nearMidnightText)->assertSee('Near Philippine midnight');
        $this->get('/admin/activity-logs/'.$log->id)->assertOk()->assertSee($nearMidnightText);
    }

    public function test_activity_list_paginates_and_has_a_clear_empty_state(): void
    {
        for ($i = 0; $i < 27; $i++) {
            ActivityLog::record('access_denied', 'Attempted protected page ' . $i, $this->staff->id, 'staff');
        }
        $response = $this->actingAs($this->admin)->get('/admin/activity-logs')->assertOk()->assertSee('Page 1 of 2');
        $this->assertSame(27, $response->viewData('logs')->total());
        $this->get('/admin/activity-logs?action=student_updated')->assertOk()->assertSee('No activity matches the selected filters');
    }

    public function test_activity_logs_are_read_only_and_only_administrators_can_view_them(): void
    {
        ActivityLog::record('student_viewed', 'Viewed student', $this->staff->id, 'staff');
        $log = ActivityLog::latest('id')->firstOrFail();
        $this->actingAs($this->admin)->put("/admin/activity-logs/{$log->id}", ['details' => 'tampered'])->assertStatus(405);
        $this->delete("/admin/activity-logs/{$log->id}")->assertStatus(405);
        $this->assertDatabaseHas('activity_logs', ['id' => $log->id, 'details' => 'Viewed student']);
        $this->assertFalse($log->update(['details' => 'tampered']));
        $this->assertFalse($log->delete());

        $this->actingAs($this->staff)->get('/admin/activity-logs')->assertForbidden();
        $this->get("/admin/activity-logs/{$log->id}")->assertForbidden();
        $student = User::where('username', '2023-0001')->firstOrFail();
        $student->forceFill(['must_change_password' => false])->save();
        $this->actingAs($student)->get('/admin/activity-logs')->assertForbidden();
    }
}
