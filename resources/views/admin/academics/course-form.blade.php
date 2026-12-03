@extends('layouts.cvsu')
@section('title', $course->exists ? 'Edit course' : 'Add course')
@section('content')
<h1>{{ $course->exists ? 'Edit course or program' : 'Add course or program' }}</h1>@if($errors->any())<div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>@endif
<form method="POST" action="{{ $course->exists ? route('admin.courses.update', $course) : route('admin.courses.store') }}">@csrf @if($course->exists)@method('PUT')@endif
<div class="card wide"><div class="form-grid"><x-field name="course_code" label="Course code" :value="$course->course_code" required maxlength="20" hint="Use letters, numbers and hyphens."/><x-field name="course_name" label="Program name" :value="$course->course_name" required maxlength="150"/></div><div class="field"><label for="description">Description</label><textarea id="description" name="description" maxlength="2000" rows="4">{{ old('description', $course->description) }}</textarea>@error('description')<div class="field-error">{{ $message }}</div>@enderror</div></div>
<div class="form-actions"><button class="btn" type="submit">{{ $course->exists ? 'Save changes' : 'Create course' }}</button><a class="btn btn-light" href="{{ $course->exists ? route('admin.courses.show', $course) : route('admin.academics.index') }}">Cancel</a></div></form>
@endsection
