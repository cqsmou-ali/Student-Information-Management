@extends('layouts.cvsu')
@section('title', 'My profile')
@section('content')
<div class="page-head">
  <div><h1>My profile</h1><p class="muted">Personal and enrollment information registered by the Registrar.</p></div>
  @if ($student)<div class="page-actions"><a class="btn btn-light btn-sm" href="{{ route('student.profile.edit') }}">Edit contact information</a><a class="btn btn-light btn-sm" href="{{ route('password.change') }}">Change password</a></div>@endif
</div>
@if ($student)
<div class="card wide">
  <h3>Personal information</h3>
  <dl class="details">
    <div><dt>Student number</dt><dd>{{ $student->student_number }}</dd></div>
    <div><dt>First name</dt><dd>{{ $student->first_name }}</dd></div>
    <div><dt>Middle name</dt><dd>{{ $student->middle_name ?: '—' }}</dd></div>
    <div><dt>Last name</dt><dd>{{ $student->last_name }}</dd></div>
    <div><dt>Birthdate</dt><dd>{{ $student->birthdate?->format('F j, Y') ?? '—' }}</dd></div>
    <div><dt>Sex</dt><dd>{{ $student->sex }}</dd></div>
  </dl>
</div>
<div class="card wide">
  <h3>Contact information</h3>
  <dl class="details">
    <div><dt>Email</dt><dd>{{ $student->email }}</dd></div>
    <div><dt>Contact number</dt><dd>{{ $student->contact_number ?: '—' }}</dd></div>
    <div><dt>Address</dt><dd>{{ $student->address ?: '—' }}</dd></div>
    <div><dt>Emergency contact</dt><dd>{{ $student->emergency_contact ?: '—' }}</dd></div>
  </dl>
</div>
<div class="card wide">
  <h3>Academic and enrollment information</h3>
  <dl class="details">
    <div><dt>Course</dt><dd>{{ $student->course?->course_code ?? '—' }} — {{ $student->course?->course_name ?? 'Course unavailable' }}</dd></div>
    <div><dt>Year level</dt><dd>{{ $student->yearLevel?->name ?? '—' }}</dd></div>
    <div><dt>Assigned section</dt><dd>{{ $student->section?->section_name ?? 'Not assigned' }}</dd></div>
    <div><dt>Enrollment status</dt><dd>{{ $student->enrollment_status ?: '—' }}</dd></div>
    <div><dt>Date enrolled</dt><dd>{{ $student->date_enrolled?->format('F j, Y') ?? '—' }}</dd></div>
  </dl>
</div>
@else
<div class="card"><p class="muted">There is no active student record linked to this account. Please contact the Registrar.</p></div>
@endif
@endsection
