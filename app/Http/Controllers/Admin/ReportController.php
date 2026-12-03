<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Section;
use App\Models\Student;
use App\Models\YearLevel;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Filtered student information report for administrators. */
class ReportController extends Controller
{
    private const FILTERS = ['q', 'course_id', 'year_level_id', 'section_id', 'account_status'];

    public function index(Request $request): View
    {
        $filters = $this->validateFilters($request);
        $students = $this->query($filters)->paginate(25)->withQueryString();
        $lookups = $this->lookups();

        return view('admin.reports.index', [
            'students' => $students,
            'filters' => $filters,
            'courses' => $lookups['courses'],
            'years' => $lookups['years'],
            'sections' => $lookups['sections'],
            'selectedFilters' => $this->selectedLabels($filters, $lookups),
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        $filters = $this->validateFilters($request);
        $students = $this->query($filters)->get();

        return response()->streamDownload(function () use ($students) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Student number', 'Full name', 'Course / program', 'Year level', 'Section', 'Account status', 'Enrollment status', 'Academic records']);
            foreach ($students as $student) {
                fputcsv($out, array_map([Csv::class, 'safe'], [
                    $student->student_number,
                    $student->fullName(),
                    $student->course?->course_code . ($student->course?->course_name ? ' - ' . $student->course->course_name : ''),
                    $student->yearLevel?->name,
                    $student->section?->section_name,
                    $student->user ? ($student->user->is_active ? 'Active' : 'Inactive') : 'No account',
                    $student->enrollment_status,
                    $student->grades->map(fn ($grade) => implode(' ', array_filter([
                        $grade->subject?->subject_code,
                        $grade->school_year,
                        $grade->semester,
                        $grade->grade !== null ? number_format((float) $grade->grade, 2) : $grade->remarks,
                    ])))->implode(' | '),
                ]));
            }
            fclose($out);
        }, 'student-report-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level_id' => ['nullable', 'integer', 'exists:year_levels,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'account_status' => ['nullable', 'in:active,inactive,no_account'],
        ]);
    }

    private function query(array $filters)
    {
        $query = Student::visible()->with(['course', 'yearLevel', 'section', 'user', 'grades.subject'])->withCount('grades');
        $term = trim($filters['q'] ?? '');
        if ($term !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%';
            $query->where(function ($where) use ($like) {
                foreach (['student_number', 'first_name', 'middle_name', 'last_name'] as $column) {
                    $where->orWhereRaw("$column LIKE ? ESCAPE '!'", [$like]);
                }
            });
        }
        foreach (['course_id', 'year_level_id', 'section_id'] as $key) {
            if (! empty($filters[$key])) $query->where($key, (int) $filters[$key]);
        }
        if (($filters['account_status'] ?? '') === 'active') {
            $query->whereHas('user', fn ($user) => $user->where('is_active', true));
        } elseif (($filters['account_status'] ?? '') === 'inactive') {
            $query->whereHas('user', fn ($user) => $user->where('is_active', false));
        } elseif (($filters['account_status'] ?? '') === 'no_account') {
            $query->whereDoesntHave('user');
        }

        return $query->orderBy('last_name')->orderBy('first_name')->orderBy('student_number');
    }

    private function lookups(): array
    {
        return [
            'courses' => Course::orderBy('course_code')->pluck('course_code', 'id'),
            'years' => YearLevel::orderBy('id')->pluck('name', 'id'),
            'sections' => Section::with(['course', 'yearLevel'])->orderBy('course_id')->orderBy('year_level_id')->orderBy('section_name')->get()
                ->mapWithKeys(fn ($section) => [$section->id => ($section->course?->course_code ?? '?') . ' · ' . ($section->yearLevel?->name ?? '?') . ' · ' . $section->section_name]),
        ];
    }

    private function selectedLabels(array $filters, array $lookups): array
    {
        $labels = [];
        foreach (['course_id' => ['Course', 'courses'], 'year_level_id' => ['Year level', 'years'], 'section_id' => ['Section', 'sections']] as $key => [$label, $lookup]) {
            if (! empty($filters[$key])) $labels[] = $label . ': ' . ($lookups[$lookup][$filters[$key]] ?? 'Selected');
        }
        if (! empty($filters['account_status'])) $labels[] = 'Account status: ' . ['active' => 'Active', 'inactive' => 'Inactive', 'no_account' => 'No account'][$filters['account_status']];
        if (! empty($filters['q'])) $labels[] = 'Search: ' . $filters['q'];
        return $labels;
    }
}
