<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Show the administrator's system-wide overview. */
    public function index(): View
    {
        $visibleStudents = Student::visible();

        $stats = [
            'students' => (clone $visibleStudents)->count(),
            'enrolled' => (clone $visibleStudents)->where('enrollment_status', 'Enrolled')->count(),
            'staff_accounts' => User::where('role', 'staff')->count(),
            'inactive_accounts' => User::where('role', 'student')->where('is_active', false)->count(),
            'courses' => Course::count(),
            'sections' => Section::count(),
        ];

        $courseSummary = Course::query()
            ->leftJoin('students', function ($join) {
                $join->on('students.course_id', '=', 'courses.id')
                    ->where('students.is_deleted', '=', false);
            })
            ->select('courses.id', 'courses.course_code', 'courses.course_name')
            ->selectRaw('COUNT(students.id) AS student_count')
            ->groupBy('courses.id', 'courses.course_code', 'courses.course_name')
            ->orderBy('courses.course_code')
            ->get();

        $recentStudents = Student::visible()
            ->with(['course', 'yearLevel', 'section'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        $recentActivity = ActivityLog::with('user')
            ->latest('created_at')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'courseSummary', 'recentStudents', 'recentActivity'));
    }
}
