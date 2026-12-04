@extends('layouts.cvsu')
@section('title', 'Academic information')
@section('content')
<h1>Academic information</h1>
<p class="muted">Your course and enrollment placement, plus academic records currently available to you.</p>
@if ($student)
<div class="card wide">
  <h3>Current placement</h3>
  <dl class="details">
    <div><dt>Course</dt><dd>{{ $student->course?->course_code ?? '—' }} — {{ $student->course?->course_name ?? 'Course unavailable' }}</dd></div>
    <div><dt>Year level</dt><dd>{{ $student->yearLevel?->name ?? '—' }}</dd></div>
    <div><dt>Section</dt><dd>{{ $student->section?->section_name ?? 'Not assigned' }}</dd></div>
    <div><dt>Enrollment status</dt><dd>{{ $student->enrollment_status ?: '—' }}</dd></div>
  </dl>
</div>
<div class="card wide">
  <h3>Academic records</h3>
  <div class="table-wrap"><table class="data">
    <thead><tr><th>Subject</th><th>Units</th><th>School year</th><th>Semester</th><th>Grade</th><th>Remarks</th></tr></thead>
    <tbody>
    @forelse ($student->grades as $grade)
      <tr><td>{{ $grade->subject?->subject_code ?? '—' }} — {{ $grade->subject?->subject_title ?? 'Subject unavailable' }}</td><td>{{ $grade->subject?->units ?? '—' }}</td><td>{{ $grade->school_year }}</td><td>{{ $grade->semester }}</td><td>{{ $grade->grade !== null ? number_format($grade->grade, 2) : '—' }}</td><td>{{ $grade->remarks ?: '—' }}</td></tr>
    @empty
      <tr><td colspan="6" class="empty">No academic records are available yet.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
@else
<div class="card"><p class="muted">There is no active student record linked to this account. Please contact the Registrar.</p></div>
@endif
@endsection
