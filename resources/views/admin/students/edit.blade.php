@extends('layouts.cvsu')
@section('title', 'Edit student')
@section('content')
<div class="page-head">
  <div><p class="eyebrow page-eyebrow">Administrator workspace</p><h1>Edit student</h1><p class="summary-line">Update the registered information for {{ $student->student_number }}.</p></div>
  <a class="btn btn-light btn-sm" href="{{ route('admin.students.show', $student) }}">Back to record</a>
</div>
@if ($errors->any())<div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>@endif
<form method="POST" action="{{ route('admin.students.update', $student) }}" novalidate>
  @csrf
  @method('PUT')
  @include('admin.students._stale')
  <div class="card wide">
    <h3>Personal information</h3>
    <p class="muted">Student number: <strong>{{ $student->student_number }}</strong> (cannot be changed)</p>
    @include('staff.students._personal')
  </div>
  <div class="card wide">
    <h3>Reason for change</h3>
    <p class="muted">Required when changing a name, birthdate, or sex.</p>
    <x-field name="change_reason" label="Reason" maxlength="255" />
  </div>
  <div class="form-actions">
    <button type="submit" class="btn">Save changes</button>
    <a class="btn btn-light" href="{{ route('admin.students.show', $student) }}">Cancel</a>
  </div>
</form>
@endsection
