@extends('layouts.cvsu')
@section('title', 'Edit student account')
@section('content')
<h1>Edit student account</h1><p class="muted">Student number: <strong>{{ $student->student_number }}</strong> (cannot be changed)</p>
@if ($errors->hasAny(array_diff($errors->keys(), ['loaded_at'])))<div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>@endif
@include('staff.students._stale')
<form method="POST" action="{{ route('admin.students.update', $student) }}" novalidate>@csrf @method('PUT')<input type="hidden" name="loaded_at" value="{{ old('loaded_at', $student->editVersion()) }}">
  <div class="card wide"><h3>Personal information</h3>@include('staff.students._personal')<div class="field"><label for="change_reason">Reason for change</label><input id="change_reason" name="change_reason" type="text" maxlength="255" value="{{ old('change_reason') }}" aria-describedby="reason-help"><small id="reason-help" class="muted">Required when changing the student's name, birthdate or sex.</small>@error('change_reason')<div class="field-error">{{ $message }}</div>@enderror</div></div>
  <div class="form-actions"><button class="btn" type="submit">Save changes</button><a class="btn btn-light" href="{{ route('admin.students.show', $student) }}">Cancel</a></div>
</form>
@endsection
