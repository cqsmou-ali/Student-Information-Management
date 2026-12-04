<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Models\YearLevel;
use App\Models\Course;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Read-only browsing of the existing append-only audit log. */
class ActivityLogController extends Controller
{
    private const MODULES = [
        'students' => 'Student records',
        'users' => 'User accounts and roles',
        'academics' => 'Courses and sections',
        'reports' => 'Reports',
        'authentication' => 'Authentication and security',
        'other' => 'Other system activity',
    ];

    private const SECRET_FIELD = '/password|token|secret|credential|remember|auth|session/i';

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:student,staff,admin'],
            'action' => ['nullable', 'string', 'max:60'],
            'module' => ['nullable', 'in:students,users,academics,reports,authentication,other'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = ActivityLog::with('user.student');
        $term = trim($filters['q'] ?? '');
        if ($term !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%';
            $query->whereHas('user', fn ($user) => $user->where(function ($w) use ($like) {
                $w->whereRaw('username LIKE ? ESCAPE \'!\'', [$like])
                    ->orWhereRaw('full_name LIKE ? ESCAPE \'!\'', [$like])
                    ->orWhereHas('student', fn ($student) => $student->where(function ($fields) use ($like) {
                        foreach (['first_name', 'middle_name', 'last_name', 'student_number'] as $field) {
                            $fields->orWhereRaw("$field LIKE ? ESCAPE '!'", [$like]);
                        }
                    }));
            }));
        }
        if (! empty($filters['role'])) $query->where('role', $filters['role']);
        if (! empty($filters['action'])) $query->where('action', $filters['action']);
        if (! empty($filters['date_from'])) {
            $start = Carbon::parse($filters['date_from'], config('app.timezone'))->startOfDay()->utc();
            $query->where('created_at', '>=', $start->format('Y-m-d H:i:s'));
        }
        if (! empty($filters['date_to'])) {
            $end = Carbon::parse($filters['date_to'], config('app.timezone'))->addDay()->startOfDay()->utc();
            $query->where('created_at', '<', $end->format('Y-m-d H:i:s'));
        }
        if (! empty($filters['module'])) $this->filterModule($query, $filters['module']);

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString();
        $logs->getCollection()->transform(function (ActivityLog $log) {
            $log->setAttribute('module_label', $this->moduleFor($log));
            $log->setAttribute('action_label', $this->actionLabel($log->action));
            $log->setAttribute('affected_label', $this->affectedLabel($log));
            $log->setAttribute('actor_name', $log->user?->full_name ?: ($log->user?->student?->fullName() ?? $log->user?->username ?? 'Deleted or unknown user'));
            $log->setAttribute('safe_description', $this->safeDescription($log->details));
            return $log;
        });

        return view('admin.activity-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'modules' => self::MODULES,
            'actions' => ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    public function show(ActivityLog $activityLog): View
    {
        $activityLog->load('user');
        $changes = [];
        foreach (($activityLog->field_changes ?? []) as $field => $values) {
            if (preg_match(self::SECRET_FIELD, (string) $field)) continue;
            if (! is_array($values)) continue;
            $changes[Str::headline((string) $field)] = [
                'previous' => $this->safeValue($values['from'] ?? null),
                'updated' => $this->safeValue($values['to'] ?? null),
            ];
        }

        $description = $this->safeDescription($activityLog->details);

        return view('admin.activity-logs.show', [
            'log' => $activityLog,
            'changes' => $changes,
            'description' => $description,
            'module' => $this->moduleFor($activityLog),
            'actionLabel' => $this->actionLabel($activityLog->action),
            'affected' => $this->affectedLabel($activityLog),
        ]);
    }

    private function filterModule($query, string $module): void
    {
        match ($module) {
            'students' => $query->where(fn ($q) => $q->where('subject_type', Student::class)->orWhere('action', 'like', 'student_%')->orWhere('action', 'like', 'enrollment_%')->orWhereIn('action', ['account_activated', 'account_deactivated'])),
            'users' => $query->where(fn ($q) => $q->where('subject_type', User::class)->orWhere('action', 'like', 'user_%')),
            'academics' => $query->where(fn ($q) => $q->whereIn('subject_type', [Course::class, Section::class, YearLevel::class])->orWhere('action', 'like', 'course_%')->orWhere('action', 'like', 'section_%')->orWhere('action', 'like', 'year_level_%')),
            'reports' => $query->where('action', 'like', 'report_%'),
            'authentication' => $query->where(fn ($q) => $q->where('action', 'like', 'login_%')->orWhere('action', 'like', 'password_%')->orWhereIn('action', ['logout', 'account_locked', 'access_denied'])),
            'other' => $query->whereNotIn('action', ['logout', 'account_locked', 'access_denied'])
                ->where('action', 'not like', 'student_%')->where('action', 'not like', 'enrollment_%')
                ->where('action', 'not like', 'user_%')->where('action', 'not like', 'report_%')
                ->where('action', 'not like', 'login_%')->where('action', 'not like', 'password_%')
                ->where('action', 'not like', 'course_%')->where('action', 'not like', 'section_%')->where('action', 'not like', 'year_level_%')
                ->where(fn ($q) => $q->whereNull('subject_type')->orWhereNotIn('subject_type', [Student::class, User::class, Course::class, Section::class, YearLevel::class])),
        };
    }

    private function moduleFor(ActivityLog $log): string
    {
        return match (true) {
            $log->subject_type === Student::class, str_starts_with($log->action, 'student_'), str_starts_with($log->action, 'enrollment_'), in_array($log->action, ['account_activated', 'account_deactivated'], true) => self::MODULES['students'],
            $log->subject_type === User::class, str_starts_with($log->action, 'user_') => self::MODULES['users'],
            in_array($log->subject_type, [Course::class, Section::class, YearLevel::class], true), str_starts_with($log->action, 'course_'), str_starts_with($log->action, 'section_'), str_starts_with($log->action, 'year_level_') => self::MODULES['academics'],
            str_starts_with($log->action, 'report_') => self::MODULES['reports'],
            str_starts_with($log->action, 'login_'), str_starts_with($log->action, 'password_'), in_array($log->action, ['logout', 'account_locked', 'access_denied'], true) => self::MODULES['authentication'],
            default => self::MODULES['other'],
        };
    }

    private function actionLabel(string $action): string
    {
        return Str::headline($action);
    }

    private function affectedLabel(ActivityLog $log): string
    {
        $types = [Student::class => 'Student', User::class => 'User', Course::class => 'Course', Section::class => 'Section', YearLevel::class => 'Year level'];
        if ($log->subject_type && isset($types[$log->subject_type])) {
            return $types[$log->subject_type] . ' #' . $log->subject_id;
        }

        return $this->moduleFor($log);
    }

    private function safeValue(mixed $value): string
    {
        if (is_array($value) || is_object($value)) return '[structured value]';
        return $this->safeDescription((string) ($value ?? '—'));
    }

    private function safeDescription(?string $description): string
    {
        return preg_replace('/\b(password|token|secret|credential|session)\b\s*[:=]\s*[^\s,;]+/i', '$1: [redacted]', (string) $description);
    }
}
