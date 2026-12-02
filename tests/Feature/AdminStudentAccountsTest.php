<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStudentAccountsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('username', 'admin')->firstOrFail();
    }

    public function test_account_management_is_admin_only(): void
    {
        $student = Student::firstOrFail();
        $staff = User::where('role', 'staff')->firstOrFail();
        $learner = $student->user;
        $learner->forceFill(['must_change_password' => false])->save();

        foreach ([$staff, $learner] as $user) {
            $this->actingAs($user)->get('/admin/students')->assertForbidden();
            $this->actingAs($user)->patch("/admin/students/{$student->id}/account-status", ['is_active' => 0])->assertForbidden();
        }
    }

    public function test_admin_can_search_filter_view_edit_and_change_account_status(): void
    {
        $this->actingAs($this->admin)->get('/admin/students?q=2023-0001&status=active')
            ->assertOk()->assertSee('Juan')->assertSee('2023-0001')->assertDontSee('2023-0002');

        $student = Student::where('student_number', '2023-0001')->firstOrFail();
        $this->actingAs($this->admin)->get("/admin/students/{$student->id}")->assertOk()->assertSee('Account status')->assertSee('Active');
        $this->actingAs($this->admin)->get("/admin/students/{$student->id}/edit")->assertOk()->assertSee('loaded_at', false);

        $this->actingAs($this->admin)->patch("/admin/students/{$student->id}/account-status", ['is_active' => 0])->assertRedirect();
        $this->assertFalse($student->user->fresh()->is_active);
        $this->actingAs($this->admin)->get('/admin/students?status=inactive')->assertSee('2023-0001');
        $this->actingAs($this->admin)->patch("/admin/students/{$student->id}/account-status", ['is_active' => 1])->assertRedirect();
        $this->assertTrue($student->user->fresh()->is_active);
    }

    public function test_admin_can_create_student_account_with_one_time_temporary_password(): void
    {
        $section = \App\Models\Section::firstOrFail();
        $response = $this->actingAs($this->admin)->post('/admin/students', [
            'student_number' => '2026-0123', 'first_name' => 'Liza', 'middle_name' => null, 'last_name' => 'Dela Cruz',
            'birthdate' => '2006-02-14', 'sex' => 'Female', 'email' => 'liza.2026@student.cvsu.edu.ph',
            'course_id' => $section->course_id, 'year_level_id' => $section->year_level_id, 'section_id' => $section->id,
            'enrollment_status' => 'Enrolled', 'date_enrolled' => '2026-08-10',
        ]);

        $student = Student::where('student_number', '2026-0123')->firstOrFail();
        $response->assertRedirect("/admin/students/{$student->id}")->assertSessionHas('temp_password');
        $this->assertSame('student', $student->user->role);
        $this->assertTrue($student->user->must_change_password);
        $this->assertTrue(Hash::check(session('temp_password') ? \Illuminate\Support\Facades\Crypt::decryptString(session('temp_password')) : '', $student->user->password_hash));
    }
}
