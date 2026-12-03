<?php

use App\Http\Controllers\Admin\AcademicController as AdminAcademicController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\StudentAccountController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\AcademicController;
use App\Http\Controllers\Staff\ReportController;
use App\Http\Controllers\Staff\StudentController;
use App\Http\Controllers\Student\StudentPortalController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Student-branded login page; the shared authentication POST remains unchanged.
Route::middleware('guest')
    ->get('/student/login', fn () => view('auth.login', ['studentPortal' => true]))
    ->name('student.login');

Route::middleware(['auth', 'account.active', 'password.changed', 'student.private'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'home'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('students', AdminStudentController::class);
        Route::get('students/{student}/enrollment', [AdminStudentController::class, 'editEnrollment'])->name('students.enrollment.edit');
        Route::put('students/{student}/enrollment', [AdminStudentController::class, 'updateEnrollment'])->name('students.enrollment.update');
        Route::patch('students/{student}/account-status', [StudentAccountController::class, 'toggleStatus'])->name('students.status');

        Route::get('reports', [AdminReportController::class, 'index'])->name('reports');
        Route::get('reports/export', [AdminReportController::class, 'csv'])->name('reports.export');

        Route::get('users', [UserRoleController::class, 'index'])->name('user-roles.index');
        Route::get('users/{user}', [UserRoleController::class, 'show'])->name('user-roles.show');
        Route::post('users/{userId}/password-hash', [UserRoleController::class, 'revealPasswordHash'])
            ->whereNumber('userId')->name('user-roles.password-hash');
        Route::patch('users/{user}/role', [UserRoleController::class, 'update'])->name('user-roles.update');

        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('activity-logs/{activityLog}', [ActivityLogController::class, 'show'])->name('activity-logs.show');

        Route::get('academics', [AdminAcademicController::class, 'index'])->name('academics.index');
        Route::get('courses/create', [AdminAcademicController::class, 'createCourse'])->name('courses.create');
        Route::post('courses', [AdminAcademicController::class, 'storeCourse'])->name('courses.store');
        Route::get('courses/{course}', [AdminAcademicController::class, 'showCourse'])->name('courses.show');
        Route::get('courses/{course}/edit', [AdminAcademicController::class, 'editCourse'])->name('courses.edit');
        Route::put('courses/{course}', [AdminAcademicController::class, 'updateCourse'])->name('courses.update');
        Route::patch('courses/{course}/status', [AdminAcademicController::class, 'courseStatus'])->name('courses.status');

        Route::get('year-levels/create', [AdminAcademicController::class, 'createYear'])->name('year-levels.create');
        Route::post('year-levels', [AdminAcademicController::class, 'storeYear'])->name('year-levels.store');
        Route::get('year-levels/{year_level}/edit', [AdminAcademicController::class, 'editYear'])->name('year-levels.edit');
        Route::put('year-levels/{year_level}', [AdminAcademicController::class, 'updateYear'])->name('year-levels.update');

        Route::get('sections/create', [AdminAcademicController::class, 'createSection'])->name('sections.create');
        Route::post('sections', [AdminAcademicController::class, 'storeSection'])->name('sections.store');
        Route::get('sections/{section}/edit', [AdminAcademicController::class, 'editSection'])->name('sections.edit');
        Route::put('sections/{section}', [AdminAcademicController::class, 'updateSection'])->name('sections.update');
        Route::patch('sections/{section}/status', [AdminAcademicController::class, 'sectionStatus'])->name('sections.status');
    });

    Route::middleware('role:staff')->prefix('staff')->name('staff.')->group(function () {
        Route::get('/', [DashboardController::class, 'show'])->name('dashboard');

        Route::get('students/export', [ReportController::class, 'csv'])->name('students.export');
        Route::resource('students', StudentController::class)->except('destroy');
        Route::get('students/{student}/enrollment', [StudentController::class, 'editEnrollment'])->name('students.enrollment.edit');
        Route::put('students/{student}/enrollment', [StudentController::class, 'updateEnrollment'])->name('students.enrollment.update');
        Route::get('students/{student}/print', [ReportController::class, 'studentSheet'])->name('students.print');
        Route::get('reports', [ReportController::class, 'index'])->name('reports');
        Route::get('reports/summary', [ReportController::class, 'summary'])->name('reports.summary');
        Route::get('academics', [AcademicController::class, 'index'])->name('academics');
    });

    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/', [StudentPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('profile', [StudentPortalController::class, 'profile'])->name('profile');
        Route::get('profile/edit', [StudentPortalController::class, 'editProfile'])->name('profile.edit');
        Route::put('profile', [StudentPortalController::class, 'updateProfile'])->name('profile.update');
        Route::get('academics', [StudentPortalController::class, 'academics'])->name('academics');
    });
});

require __DIR__.'/auth.php';
