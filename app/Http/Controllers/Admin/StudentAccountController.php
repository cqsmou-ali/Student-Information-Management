<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreStudentRequest;
use App\Http\Requests\Staff\UpdateStudentRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Models\YearLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Admin tools for student login accounts and their linked student records. */
class StudentAccountController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $students = Student::visible()->whereHas('user', fn ($query) => $query->where('role', 'student'))
            ->with('user')->filter($filters)
            ->when(($filters['status'] ?? '') !== '', fn ($query) => $query->whereHas('user', fn ($user) => $user->where('is_active', $filters['status'] === 'active')))
            ->orderBy('last_name')->orderBy('first_name')->paginate(15)->withQueryString();

        return view('admin.students.index', compact('students', 'filters'));
    }

    public function create(): View
    {
        return view('admin.students.create', $this->lookups());
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $temporary = 'Cv' . Str::lower(Str::random(5)) . random_int(1000, 9999);

        $student = DB::transaction(function () use ($data, $temporary) {
            $user = User::create([
                'username' => $data['student_number'], 'email' => $data['email'], 'password_hash' => $temporary,
                'role' => 'student', 'must_change_password' => true,
            ]);

            return $user->student()->create($data);
        });

        ActivityLog::record('student_registered', 'Registered student account ' . $student->student_number, subject: $student);

        return redirect()->route('admin.students.show', $student)->with('status', 'Student account created. The student must change the temporary password at first login.')
            ->with('temp_password', Crypt::encryptString($temporary));
    }

    public function show(Student $student): Response
    {
        abort_unless($student->user && $student->user->role === 'student', 404);
        $student->load(['user', 'course', 'yearLevel', 'section']);
        ActivityLog::record('student_viewed', 'Viewed student account ' . $student->student_number, subject: $student);
        $temporary = null;
        if (is_string($sealed = session('temp_password'))) {
            try { $temporary = Crypt::decryptString($sealed); } catch (\Illuminate\Contracts\Encryption\DecryptException) { /* do not show an invalid token */ }
        }
        $response = response()->view('admin.students.show', ['student' => $student, 'temporaryPassword' => $temporary]);

        return $temporary === null ? $response : $response->header('Cache-Control', 'no-store, private');
    }

    public function edit(Student $student): View
    {
        abort_unless($student->user && $student->user->role === 'student', 404);

        return view('admin.students.edit', compact('student'));
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        abort_unless($student->user && $student->user->role === 'student', 404);
        $data = $request->validated();
        $reason = $data['change_reason'] ?? null;
        unset($data['change_reason']);

        DB::transaction(function () use ($student, $data, $reason) {
            $student->fill($data);
            $changes = ActivityLog::diff($student);
            $student->save();
            $student->user()->update(['email' => $data['email']]);
            $details = 'Updated profile of ' . $student->student_number . ($changes ? ' (' . implode(', ', array_keys($changes)) . ')' : '');
            if ($reason !== null) { $details .= '. Reason: ' . $reason; $changes['change_reason'] = $reason; }
            ActivityLog::record('student_updated', $details, subject: $student, changes: $changes);
        });

        return redirect()->route('admin.students.show', $student)->with('status', 'Student account information updated.');
    }

    public function toggleStatus(Request $request, Student $student): RedirectResponse
    {
        abort_unless($student->user && $student->user->role === 'student', 404);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $active = (bool) $data['is_active'];
        $user = $student->user;
        if ($user->is_active === $active) {
            return back()->with('status', 'The account is already ' . ($active ? 'active.' : 'inactive.'));
        }
        $user->is_active = $active;
        $user->save();
        ActivityLog::record($active ? 'account_activated' : 'account_deactivated', ucfirst($active ? 'Activated' : 'Deactivated') . ' student account ' . $student->student_number, subject: $student,
            changes: ['is_active' => ['from' => ! $active, 'to' => $active]]);

        return back()->with('status', 'Student account ' . ($active ? 'activated.' : 'deactivated.') );
    }

    private function lookups(): array
    {
        $courses = Course::orderBy('course_code')->pluck('course_code', 'id');
        $years = YearLevel::orderBy('id')->pluck('name', 'id');
        $sections = Section::orderBy('course_id')->orderBy('year_level_id')->orderBy('section_name')->get()
            ->mapWithKeys(fn ($section) => [$section->id => ($courses[$section->course_id] ?? '?') . ' · ' . ($years[$section->year_level_id] ?? '?') . ' · ' . $section->section_name]);

        return ['courses' => $courses, 'years' => $years, 'sections' => $sections,
            'statuses' => array_combine(Student::STATUSES, Student::STATUSES)];
    }
}
