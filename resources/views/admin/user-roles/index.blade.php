@extends('layouts.cvsu')
@section('title', 'Manage user roles')
@section('content')
<div class="page-head"><div><h1>Manage user roles</h1><p class="muted">Review system users and assign Student, Staff / Registrar, or Administrator access.</p></div></div>
<form method="GET" action="{{ route('admin.user-roles.index') }}" class="card filter-bar" role="search">
  <div class="field grow"><label for="q">Search users</label><input id="q" type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Name, username or email"></div>
  <div class="field"><label for="role">Role</label><select id="role" name="role"><option value="">All roles</option>@foreach($roles as $role)<option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ ['student' => 'Student', 'staff' => 'Staff / Registrar', 'admin' => 'Administrator'][$role] }}</option>@endforeach</select></div>
  <button class="btn btn-sm" type="submit">Apply filters</button><a class="btn btn-light btn-sm" href="{{ route('admin.user-roles.index') }}">Clear</a>
</form>
<div class="card"><p class="summary-line">{{ number_format($users->total()) }} user(s)</p><div class="table-wrap"><table class="data user-roles-table"><colgroup><col class="user-roles-col-user"><col class="user-roles-col-username"><col class="user-roles-col-email"><col class="user-roles-col-role"><col class="user-roles-col-status"><col class="user-roles-col-action"></colgroup><thead><tr><th>User</th><th>Username</th><th>Email</th><th>Current role</th><th>Account status</th><th>Action</th></tr></thead><tbody>
@forelse($users as $user)<tr><td><strong>{{ $user->full_name ?: ($user->student?->fullName() ?? $user->username) }}</strong></td><td>{{ $user->username }}</td><td>{{ $user->email }}</td><td><span class="badge role-label role-{{ $user->role }}">{{ ['student' => 'Student', 'staff' => 'Staff / Registrar', 'admin' => 'Administrator'][$user->role] }}</span></td><td><span class="badge {{ $user->is_active ? '' : 'off' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td><td><a href="{{ route('admin.user-roles.show', $user) }}">Edit</a></td></tr>
@empty<tr><td colspan="6" class="empty">{{ ($filters['q'] ?? '') || ($filters['role'] ?? '') ? 'No users match the selected filters.' : 'No system users are available.' }}</td></tr>@endforelse
</tbody></table></div>@include('pagination.cvsu', ['paginator' => $users])</div>
@endsection
