@extends('layouts.cvsu')
@section('title', 'Edit enrollment')
@section('content')
<div class="page-head">
  <div><p class="eyebrow page-eyebrow">Administrator workspace</p><h1>Edit enrollment</h1><p class="summary-line">{{ $student->student_number }} · {{ $student->fullName() }}</p></div>
  <a class="btn btn-light btn-sm" href="{{ route('admin.students.show', $student) }}">Back to record</a>
</div>
@if ($errors->any())<div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>@endif
<form method="POST" action="{{ route('admin.students.enrollment.update', $student) }}" novalidate>
  @csrf @method('PUT')
  @include('admin.students._stale')
  <div class="card wide">
    <h3>Enrollment information</h3>
    @include('staff.students._enrollment')
  </div>
  <div class="form-actions">
    <button type="submit" class="btn">Save enrollment</button>
    <a class="btn btn-light" href="{{ route('admin.students.show', $student) }}">Cancel</a>
  </div>
</form>
@endsection
