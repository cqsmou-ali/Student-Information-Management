<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Role assignments for existing system users. */
class UserRoleController extends Controller
{
    public const ROLES = ['student', 'staff', 'admin'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(self::ROLES)],
        ]);
        $term = trim($filters['q'] ?? '');
        $users = User::query()
            ->select([
                'users.id',
                'users.username',
                'users.email',
                'users.role',
                'users.is_active',
                'users.must_change_password',
                'users.full_name',
            ])
            ->selectRaw("CASE WHEN users.password_hash IS NOT NULL AND users.password_hash <> ? THEN 1 ELSE 0 END AS has_configured_password", [''])
            ->with('student')
            ->when($term !== '', fn ($query) => $query->where(function ($where) use ($term) {
                $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%';
                $where->whereRaw("username LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("email LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("full_name LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('student', function ($student) use ($like) {
                        $student->where(function ($fields) use ($like) {
                            foreach (['first_name', 'middle_name', 'last_name', 'student_number'] as $column) {
                                $fields->orWhereRaw("$column LIKE ? ESCAPE '!'", [$like]);
                            }
                        });
                    });
            }))
            ->when(isset($filters['role']), fn ($query) => $query->where('role', $filters['role']))
            ->orderBy('role')->orderBy('username')->paginate(15)->withQueryString();

        return view('admin.user-roles.index', ['users' => $users, 'filters' => $filters, 'roles' => self::ROLES]);
    }

    public function show(int $userId): View
    {
        $user = User::query()
            ->select([
                'users.id',
                'users.username',
                'users.email',
                'users.role',
                'users.is_active',
                'users.must_change_password',
                'users.full_name',
                'users.position',
                'users.office',
                'users.last_login',
            ])
            ->selectRaw("CASE WHEN users.password_hash IS NOT NULL AND users.password_hash <> ? THEN 1 ELSE 0 END AS has_configured_password", [''])
            ->with('student.course', 'student.yearLevel', 'student.section')
            ->findOrFail($userId);

        return view('admin.user-roles.show', ['managedUser' => $user, 'roles' => self::ROLES]);
    }

    /** Return one stored password hash only after an explicit, authenticated Admin request. */
    public function revealPasswordHash(int $userId): JsonResponse
    {
        $hash = User::query()->whereKey($userId)->value('password_hash');
        abort_if(! is_string($hash) || $hash === '', 404);

        return response()->json(['hash' => $hash])
            ->header('Cache-Control', 'private, no-store, no-cache, max-age=0, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in(self::ROLES)]]);
        $newRole = $data['role'];
        $oldRole = $user->role;

        if ($oldRole === $newRole) {
            return back()->with('status', 'This user already has the selected role.');
        }
        if ($user->is(auth()->user()) && $oldRole === 'admin') {
            return back()->withErrors(['role' => 'You cannot change your own administrator role. This protects your current access.'])->withInput();
        }
        if ($oldRole === 'admin' && $user->is_active && $newRole !== 'admin') {
            $activeAdmins = User::where('role', 'admin')->where('is_active', true)->count();
            if ($activeAdmins <= 1) {
                return back()->withErrors(['role' => 'The last active administrator cannot be demoted. Assign another active administrator first.'])->withInput();
            }
        }

        $user->role = $newRole;
        $user->save();
        ActivityLog::record(
            'user_role_changed',
            'Changed role for ' . $user->username . ' from ' . $oldRole . ' to ' . $newRole,
            subject: $user,
            changes: ['role' => ['from' => $oldRole, 'to' => $newRole]],
        );

        return redirect()->route('admin.user-roles.show', $user)->with('status', 'User role updated to ' . ucfirst($newRole) . '.');
    }
}
