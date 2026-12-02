@extends('layouts.cvsu')
@section('title', 'Create student account')
@section('content')
<h1>Create student account</h1>
@if ($errors->any())<div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>@endif
<form method="POST" action="{{ route('admin.students.store') }}" novalidate>@csrf
  <div class="card wide"><h3>Account</h3><div class="form-grid"><x-field name="student_number" label="Student number" required maxlength="20" placeholder="e.g. 2026-0001" hint="This becomes the student's username." /></div><p class="muted">A temporary password is generated and shown once after creation. The student must change it at first login.</p></div>
  <div class="card wide"><h3>Personal information</h3>@include('staff.students._personal')</div>
  <div class="card wide"><h3>Enrollment</h3>@include('staff.students._enrollment')</div>
  <div class="form-actions"><button type="submit" class="btn">Create account</button><a class="btn btn-light" href="{{ route('admin.students.index') }}">Cancel</a></div>
</form>
@endsection
