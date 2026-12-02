<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportsTest extends TestCase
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

    public function test_admin_report_displays_actual_student_account_academic_data_and_combined_filters(): void
    {
        $student = Student::where('student_number', '2023-0001')->firstOrFail();
        $student->user->forceFill(['is_active' => false])->save();
        $params = [
            'course_id' => $student->course_id,
            'year_level_id' => $student->year_level_id,
            'section_id' => $student->section_id,
            'account_status' => 'inactive',
            'q' => '2023-0001',
        ];
        $response = $this->actingAs($this->admin)->get('/admin/reports?' . http_build_query($params));
        $response->assertOk()->assertSee('2023-0001')->assertSee($student->fullName())->assertSee($student->course->course_code)
            ->assertSee($student->yearLevel->name)->assertSee($student->section->section_name)->assertSee('Inactive')
            ->assertSee((string) $student->grades()->count())->assertSee('Account status: Inactive')->assertSee('Search: 2023-0001')
            ->assertSee('ITEC 50');
        $this->assertSame(1, $response->viewData('students')->total());

        $this->get('/admin/reports?account_status=active&q=2023-0001')->assertOk()->assertSee('No student records match');
        $this->get('/admin/reports?q=Santos')->assertOk()->assertSee('2023-0001');
        $this->get('/admin/reports?q=2023-0001')->assertOk()->assertSee('2023-0001');
    }

    public function test_admin_report_paginates_and_csv_export_uses_selected_filters(): void
    {
        $first = Student::where('student_number', '2023-0001')->firstOrFail();
        for ($i = 1; $i <= 26; $i++) {
            Student::create([
                'student_number' => sprintf('TEST-%04d', $i), 'first_name' => 'Report', 'middle_name' => null,
                'last_name' => 'Pagination', 'birthdate' => '2005-01-01', 'sex' => 'Female', 'email' => "report{$i}@test.invalid",
                'course_id' => $first->course_id, 'year_level_id' => $first->year_level_id, 'section_id' => $first->section_id,
                'enrollment_status' => 'Enrolled', 'date_enrolled' => '2024-08-12',
            ]);
        }
        $page = $this->actingAs($this->admin)->get('/admin/reports?course_id=' . $first->course_id)->assertOk();
        $this->assertSame(28, $page->viewData('students')->total());
        $this->assertSame(25, $page->viewData('students')->count());
        $page->assertSee('Page 1 of 2');

        $response = $this->get('/admin/reports/export?' . http_build_query(['course_id' => $first->course_id, 'account_status' => 'no_account']));
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $header = str_getcsv(strtok($csv, "\n"));
        $this->assertSame(['Student number', 'Full name', 'Course / program', 'Year level', 'Section', 'Account status', 'Enrollment status', 'Academic records'], $header);
        $this->assertStringContainsString('TEST-0001', $csv);
        $this->assertStringContainsString('No account', $csv);
        $this->assertStringNotContainsString('2023-0001', $csv);

        $withGrade = $this->get('/admin/reports/export?account_status=active&q=2023-0001')->streamedContent();
        $this->assertStringContainsString('ITEC 50', $withGrade);
    }

    public function test_admin_report_is_admin_only_and_existing_staff_reports_stay_available(): void
    {
        $this->actingAs($this->staff)->get('/staff/reports')->assertOk();
        $this->get('/admin/reports')->assertForbidden();
        $this->get('/admin/reports/export')->assertForbidden();
        $student = User::where('username', '2023-0001')->firstOrFail();
        $student->forceFill(['must_change_password' => false])->save();
        $this->actingAs($student)->get('/admin/reports')->assertForbidden();
        $this->get('/admin/reports/export')->assertForbidden();
    }
}
