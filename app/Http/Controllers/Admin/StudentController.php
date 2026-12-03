<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreStudentRequest;
use App\Http\Requests\Staff\UpdateEnrollmentRequest;
use App\Http\Requests\Staff\UpdateStudentRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Models\YearLevel;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Administrator student management. Staff workflows remain separate and cannot delete records. */
class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->studentFilters($request);
        $students = $this->studentRecords($filters)->paginate(15)->withQueryString();

        return view('admin.students.index', ['students' => $students, 'filters' => $filters] + $this->lookups());
    }

    public function create(): View
    {
        return view('admin.students.create', $this->lookups());
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $temporary = 'Cv'.Str::lower(Str::random(5)).random_int(1000, 9999);

        $student = DB::transaction(function () use ($data, $temporary) {
            $user = User::create([
                'username' => $data['student_number'],
                'email' => $data['email'],
                'password_hash' => $temporary,
                'role' => 'student',
                'must_change_password' => true,
            ]);

            return $user->student()->create($data);
        });

        ActivityLog::record(
            'student_registered',
            'Administrator registered student '.$student->student_number,
            subject: $student,
        );

        return redirect()->route('admin.students.show', $student)
            ->with('status', 'Student registered. A student account was created.')
            ->with('temp_password', Crypt::encryptString($temporary));
    }

    public function show(Student $student): Response
    {
        $student->load(['course', 'yearLevel', 'section', 'grades.subject', 'user']);
        ActivityLog::record('student_viewed', 'Administrator viewed record of '.$student->student_number, subject: $student);

        $temporary = null;
        if (is_string($sealed = session('temp_password'))) {
            try {
                $temporary = Crypt::decryptString($sealed);
            } catch (DecryptException) {
                // A tampered or old-key value is ignored rather than displayed.
            }
        }

        $response = response()->view('admin.students.show', [
            'student' => $student,
            'temporaryPassword' => $temporary,
        ]);

        return $temporary === null ? $response : $response->header('Cache-Control', 'no-store, private');
    }

    public function edit(Student $student): View
    {
        return view('admin.students.edit', ['student' => $student]);
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $data = $request->validated();
        $reason = $data['change_reason'] ?? null;
        unset($data['change_reason']);

        DB::transaction(function () use ($student, $data, $reason) {
            $student->fill($data);
            $changes = ActivityLog::diff($student);
            $student->save();

            if ($student->user_id) {
                $student->user()->update(['email' => $data['email']]);
            }

            $details = 'Administrator updated profile of '.$student->student_number;
            if ($changes !== []) {
                $details .= ' ('.implode(', ', array_keys($changes)).')';
            }
            if ($reason !== null) {
                $details .= '. Reason: '.$reason;
                $changes['change_reason'] = $reason;
            }

            ActivityLog::record('student_updated', $details, subject: $student, changes: $changes);
        });

        return redirect()->route('admin.students.show', $student)->with('status', 'Student profile updated.');
    }

    public function editEnrollment(Student $student): View
    {
        return view('admin.students.enrollment', ['student' => $student] + $this->lookups());
    }

    public function updateEnrollment(UpdateEnrollmentRequest $request, Student $student): RedirectResponse
    {
        $data = $request->validated();
        $before = $student->course_id.'/'.$student->year_level_id.'/'.($student->section_id ?? '-').'/'.$student->enrollment_status;

        $student->fill($data);
        $changes = ActivityLog::diff($student);
        $student->save();

        $after = $student->course_id.'/'.$student->year_level_id.'/'.($student->section_id ?? '-').'/'.$student->enrollment_status;
        ActivityLog::record(
            'enrollment_updated',
            'Administrator changed enrollment of '.$student->student_number.' (course/year/section/status '.$before.' to '.$after.')',
            subject: $student,
            changes: $changes,
        );

        return redirect()->route('admin.students.show', $student)->with('status', 'Enrollment information updated.');
    }

    /**
     * Archive rather than physically delete the row so academic history and audit references survive.
     * The linked login is disabled in the same transaction to prevent future access.
     */
    public function destroy(Student $student): RedirectResponse
    {
        DB::transaction(function () use ($student) {
            $student = Student::query()->lockForUpdate()->findOrFail($student->id);
            $studentNumber = $student->student_number;
            $user = $student->user;
            $wasActive = (bool) ($user?->is_active ?? false);

            $student->forceFill(['is_deleted' => true])->save();
            if ($user) {
                $user->forceFill(['is_active' => false])->save();
            }

            $changes = ['is_deleted' => ['from' => false, 'to' => true]];
            $details = 'Administrator archived student '.$studentNumber;
            if ($user) {
                $details .= ' and deactivated the linked login account';
                $changes['account_is_active'] = ['from' => $wasActive, 'to' => false];
            }

            ActivityLog::record('student_deleted', $details, subject: $student, changes: $changes);
        });

        return redirect()->route('admin.students.index')
            ->with('status', 'Student record archived and linked account deactivated. Academic history has been retained.');
    }

    private function lookups(): array
    {
        $courses = Course::orderBy('course_code')->pluck('course_code', 'id');
        $years = YearLevel::orderBy('id')->pluck('name', 'id');
        $sections = Section::orderBy('course_id')->orderBy('year_level_id')->orderBy('section_name')->get()
            ->mapWithKeys(fn ($section) => [
                $section->id => ($courses[$section->course_id] ?? '?').' · '.($years[$section->year_level_id] ?? '?').' · '.$section->section_name,
            ]);

        return [
            'courses' => $courses,
            'years' => $years,
            'sections' => $sections,
            'sectionOptions' => Section::orderBy('section_name')->get()->map(fn (Section $section) => [
                'id' => (string) $section->id,
                'course_id' => (string) $section->course_id,
                'year_level_id' => (string) $section->year_level_id,
                'label' => $section->section_name,
            ])->values(),
            'sectionNames' => Section::letters(),
            'statuses' => array_combine(Student::STATUSES, Student::STATUSES),
        ];
    }

    private function studentFilters(Request $request): array
    {
        $enrollmentStatuses = implode(',', Student::STATUSES);
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'year_level_id' => ['nullable', 'integer', 'exists:year_levels,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'status' => ['nullable', 'string', 'in:active,inactive,'.$enrollmentStatuses],
            'enrollment_status' => ['nullable', 'string', 'in:'.$enrollmentStatuses],
        ]);

        return $request->only(['q', 'course_id', 'year_level_id', 'section_id', 'status', 'enrollment_status']);
    }

    private function studentRecords(array $filters)
    {
        $legacyEnrollmentStatus = in_array($filters['status'] ?? null, Student::STATUSES, true)
            ? $filters['status']
            : null;
        $filterStatus = $filters['enrollment_status'] ?? $legacyEnrollmentStatus;

        return Student::visible()
            ->with(['course', 'yearLevel', 'section', 'user'])
            ->filter(array_merge($filters, ['status' => $filterStatus]))
            ->when(in_array($filters['status'] ?? null, ['active', 'inactive'], true), fn ($query) => $query->whereHas(
                'user',
                fn ($user) => $user->where('role', 'student')->where('is_active', $filters['status'] === 'active'),
            ))
            ->orderBy('last_name')
            ->orderBy('first_name');
    }
}
