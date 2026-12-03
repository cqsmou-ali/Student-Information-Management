<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class AdminStudentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('username', 'admin')->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        $section = Section::firstOrFail();

        return array_merge([
            'student_number' => '2026-0199',
            'first_name' => 'Alyssa',
            'middle_name' => 'Mae',
            'last_name' => 'Navarro',
            'birthdate' => '2006-04-12',
            'sex' => 'Female',
            'email' => 'alyssa.navarro@student.cvsu.edu.ph',
            'contact_number' => '0917 123 4567',
            'address' => 'Indang, Cavite',
            'emergency_contact' => 'Parent - 0918 000 1111',
            'course_id' => $section->course_id,
            'year_level_id' => $section->year_level_id,
            'section_id' => $section->id,
            'enrollment_status' => 'Enrolled',
            'date_enrolled' => '2026-08-10',
        ], $overrides);
    }

    private function version(Student $student): array
    {
        return ['loaded_at' => $student->fresh()->editVersion()];
    }

    public function test_admin_student_management_pages_render(): void
    {
        $student = Student::firstOrFail();

        $this->actingAs($this->admin)->get('/admin/students')->assertOk()->assertSee('Manage students');
        $this->actingAs($this->admin)->get('/admin/students/create')->assertOk()->assertSee('Add student')
            ->assertSee('data-dependent-sections')->assertSee('Select a course and year level first');
        $this->actingAs($this->admin)->get("/admin/students/{$student->id}")->assertOk()->assertSee($student->student_number);
        $this->actingAs($this->admin)->get("/admin/students/{$student->id}/edit")->assertOk()->assertSee('Reason for change');
        $this->actingAs($this->admin)->get("/admin/students/{$student->id}/enrollment")->assertOk()
            ->assertSee('Enrollment information')->assertSee('data-dependent-sections')
            ->assertSee('value="'.$student->section_id.'" selected', false);
    }

    public function test_only_admin_can_open_and_change_admin_student_records(): void
    {
        $staff = User::where('username', 'registrar1')->firstOrFail();
        $studentUser = User::where('username', '2023-0001')->firstOrFail();
        $studentUser->forceFill(['must_change_password' => false])->save();
        $student = $studentUser->student;

        foreach (['/admin/students', '/admin/students/create', "/admin/students/{$student->id}"] as $url) {
            $this->actingAs($staff)->get($url)->assertForbidden();
            $this->actingAs($studentUser)->get($url)->assertForbidden();
        }

        $this->actingAs($staff)->post('/admin/students', $this->payload())->assertForbidden();
        $this->actingAs($studentUser)->delete("/admin/students/{$student->id}")->assertForbidden();
    }

    public function test_admin_can_register_student_and_create_forced_password_change_account(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/students', $this->payload());
        $student = Student::where('student_number', '2026-0199')->firstOrFail();
        $response->assertRedirect("/admin/students/{$student->id}");

        $user = $student->user;
        $this->assertSame('student', $user->role);
        $this->assertSame('2026-0199', $user->username);
        $this->assertTrue($user->must_change_password);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'student_registered',
            'role' => 'admin',
            'subject_type' => Student::class,
            'subject_id' => $student->id,
        ]);

        $temporary = Crypt::decryptString(session('temp_password'));
        $this->actingAs($this->admin)->get("/admin/students/{$student->id}")
            ->assertOk()
            ->assertSee($temporary)
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');
    }

    public function test_admin_can_update_student_profile_and_login_email(): void
    {
        $student = Student::where('student_number', '2023-0001')->firstOrFail();
        $data = $student->only(['first_name', 'middle_name', 'last_name', 'sex', 'email', 'contact_number', 'address', 'emergency_contact']);
        $data['birthdate'] = $student->birthdate->format('Y-m-d');
        $data['first_name'] = 'Juan Miguel';
        $data['email'] = 'juan.miguel@student.cvsu.edu.ph';
        $data['change_reason'] = 'Correction based on submitted birth certificate';

        $this->actingAs($this->admin)
            ->put("/admin/students/{$student->id}", $data + $this->version($student))
            ->assertRedirect("/admin/students/{$student->id}");

        $this->assertSame('Juan Miguel', $student->fresh()->first_name);
        $this->assertSame('juan.miguel@student.cvsu.edu.ph', $student->user->fresh()->email);
        $this->assertDatabaseHas('activity_logs', ['action' => 'student_updated', 'role' => 'admin']);
    }

    public function test_admin_cannot_change_identity_without_a_reason_or_submit_stale_edits(): void
    {
        $student = Student::where('student_number', '2023-0001')->firstOrFail();
        $data = $student->only(['first_name', 'middle_name', 'last_name', 'sex', 'email', 'contact_number', 'address', 'emergency_contact']);
        $data['birthdate'] = $student->birthdate->format('Y-m-d');
        $data['last_name'] = 'Reyes';

        $this->actingAs($this->admin)
            ->put("/admin/students/{$student->id}", $data + $this->version($student))
            ->assertSessionHasErrors('change_reason');

        $opened = $this->version($student);
        $this->travel(3)->seconds();
        $student->fresh()->update(['contact_number' => '0999 222 3333']);
        $data['change_reason'] = 'Correction verified by registrar';

        $this->actingAs($this->admin)
            ->put("/admin/students/{$student->id}", $data + $opened)
            ->assertSessionHasErrors('loaded_at');

        $this->assertSame('Juan', $student->fresh()->first_name);
        $this->assertSame('0999 222 3333', $student->fresh()->contact_number);
    }

    public function test_admin_can_update_enrollment_but_mismatched_section_is_rejected(): void
    {
        $student = Student::where('student_number', '2023-0001')->firstOrFail();
        $target = Section::where('course_id', '!=', $student->course_id)->firstOrFail();
        $payload = [
            'course_id' => $target->course_id,
            'year_level_id' => $target->year_level_id,
            'section_id' => $target->id,
            'enrollment_status' => 'LOA',
            'date_enrolled' => '2023-08-14',
        ];

        $this->actingAs($this->admin)
            ->put("/admin/students/{$student->id}/enrollment", $payload + $this->version($student))
            ->assertRedirect("/admin/students/{$student->id}");

        $this->assertSame('LOA', $student->fresh()->enrollment_status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'enrollment_updated', 'role' => 'admin']);

        $bad = $payload;
        $bad['section_id'] = Section::where('course_id', '!=', $target->course_id)->firstOrFail()->id;
        $this->actingAs($this->admin)
            ->put("/admin/students/{$student->id}/enrollment", $bad + $this->version($student))
            ->assertSessionHasErrors('section_id');
    }

    public function test_admin_search_and_filters_work(): void
    {
        $this->actingAs($this->admin)->get('/admin/students?q=Maria')
            ->assertOk()->assertSee('2023-0002')->assertDontSee('2023-0001');

        $this->actingAs($this->admin)->get('/admin/students?q=%25')
            ->assertOk()->assertSee('No students match your search.');

        $this->actingAs($this->admin)->get('/admin/students?status=Graduated')
            ->assertOk()->assertSee('No students match your search.');
    }

    public function test_delete_archives_record_deactivates_login_and_keeps_academic_history(): void
    {
        $student = Student::where('student_number', '2023-0001')->firstOrFail();
        $studentId = $student->id;
        $userId = $student->user_id;
        $gradeCount = $student->grades()->count();

        $this->actingAs($this->admin)
            ->delete("/admin/students/{$student->id}")
            ->assertRedirect('/admin/students')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('students', ['id' => $studentId, 'is_deleted' => true]);
        $this->assertDatabaseHas('users', ['id' => $userId, 'is_active' => false]);
        $this->assertSame($gradeCount, $student->grades()->count());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'student_deleted',
            'role' => 'admin',
            'subject_type' => Student::class,
            'subject_id' => $studentId,
        ]);

        $this->actingAs($this->admin)->get("/admin/students/{$studentId}")->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/students')->assertDontSee('2023-0001');
    }
}
