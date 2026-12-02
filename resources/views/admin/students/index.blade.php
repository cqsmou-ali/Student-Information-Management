@extends('layouts.cvsu')
@section('title', 'Manage student accounts')
@section('content')
<div class="page-head"><div><h1>Manage student accounts</h1><p class="muted">Search, review and manage student login access.</p></div><a class="btn" href="{{ route('admin.students.create') }}">Create student account</a></div>
<form method="GET" action="{{ route('admin.students.index') }}" class="card filter-bar" role="search">
  <div class="field grow"><label for="q">Search</label><input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Name or student number"></div>
  <div class="field"><label for="status">Account status</label><select id="status" name="status"><option value="">All accounts</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option></select></div>
  <button class="btn btn-sm" type="submit">Apply filters</button><a class="btn btn-light btn-sm" href="{{ route('admin.students.index') }}">Clear</a>
</form>
<div class="card">
  <div class="table-wrap"><table class="data student-accounts-table"><colgroup><col class="student-col-name"><col class="student-col-number"><col class="student-col-email"><col class="student-col-course"><col class="student-col-status"><col class="student-col-actions"></colgroup><thead><tr><th>Student</th><th>Student number</th><th>Email</th><th>Course / year</th><th>Account status</th><th>Actions</th></tr></thead><tbody>
  @forelse ($students as $student)
    <tr><td><strong>{{ $student->fullName() }}</strong></td><td>{{ $student->student_number }}</td><td>{{ $student->email }}</td><td>{{ $student->course?->course_code ?? '—' }} / {{ $student->yearLevel?->name ?? '—' }}</td><td><span class="badge {{ $student->user?->is_active ? '' : 'off' }}">{{ $student->user?->is_active ? 'Active' : 'Inactive' }}</span></td><td class="account-actions"><a href="{{ route('admin.students.show', $student) }}">View</a><a href="{{ route('admin.students.edit', $student) }}">Edit</a></td></tr>
  @empty
    <tr><td colspan="6" class="empty">{{ ($filters['q'] ?? '') || ($filters['status'] ?? '') ? 'No student accounts match your search.' : 'No student accounts are available.' }}</td></tr>
  @endforelse
  </tbody></table></div>
  @if ($students->hasPages())<div class="pager"><span>Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ $students->total() }} accounts</span><div>@if ($students->previousPageUrl())<a class="btn btn-light btn-sm" href="{{ $students->previousPageUrl() }}">Previous</a>@endif @if ($students->nextPageUrl())<a class="btn btn-light btn-sm" href="{{ $students->nextPageUrl() }}">Next</a>@endif</div></div>@endif
</div>
@endsection
