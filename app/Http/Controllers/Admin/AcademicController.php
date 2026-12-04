<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Section;
use App\Models\Student;
use App\Models\YearLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Administrator management for the existing academic structure records. */
class AcademicController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level_id' => ['nullable', 'integer', 'exists:year_levels,id'],
        ]);
        $term = trim($filters['q'] ?? '');
        $courses = Course::query()->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('course_code', 'like', "%{$term}%")->orWhere('course_name', 'like', "%{$term}%")))
            ->when(isset($filters['status']), fn ($q) => $q->where('is_active', $filters['status'] === 'active'))
            ->orderBy('course_code')->paginate(10, ['*'], 'courses_page')->withQueryString();
        $sections = Section::with(['course', 'yearLevel'])->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('section_name', 'like', "%{$term}%")
            ->orWhereHas('course', fn ($cw) => $cw->where('course_code', 'like', "%{$term}%")->orWhere('course_name', 'like', "%{$term}%"))))
            ->when(isset($filters['status']), fn ($q) => $q->where('is_active', $filters['status'] === 'active'))
            ->when(isset($filters['course_id']), fn ($q) => $q->where('course_id', $filters['course_id']))
            ->when(isset($filters['year_level_id']), fn ($q) => $q->where('year_level_id', $filters['year_level_id']))
            ->orderBy('course_id')->orderBy('year_level_id')->orderBy('section_name')->paginate(10, ['*'], 'sections_page')->withQueryString();
        $years = YearLevel::orderBy('id')->paginate(10, ['*'], 'years_page')->withQueryString();

        return view('admin.academics.index', compact('courses', 'sections', 'years', 'filters') + [
            'courseOptions' => Course::orderBy('course_code')->get(), 'yearOptions' => YearLevel::orderBy('id')->get(),
            'courseCounts' => Student::visible()->selectRaw('course_id, count(*) as total')->groupBy('course_id')->pluck('total', 'course_id'),
            'sectionCounts' => Student::visible()->whereNotNull('section_id')->selectRaw('section_id, count(*) as total')->groupBy('section_id')->pluck('total', 'section_id'),
        ]);
    }

    public function createCourse(): View { return view('admin.academics.course-form', ['course' => new Course]); }
    public function editCourse(Course $course): View { return view('admin.academics.course-form', compact('course')); }
    public function storeCourse(Request $request): RedirectResponse
    {
        $data = $request->validate(['course_code' => ['required','string','max:20','regex:/^[A-Za-z0-9-]+$/','unique:courses,course_code'], 'course_name' => ['required','string','max:150'], 'description' => ['nullable','string','max:2000']]);
        $course = Course::create($data);
        ActivityLog::record('course_created', 'Created course ' . $course->course_code, subject: $course,
            changes: ['course_code' => ['from' => null, 'to' => $course->course_code], 'course_name' => ['from' => null, 'to' => $course->course_name]]);
        return redirect()->route('admin.courses.show', $course)->with('status', 'Course created.');
    }
    public function showCourse(Course $course): View
    {
        $course->load(['sections.yearLevel']);
        $counts = Student::visible()->where('course_id', $course->id)->selectRaw('section_id, count(*) as total')->groupBy('section_id')->pluck('total', 'section_id');
        return view('admin.academics.course-show', compact('course', 'counts'));
    }
    public function updateCourse(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate(['course_code' => ['required','string','max:20','regex:/^[A-Za-z0-9-]+$/',Rule::unique('courses','course_code')->ignore($course->id)], 'course_name' => ['required','string','max:150'], 'description' => ['nullable','string','max:2000']]);
        $course->fill($data);
        $changes = ActivityLog::diff($course);
        $course->save();
        if ($changes) ActivityLog::record('course_updated', 'Updated course ' . $course->course_code, subject: $course, changes: $changes);
        return redirect()->route('admin.courses.show', $course)->with('status', 'Course updated.');
    }
    public function courseStatus(Request $request, Course $course): RedirectResponse
    {
        $active = (bool) $request->validate(['is_active' => ['required','boolean']])['is_active'];
        if ($course->is_active === $active) {
            return back()->with('status', 'The course is already ' . ($active ? 'active.' : 'inactive.'));
        }
        $before = $course->is_active;
        $course->is_active = $active;
        $course->save();
        ActivityLog::record($active ? 'course_activated' : 'course_deactivated', ucfirst($active ? 'Activated' : 'Deactivated') . ' course ' . $course->course_code,
            subject: $course, changes: ['is_active' => ['from' => $before, 'to' => $active]]);
        return back()->with('status', 'Course ' . ($active ? 'activated.' : 'deactivated.'));
    }

    public function createYear(): View { return view('admin.academics.year-form', ['year' => new YearLevel]); }
    public function editYear(YearLevel $year_level): View { return view('admin.academics.year-form', ['year' => $year_level]); }
    public function storeYear(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required','string','max:30','unique:year_levels,name']]);
        YearLevel::create($data);
        return redirect()->route('admin.academics.index')->with('status', 'Year level created.');
    }
    public function updateYear(Request $request, YearLevel $year_level): RedirectResponse
    {
        $data = $request->validate(['name' => ['required','string','max:30',Rule::unique('year_levels','name')->ignore($year_level->id)]]);
        $year_level->update($data);
        return redirect()->route('admin.academics.index')->with('status', 'Year level updated.');
    }

    public function createSection(): View { return view('admin.academics.section-form', $this->sectionOptions() + ['section' => new Section]); }
    public function editSection(Section $section): View { return view('admin.academics.section-form', $this->sectionOptions() + compact('section')); }
    public function storeSection(Request $request): RedirectResponse
    {
        $data = $request->validate($this->sectionRules());
        $section = Section::create($data);
        ActivityLog::record('section_created', 'Created section ' . $section->section_name, subject: $section,
            changes: ['section_name' => ['from' => null, 'to' => $section->section_name], 'course_id' => ['from' => null, 'to' => $section->course_id], 'year_level_id' => ['from' => null, 'to' => $section->year_level_id]]);
        return redirect()->route('admin.academics.index')->with('status', 'Section created.');
    }
    public function updateSection(Request $request, Section $section): RedirectResponse
    {
        $data = $request->validate($this->sectionRules($section));
        $section->fill($data);
        $changes = ActivityLog::diff($section);
        $section->save();
        if ($changes) ActivityLog::record('section_updated', 'Updated section ' . $section->section_name, subject: $section, changes: $changes);
        return redirect()->route('admin.academics.index')->with('status', 'Section updated.');
    }
    public function sectionStatus(Request $request, Section $section): RedirectResponse
    {
        $active = (bool) $request->validate(['is_active' => ['required','boolean']])['is_active'];
        if ($section->is_active === $active) {
            return back()->with('status', 'The section is already ' . ($active ? 'active.' : 'inactive.'));
        }
        $before = $section->is_active;
        $section->is_active = $active;
        $section->save();
        ActivityLog::record($active ? 'section_activated' : 'section_deactivated', ucfirst($active ? 'Activated' : 'Deactivated') . ' section ' . $section->section_name,
            subject: $section, changes: ['is_active' => ['from' => $before, 'to' => $active]]);
        return back()->with('status', 'Section ' . ($active ? 'activated.' : 'deactivated.'));
    }

    private function sectionRules(?Section $section = null): array
    {
        return [
            'section_name' => ['required','string','max:30',Rule::unique('sections','section_name')->where('course_id', request('course_id'))->where('year_level_id', request('year_level_id'))->ignore($section?->id)],
            'course_id' => ['required','integer','exists:courses,id'],
            'year_level_id' => ['required','integer','exists:year_levels,id'],
        ];
    }
    private function sectionOptions(): array
    {
        return ['courses' => Course::orderBy('course_code')->get(), 'years' => YearLevel::orderBy('id')->get()];
    }
}
