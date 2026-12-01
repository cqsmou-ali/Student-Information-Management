<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $student = $this->studentFor($request)->with(['course', 'yearLevel', 'section'])->first();

        return view('student.dashboard', compact('student'));
    }

    public function profile(Request $request): View
    {
        $student = $this->studentFor($request)->with(['course', 'yearLevel', 'section'])->first();
        if ($student) {
            ActivityLog::record('student_profile_viewed', 'Student viewed own profile', subject: $student);
        }

        return view('student.profile.index', compact('student'));
    }

    public function editProfile(Request $request): View
    {
        return view('student.profile.edit', ['student' => $this->studentFor($request)->firstOrFail()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'contact_number' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:150'],
        ]);

        $student = $this->studentFor($request)->firstOrFail();
        DB::transaction(function () use ($student, $validated) {
            $student->fill($validated);
            $changes = ActivityLog::diff($student);
            $student->save();
            ActivityLog::record(
                'student_profile_updated',
                'Student updated own contact information'.($changes ? ' ('.implode(', ', array_keys($changes)).')' : ''),
                subject: $student,
                changes: $changes,
            );
        });

        return redirect()->route('student.profile')->with('status', 'Your contact information was updated.');
    }

    public function academics(Request $request): View
    {
        $student = $this->studentFor($request)
            ->with(['course', 'yearLevel', 'section', 'grades.subject'])
            ->first();

        return view('student.academics.index', compact('student'));
    }

    /** Resolve the current user's visible record only; never accept a student identifier from the URL. */
    private function studentFor(Request $request)
    {
        return Student::visible()->where('user_id', $request->user()->id);
    }
}
