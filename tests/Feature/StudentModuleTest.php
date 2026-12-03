<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function studentUser(string $number = '2023-0001'): User
    {
        $user = User::where('username', $number)->firstOrFail();
        $user->forceFill(['must_change_password' => false])->save();

        return $user;
    }

    public function test_guest_student_staff_and_admin_access_boundaries(): void
    {
        $this->get('/student')->assertRedirect('/student/login');
        $this->get('/student/profile')->assertRedirect('/student/login');
        $this->get('/student/academics')->assertRedirect('/student/login');

        $student = $this->studentUser();
        $this->actingAs($student)->get('/student')->assertOk();
        $this->actingAs($student)->get('/student/profile')->assertOk();
        $this->actingAs($student)->get('/student/profile/edit')->assertOk();
        $this->actingAs($student)->get('/student/academics')->assertOk();
        $this->actingAs($student)->get('/staff/students')->assertForbidden();
        $this->actingAs(User::where('username', 'registrar1')->first())->get('/student')->assertForbidden();
        $this->actingAs(User::where('username', 'admin')->first())->get('/student')->assertForbidden();
    }

    public function test_inactive_and_temporary_password_accounts_keep_existing_workflows(): void
    {
        $student = $this->studentUser();
        $student->forceFill(['is_active' => false])->save();
        $this->actingAs($student)->get('/student')->assertRedirect('/login');

        $student->forceFill(['is_active' => true, 'must_change_password' => true])->save();
        $this->actingAs($student)->get('/student/profile')->assertRedirect('/change-password');
    }

    public function test_profile_and_dashboard_show_only_the_authenticated_students_information(): void
    {
        $student = $this->studentUser();
        $this->actingAs($student)->get('/student')->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private')
            ->assertSee('Dela Cruz, Juan Santos')->assertSee('2023-0001')->assertSee('BSIT')->assertSee('2nd Year')->assertSee('2-A');
        $this->actingAs($student)->get('/student/profile')->assertOk()
            ->assertSee('Indang, Cavite')->assertSee('Bachelor of Science in Information Technology');
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'student_profile_viewed', 'user_id' => $student->id,
            'subject_type' => Student::class, 'subject_id' => $student->student->id,
        ]);

        $other = Student::where('student_number', '2023-0002')->firstOrFail();
        $this->actingAs($student)->get('/student/profile/'.$other->id)->assertNotFound();
        $this->actingAs($student)->put('/student/profile/'.$other->id, ['address' => 'tampered'])->assertNotFound();
    }

    public function test_student_can_update_only_permitted_contact_fields_and_change_is_logged(): void
    {
        $user = $this->studentUser();
        $student = $user->student;
        $this->actingAs($user)->put('/student/profile', [
            'contact_number' => '0999 123 4567', 'address' => 'Trece Martires, Cavite',
            'emergency_contact' => 'Parent - 0918 222 3333', 'student_number' => '9999-9999',
            'first_name' => 'Attacker', 'sex' => 'Female', 'course_id' => 2,
            'year_level_id' => 1, 'section_id' => null, 'enrollment_status' => 'Graduated',
            'date_enrolled' => '2020-01-01', 'role' => 'admin', 'is_active' => false,
            'password_hash' => 'compromised', 'email' => 'other@example.com',
        ])->assertRedirect('/student/profile')->assertSessionHasNoErrors();

        $fresh = $student->fresh();
        $this->assertSame('0999 123 4567', $fresh->contact_number);
        $this->assertSame('Trece Martires, Cavite', $fresh->address);
        $this->assertSame('Parent - 0918 222 3333', $fresh->emergency_contact);
        $this->assertSame('2023-0001', $fresh->student_number);
        $this->assertSame('Juan', $fresh->first_name);
        $this->assertSame('Male', $fresh->sex);
        $this->assertSame('Enrolled', $fresh->enrollment_status);
        $this->assertSame('Juan', $user->fresh()->student->first_name);
        $this->assertSame('student', $user->fresh()->role);
        $this->assertTrue($user->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'student_profile_updated', 'user_id' => $user->id,
            'subject_type' => Student::class, 'subject_id' => $student->id,
        ]);
    }

    public function test_profile_rejects_invalid_permitted_fields(): void
    {
        $user = $this->studentUser();
        $this->actingAs($user)->from('/student/profile/edit')->put('/student/profile', [
            'contact_number' => str_repeat('1', 21), 'address' => str_repeat('a', 256),
            'emergency_contact' => str_repeat('b', 151),
        ])->assertRedirect('/student/profile/edit')->assertSessionHasErrors(['contact_number', 'address', 'emergency_contact']);
        $this->assertSame('Indang, Cavite', $user->student->fresh()->address);
    }

    public function test_academic_records_are_scoped_to_student_and_read_only(): void
    {
        $user = $this->studentUser();
        $response = $this->actingAs($user)->get('/student/academics')->assertOk()->assertSee('ITEC 50')->assertSee('1.50');
        $this->assertStringNotContainsString('COSC 55', $response->getContent());
        $this->assertFalse(method_exists($user->student, 'updateGrade'));
        $this->assertSame(404, $this->actingAs($user)->put('/student/academics/1', ['grade' => 5])->getStatusCode());
        $this->assertDatabaseHas('grades', ['student_id' => $user->student->id, 'grade' => 1.50]);
        $this->assertSame(0, ActivityLog::where('user_id', $user->id)->where('action', 'grade_updated')->count());
    }

    public function test_shared_layout_has_student_navigation_and_existing_password_page(): void
    {
        $user = $this->studentUser();
        $this->actingAs($user)->get('/student')->assertOk()
            ->assertSee('My profile')->assertSee('Academic information')->assertSee('cvsu-logo.png')
            ->assertDontSee('Change password')->assertDontSee('Quick access')
            ->assertDontSee('Register student')->assertDontSee('Courses &amp; sections');
        $this->actingAs($user)->get('/student/profile')->assertOk()->assertSee('Change password')->assertSee('Edit contact information');
        $this->actingAs($user)->get('/change-password')->assertOk()->assertSee('Current password')
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');
    }

    public function test_student_staff_and_admin_login_use_the_shared_cvsu_branding(): void
    {
        $this->get('/student/login')->assertOk()->assertSee('Cavite State University')
            ->assertSee('Student Information System')->assertSee('cvsu-logo.png')
            ->assertDontSee('Republic of the Philippines')->assertDontSee('College of Engineering and Information Technology');
        $this->get('/login')->assertOk()->assertSee('Cavite State University')
            ->assertSee('Student Information System')->assertSee('cvsu-logo.png')
            ->assertSee('Access your records, schedules and grades in one secure place.')
            ->assertDontSee('CvSU CEIT SIS')->assertSee('Log in | CvSU SIS');
    }

    public function test_student_logout_invalidates_session_and_switching_accounts_shows_fresh_data(): void
    {
        $first = $this->studentUser('2023-0001');
        $this->actingAs($first)->get('/student')->assertOk()->assertSee('2023-0001');
        $this->post('/logout')->assertRedirect('/student/login')
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');
        $this->assertGuest();
        $this->get('/student')->assertRedirect('/student/login');

        $second = User::where('username', '2023-0002')->firstOrFail();
        $second->forceFill(['must_change_password' => false])->save();
        $this->post('/login', ['username' => '2023-0002', 'password' => 'Student@12345'])->assertRedirect('/dashboard');
        $this->get('/student')->assertOk()
            ->assertSee('2023-0002')->assertSee('Maria')->assertDontSee('2023-0001')->assertDontSee('Juan');
    }
}
