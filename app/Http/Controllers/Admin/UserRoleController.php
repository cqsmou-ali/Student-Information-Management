<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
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
        $users = User::with('student')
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

    public function show(User $user): View
    {
        $user->load('student.course', 'student.yearLevel', 'student.section');

        return view('admin.user-roles.show', ['managedUser' => $user, 'roles' => self::ROLES]);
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
