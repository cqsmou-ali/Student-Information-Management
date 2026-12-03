@extends('layouts.cvsu')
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
@endsection
