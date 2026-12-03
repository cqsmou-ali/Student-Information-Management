
<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\StudentAccountController;
use App\Http\Controllers\Admin\AcademicController as AdminAcademicController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Staff\AcademicController;
use App\Http\Controllers\Staff\ReportController;
use App\Http\Controllers\Staff\StudentController;
use App\Http\Controllers\Student\StudentPortalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/login');

<<<<<<< HEAD
// Student-branded entry point; credentials still use the existing shared login POST.
Route::middleware('guest')->get('/student/login', fn () => view('auth.login', ['studentPortal' => true]))->name('student.login');

Route::middleware(['auth', 'account.active', 'password.changed', 'student.private'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'home'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
=======
/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'account.active', 'password.changed'])->group(function () {
>>>>>>> origin/admin

    Route::get('/dashboard', [DashboardController::class, 'home'])
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'show'])
        ->name('profile');

    /*
    |--------------------------------------------------------------------------
    | Administrator routes
    |--------------------------------------------------------------------------
    */

<<<<<<< HEAD
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/', [StudentPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('profile', [StudentPortalController::class, 'profile'])->name('profile');
        Route::get('profile/edit', [StudentPortalController::class, 'editProfile'])->name('profile.edit');
        Route::put('profile', [StudentPortalController::class, 'updateProfile'])->name('profile.update');
        Route::get('academics', [StudentPortalController::class, 'academics'])->name('academics');
    });
=======
    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            // Administrator dashboard
            Route::get('/', [AdminDashboardController::class, 'index'])
                ->name('dashboard');

            // Administrator student management
            Route::resource('students', AdminStudentController::class);

            // Student enrollment management
            Route::get(
                'students/{student}/enrollment',
                [AdminStudentController::class, 'editEnrollment']
            )->name('students.enrollment.edit');

            Route::put(
                'students/{student}/enrollment',
                [AdminStudentController::class, 'updateEnrollment']
            )->name('students.enrollment.update');

            // Activate or deactivate student accounts
            Route::patch(
                'students/{student}/account-status',
                [StudentAccountController::class, 'toggleStatus']
            )->name('students.status');

            // Administrator reports
            Route::get('reports', [AdminReportController::class, 'index'])
                ->name('reports');

            Route::get('reports/export', [AdminReportController::class, 'csv'])
                ->name('reports.export');

            // User account and role management
            Route::get('users', [UserRoleController::class, 'index'])
                ->name('user-roles.index');

            Route::get('users/{user}', [UserRoleController::class, 'show'])
                ->name('user-roles.show');

            Route::patch(
                'users/{user}/role',
                [UserRoleController::class, 'update']
            )->name('user-roles.update');

            // Activity logs
            Route::get(
                'activity-logs',
                [ActivityLogController::class, 'index']
            )->name('activity-logs.index');

            Route::get(
                'activity-logs/{activityLog}',
                [ActivityLogController::class, 'show']
            )->name('activity-logs.show');

            // Academic management
            Route::get(
                'academics',
                [AdminAcademicController::class, 'index']
            )->name('academics.index');

            // Courses
            Route::get(
                'courses/create',
                [AdminAcademicController::class, 'createCourse']
            )->name('courses.create');

            Route::post(
                'courses',
                [AdminAcademicController::class, 'storeCourse']
            )->name('courses.store');

            Route::get(
                'courses/{course}',
                [AdminAcademicController::class, 'showCourse']
            )->name('courses.show');

            Route::get(
                'courses/{course}/edit',
                [AdminAcademicController::class, 'editCourse']
            )->name('courses.edit');

            Route::put(
                'courses/{course}',
                [AdminAcademicController::class, 'updateCourse']
            )->name('courses.update');

            Route::patch(
                'courses/{course}/status',
                [AdminAcademicController::class, 'courseStatus']
            )->name('courses.status');

            // Year levels
            Route::get(
                'year-levels/create',
                [AdminAcademicController::class, 'createYear']
            )->name('year-levels.create');

            Route::post(
                'year-levels',
                [AdminAcademicController::class, 'storeYear']
            )->name('year-levels.store');

            Route::get(
                'year-levels/{year_level}/edit',
                [AdminAcademicController::class, 'editYear']
            )->name('year-levels.edit');

            Route::put(
                'year-levels/{year_level}',
                [AdminAcademicController::class, 'updateYear']
            )->name('year-levels.update');

            // Sections
            Route::get(
                'sections/create',
                [AdminAcademicController::class, 'createSection']
            )->name('sections.create');

            Route::post(
                'sections',
                [AdminAcademicController::class, 'storeSection']
            )->name('sections.store');

            Route::get(
                'sections/{section}/edit',
                [AdminAcademicController::class, 'editSection']
            )->name('sections.edit');

            Route::put(
                'sections/{section}',
                [AdminAcademicController::class, 'updateSection']
            )->name('sections.update');

            Route::patch(
                'sections/{section}/status',
                [AdminAcademicController::class, 'sectionStatus']
            )->name('sections.status');
        });

    /*
    |--------------------------------------------------------------------------
    | Staff / Registrar routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:staff')
        ->prefix('staff')
        ->name('staff.')
        ->group(function () {

            Route::get('/', [DashboardController::class, 'show'])
                ->name('dashboard');

            // Student records
            Route::get(
                'students/export',
                [ReportController::class, 'csv']
            )->name('students.export');

            Route::resource('students', StudentController::class)
                ->except('destroy');

            // Enrollment management
            Route::get(
                'students/{student}/enrollment',
                [StudentController::class, 'editEnrollment']
            )->name('students.enrollment.edit');

            Route::put(
                'students/{student}/enrollment',
                [StudentController::class, 'updateEnrollment']
            )->name('students.enrollment.update');

            // Printable student information
            Route::get(
                'students/{student}/print',
                [ReportController::class, 'studentSheet']
            )->name('students.print');

            // Registrar reports
            Route::get('reports', [ReportController::class, 'index'])
                ->name('reports');

            Route::get(
                'reports/summary',
                [ReportController::class, 'summary']
            )->name('reports.summary');

            // Academic information
            Route::get(
                'academics',
                [AcademicController::class, 'index']
            )->name('academics');
        });

    /*
    |--------------------------------------------------------------------------
    | Student routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:student')
        ->prefix('student')
        ->name('student.')
        ->group(function () {

            Route::get('/', [DashboardController::class, 'show'])
                ->name('dashboard');
        });
>>>>>>> origin/admin
});

/*
|--------------------------------------------------------------------------
| Authentication routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';
