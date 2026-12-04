@extends('layouts.cvsu')
@section('title', 'Student dashboard')
@section('content')
<h1>Student dashboard</h1>
<section class="welcome">
  <h2>Welcome, {{ $student?->first_name ?? auth()->user()->username }}.</h2>
  <p>Your student information and academic records are available here.</p>
</section>
@if ($student)
<div class="tiles">
  <div class="card tile"><div class="eyebrow">Student number</div><div class="big">{{ $student->student_number }}</div></div>
  <div class="card tile"><div class="eyebrow">Course</div><div class="big">{{ $student->course?->course_code ?? 'Not assigned' }}</div><div class="muted">{{ $student->course?->course_name ?? 'Course information unavailable' }}</div></div>
  <div class="card tile"><div class="eyebrow">Year level</div><div class="big">{{ $student->yearLevel?->name ?? 'Not assigned' }}</div></div>
  <div class="card tile"><div class="eyebrow">Section</div><div class="big">{{ $student->section?->section_name ?? 'Not assigned' }}</div></div>
  <div class="card tile"><div class="eyebrow">Enrollment status</div><div class="big">{{ $student->enrollment_status ?: 'Unavailable' }}</div></div>
  <div class="card tile"><div class="eyebrow">Date enrolled</div><div class="big">{{ $student->date_enrolled?->format('M j, Y') ?? 'Unavailable' }}</div></div>
</div>
<div class="card wide">
  <h3>Profile summary</h3>
  <dl class="details">
    <div><dt>Full name</dt><dd>{{ $student->fullName() }}</dd></div>
    <div><dt>Email</dt><dd>{{ $student->email }}</dd></div>
    <div><dt>Contact number</dt><dd>{{ $student->contact_number ?: '—' }}</dd></div>
  </dl>
</div>
@else
<div class="card"><h3>Student record unavailable</h3><p class="muted">There is no active student record linked to this account. Please contact the Registrar.</p></div>
@endif
@endsection
