<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\ActivityLog;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Models\YearLevel;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAcademicManagementTest extends TestCase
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

    public function test_admin_can_manage_courses_year_levels_and_sections(): void
    {
        $this->actingAs($this->admin)->get('/admin/academics')->assertOk()->assertSee('Courses and programs')->assertSee('Year levels')->assertSee('Sections');
        $this->post('/admin/courses', ['course_code' => 'BSBA', 'course_name' => 'Bachelor of Science in Business Administration', 'description' => 'Business program'])
            ->assertRedirect();
        $course = Course::where('course_code', 'BSBA')->firstOrFail();
        $this->get("/admin/courses/{$course->id}")->assertOk()->assertSee('BSBA');
        $this->put("/admin/courses/{$course->id}", ['course_code' => 'BSBA', 'course_name' => 'Business Administration', 'description' => null])->assertRedirect();
        $this->assertSame('Business Administration', $course->fresh()->course_name);

        $this->post('/admin/year-levels', ['name' => 'Foundation Year'])->assertRedirect();
        $year = YearLevel::where('name', 'Foundation Year')->firstOrFail();
        $this->put("/admin/year-levels/{$year->id}", ['name' => 'Preparatory Year'])->assertRedirect();
        $this->assertSame('Preparatory Year', $year->fresh()->name);

        $this->post('/admin/sections', ['section_name' => 'A-1', 'course_id' => $course->id, 'year_level_id' => $year->id])->assertRedirect();
        $section = Section::where('section_name', 'A-1')->firstOrFail();
        $this->assertSame($course->id, $section->course_id);
        $this->assertSame($year->id, $section->year_level_id);
        $this->put("/admin/sections/{$section->id}", ['section_name' => 'A-2', 'course_id' => $course->id, 'year_level_id' => $year->id])->assertRedirect();
        $this->assertSame('A-2', $section->fresh()->section_name);
    }

    public function test_duplicate_course_year_and_scoped_section_values_are_rejected(): void
    {
        $this->actingAs($this->admin)->post('/admin/courses', ['course_code' => 'BSIT', 'course_name' => 'Duplicate'])->assertSessionHasErrors('course_code');
        $this->post('/admin/year-levels', ['name' => '1st Year'])->assertSessionHasErrors('name');
        $section = Section::firstOrFail();
        $this->post('/admin/sections', ['section_name' => $section->section_name, 'course_id' => $section->course_id, 'year_level_id' => $section->year_level_id])->assertSessionHasErrors('section_name');
        // Same label is allowed under a different course/year combination.
        $otherCourse = Course::where('id', '!=', $section->course_id)->firstOrFail();
        $this->post('/admin/sections', ['section_name' => 'UNIQUE', 'course_id' => $otherCourse->id, 'year_level_id' => $section->year_level_id])->assertSessionHasNoErrors();
    }

    public function test_deactivation_preserves_student_relationships_and_filters_records(): void
    {
        $student = Student::where('student_number', '2023-0001')->firstOrFail();
        $course = $student->course;
        $section = $student->section;
        $this->actingAs($this->admin)->patch("/admin/courses/{$course->id}/status", ['is_active' => 0])->assertRedirect();
        $this->patch("/admin/sections/{$section->id}/status", ['is_active' => 0])->assertRedirect();
        $this->assertFalse($course->fresh()->is_active);
        $this->assertFalse($section->fresh()->is_active);
        $this->assertSame($course->id, $student->fresh()->course_id);
        $this->assertSame($section->id, $student->fresh()->section_id);
        $this->get('/admin/academics?status=inactive')->assertSee($course->course_code)->assertSee($section->section_name);
        $this->patch("/admin/courses/{$course->id}/status", ['is_active' => 1])->assertRedirect();
        $this->assertTrue($course->fresh()->is_active);
    }

    public function test_course_and_section_changes_write_real_audit_events(): void
    {
        $sectionTemplate = Section::firstOrFail();
        $this->actingAs($this->admin)->post('/admin/courses', [
            'course_code' => 'AUDIT', 'course_name' => 'Audit Course', 'description' => 'Created for audit coverage',
        ])->assertRedirect();
        $course = Course::where('course_code', 'AUDIT')->firstOrFail();
        $created = ActivityLog::where('action', 'course_created')->where('subject_id', $course->id)->firstOrFail();
        $this->assertSame(Course::class, $created->subject_type);
        $this->get('/admin/activity-logs?module=academics&action=course_created')->assertOk()->assertSee('Created course AUDIT')->assertSee('Course #'.$course->id);
        $this->get("/admin/activity-logs/{$created->id}")->assertOk()->assertSee('Course Code')->assertSee('AUDIT');

        $this->put("/admin/courses/{$course->id}", [
            'course_code' => 'AUDIT', 'course_name' => 'Audit Course Updated', 'description' => 'Changed description',
        ])->assertRedirect();
        $updated = ActivityLog::where('action', 'course_updated')->where('subject_id', $course->id)->firstOrFail();
        $this->assertSame(['from' => 'Audit Course', 'to' => 'Audit Course Updated'], $updated->field_changes['course_name']);

        $this->patch("/admin/courses/{$course->id}/status", ['is_active' => 0])->assertRedirect();
        $this->patch("/admin/courses/{$course->id}/status", ['is_active' => 0])->assertRedirect();
        $this->assertSame(1, ActivityLog::where('action', 'course_deactivated')->where('subject_id', $course->id)->count());
        $this->patch("/admin/courses/{$course->id}/status", ['is_active' => 1])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'course_activated', 'subject_id' => $course->id]);

        $this->post('/admin/sections', [
            'section_name' => 'AUDIT-1', 'course_id' => $course->id, 'year_level_id' => $sectionTemplate->year_level_id,
        ])->assertRedirect();
        $section = Section::where('section_name', 'AUDIT-1')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', ['action' => 'section_created', 'subject_type' => Section::class, 'subject_id' => $section->id]);

        $this->put("/admin/sections/{$section->id}", [
            'section_name' => 'AUDIT-2', 'course_id' => $course->id, 'year_level_id' => $sectionTemplate->year_level_id,
        ])->assertRedirect();
        $updatedSectionLog = ActivityLog::where('action', 'section_updated')->where('subject_id', $section->id)->firstOrFail();
        $this->assertSame(['from' => 'AUDIT-1', 'to' => 'AUDIT-2'], $updatedSectionLog->field_changes['section_name']);

        $this->patch("/admin/sections/{$section->id}/status", ['is_active' => 0])->assertRedirect();
        $this->patch("/admin/sections/{$section->id}/status", ['is_active' => 1])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['action' => 'section_deactivated', 'subject_id' => $section->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'section_activated', 'subject_id' => $section->id]);
    }

    public function test_staff_are_read_only_and_students_cannot_access_academic_management(): void
    {
        $course = Course::firstOrFail();
        $this->actingAs($this->staff)->get('/staff/academics')->assertOk();
        $this->get('/admin/academics')->assertForbidden();
        $this->post('/admin/courses', ['course_code' => 'TEST', 'course_name' => 'Unauthorized'])->assertForbidden();
        $this->patch("/admin/courses/{$course->id}/status", ['is_active' => 0])->assertForbidden();

        $student = User::where('username', '2023-0001')->firstOrFail();
        $student->forceFill(['must_change_password' => false])->save();
        $this->actingAs($student)->get('/admin/academics')->assertForbidden();
        $this->post('/admin/sections', [])->assertForbidden();
    }
}
