@extends('layouts.cvsu')
@section('title', 'Manage students')
@section('content')
<div class="page-head">
  <div>
    <p class="eyebrow page-eyebrow">Administrator workspace</p>
    <h1>Manage students</h1>
    <p class="summary-line">Search, filter, view, update, and archive student records and accounts.</p>
  </div>
  <div class="page-actions"><a class="btn btn-sm" href="{{ route('admin.students.create') }}">Add student</a></div>
</div>

<form method="GET" action="{{ route('admin.students.index') }}" class="card filter-bar" role="search">
  <div class="field grow"><label for="q">Search</label><input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Name, student number or email"></div>
  <div class="field"><label for="course_id">Course</label><select id="course_id" name="course_id"><option value="">All courses</option>@foreach($courses as $id => $code)<option value="{{ $id }}" @selected((string) ($filters['course_id'] ?? '') === (string) $id)>{{ $code }}</option>@endforeach</select></div>
  <div class="field"><label for="year_level_id">Year level</label><select id="year_level_id" name="year_level_id"><option value="">All years</option>@foreach($years as $id => $year)<option value="{{ $id }}" @selected((string) ($filters['year_level_id'] ?? '') === (string) $id)>{{ $year }}</option>@endforeach</select></div>
  <div class="field"><label for="section_id">Section</label><select id="section_id" name="section_id"><option value="">All sections</option>@foreach($sections as $id => $label)<option value="{{ $id }}" @selected((string) ($filters['section_id'] ?? '') === (string) $id)>{{ $label }}</option>@endforeach</select></div>
  <div class="field"><label for="status">Account status</label><select id="status" name="status"><option value="">All accounts</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option></select></div>
  <div class="field"><label for="enrollment_status">Enrollment status</label><select id="enrollment_status" name="enrollment_status"><option value="">All statuses</option>@foreach($statuses as $status)<option value="{{ $status }}" @selected(($filters['enrollment_status'] ?? (in_array($filters['status'] ?? '', \App\Models\Student::STATUSES, true) ? $filters['status'] : '')) === $status)>{{ $status }}</option>@endforeach</select></div>
  <button class="btn btn-sm" type="submit">Apply filters</button>
  <a class="btn btn-light btn-sm" href="{{ route('admin.students.index') }}">Clear</a>
</form>

<div class="card">
  <div class="section-heading">
    <h2>Student records</h2>
    <span class="muted">{{ number_format($students->total()) }} visible record(s)</span>
  </div>
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>Student no.</th><th>Name</th><th>Course</th><th>Year</th><th>Section</th><th>Enrollment</th><th>Account</th><th>Actions</th></tr></thead>
      <tbody>
      @forelse ($students as $student)
        <tr>
          <td>{{ $student->student_number }}</td>
          <td><a href="{{ route('admin.students.show', $student) }}">{{ $student->fullName() }}</a><div class="muted">{{ $student->email }}</div></td>
          <td>{{ $student->course?->course_code ?? '—' }}</td>
          <td>{{ $student->yearLevel?->name ?? '—' }}</td>
          <td>{{ $student->section?->section_name ?? '—' }}</td>
          <td><span class="badge {{ $student->enrollment_status === 'Enrolled' ? '' : (in_array($student->enrollment_status, ['Not Enrolled', 'LOA']) ? 'warn' : 'off') }}">{{ $student->enrollment_status }}</span></td>
          <td><span class="badge {{ $student->user?->is_active ? '' : 'off' }}">{{ $student->user ? ($student->user->is_active ? 'Active' : 'Inactive') : 'No account' }}</span></td>
          <td>
            <div class="page-actions admin-student-actions">
              <a class="btn btn-light btn-sm" href="{{ route('admin.students.show', $student) }}">View</a>
              <a class="btn btn-light btn-sm" href="{{ route('admin.students.edit', $student) }}">Edit</a>
              <a class="btn btn-light btn-sm" href="{{ route('admin.students.enrollment.edit', $student) }}">Enrollment</a>
              @if ($student->user)
                <form method="POST" action="{{ route('admin.students.status', $student) }}" class="inline-form" onsubmit="return confirm('Change this student account status?');">
                  @csrf @method('PATCH')
                  <input type="hidden" name="is_active" value="{{ $student->user->is_active ? 0 : 1 }}">
                  <button type="submit" class="btn btn-light btn-sm">{{ $student->user->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
              @endif
              <form method="POST" action="{{ route('admin.students.destroy', $student) }}" class="inline-form" onsubmit="return confirm('Archive this student record and deactivate the linked login account? Academic history will be retained.');">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">Archive</button>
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
@endsection
