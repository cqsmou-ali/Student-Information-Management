@extends('layouts.cvsu')
@section('title', 'User role details')
@section('content')
<div class="page-head"><div><h1>User role details</h1><p class="muted">Review account information and assigned access.</p></div><a class="btn btn-light btn-sm" href="{{ route('admin.user-roles.index') }}">Back to users</a></div>
<div class="card wide"><h3>Account details</h3><dl class="details"><div><dt>Name</dt><dd>{{ $managedUser->full_name ?: ($managedUser->student?->fullName() ?? $managedUser->username) }}</dd></div><div><dt>Username</dt><dd>{{ $managedUser->username }}</dd></div><div><dt>Email</dt><dd>{{ $managedUser->email }}</dd></div><div><dt>Current role</dt><dd><span class="badge role-label role-{{ $managedUser->role }}">{{ ['student' => 'Student', 'staff' => 'Staff / Registrar', 'admin' => 'Administrator'][$managedUser->role] }}</span></dd></div><div><dt>Account status</dt><dd><span class="badge {{ $managedUser->is_active ? '' : 'off' }}">{{ $managedUser->is_active ? 'Active' : 'Inactive' }}</span></dd></div><div><dt>Must change password</dt><dd>{{ $managedUser->must_change_password ? 'Yes' : 'No' }}</dd></div><div><dt>Last login</dt><dd>{{ $managedUser->last_login?->format('F j, Y g:i A') ?? 'No recorded login' }}</dd></div></dl></div>
@if($managedUser->student)<div class="card wide"><h3>Linked student record</h3><dl class="details"><div><dt>Student number</dt><dd>{{ $managedUser->student->student_number }}</dd></div><div><dt>Course</dt><dd>{{ $managedUser->student->course?->course_code ?? '—' }}</dd></div><div><dt>Year level</dt><dd>{{ $managedUser->student->yearLevel?->name ?? '—' }}</dd></div><div><dt>Section</dt><dd>{{ $managedUser->student->section?->section_name ?? '—' }}</dd></div></dl></div>@endif
<div class="card narrow"><h3>Change assigned role</h3>
  @if($errors->has('role'))<div class="alert alert-error" role="alert">{{ $errors->first('role') }}</div>@endif
  @if(auth()->id() === $managedUser->id && $managedUser->role === 'admin')<p class="alert alert-info" role="status">You cannot change your own administrator role. Another administrator can manage this account.</p>@else
  <form method="POST" action="{{ route('admin.user-roles.update', $managedUser) }}" onsubmit="return confirm('Change this user\'s assigned role? Their access permissions will change immediately.')">@csrf @method('PATCH')
    <div class="field"><label for="role">Assign role</label><select id="role" name="role" required>@foreach($roles as $role)<option value="{{ $role }}" @selected(old('role', $managedUser->role) === $role)>{{ ['student' => 'Student', 'staff' => 'Staff / Registrar', 'admin' => 'Administrator'][$role] }}</option>@endforeach</select>@error('role')<div class="field-error">{{ $message }}</div>@enderror</div>
    <button type="submit" class="btn">Save role</button>
  </form>@endif
</div>
@endsection
