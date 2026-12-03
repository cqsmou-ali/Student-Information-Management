@extends('layouts.cvsu')
<<<<<<< HEAD
@section('title', 'Manage students')
@section('content')
<div class="page-head">
  <div>
    <p class="eyebrow page-eyebrow">Administrator workspace</p>
    <h1>Manage students</h1>
    <p class="summary-line">Search, filter, view, update, and archive student records.</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="{{ route('admin.students.create') }}">Add student</a>
  </div>
</div>
<div class="card">
  @include('staff.students._filters', ['action' => route('admin.students.index')])
</div>
<div class="card">
  <div class="section-heading">
    <h2>Student records</h2>
    <span class="muted">{{ number_format($students->total()) }} visible record(s)</span>
  </div>
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>Student no.</th><th>Name</th><th>Course</th><th>Year</th><th>Section</th><th>Enrollment</th><th>Account</th><th>Actions</th></tr></thead>
      <tbody>
      @forelse ($students as $s)
        <tr>
          <td>{{ $s->student_number }}</td>
          <td><a href="{{ route('admin.students.show', $s) }}">{{ $s->fullName() }}</a><div class="muted">{{ $s->email }}</div></td>
          <td>{{ $s->course?->course_code ?? '—' }}</td>
          <td>{{ $s->yearLevel?->name ?? '—' }}</td>
          <td>{{ $s->section?->section_name ?? '—' }}</td>
          <td><span class="badge {{ $s->enrollment_status === 'Enrolled' ? '' : (in_array($s->enrollment_status, ['Not Enrolled', 'LOA']) ? 'warn' : 'off') }}">{{ $s->enrollment_status }}</span></td>
          <td><span class="badge {{ $s->user?->is_active ? '' : 'off' }}">{{ $s->user?->is_active ? 'Active' : 'Inactive' }}</span></td>
          <td>
            <div class="page-actions">
              <a class="btn btn-light btn-sm" href="{{ route('admin.students.show', $s) }}">View</a>
              <a class="btn btn-light btn-sm" href="{{ route('admin.students.edit', $s) }}">Edit</a>
              <form method="POST" action="{{ route('admin.students.destroy', $s) }}" class="inline-form" onsubmit="return confirm('Archive this student record and deactivate the linked login account? Academic history will be retained.');">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="8" class="empty">No students match your search.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  {{ $students->links('pagination.cvsu') }}
</div>
<a href="{{ route('admin.dashboard') }}">&larr; Back to dashboard</a>
=======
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
>>>>>>> origin/admin
@endsection
