@extends('layouts.cvsu')
@section('title', $year->exists ? 'Edit year level' : 'Add year level')
@section('content')
<h1>{{ $year->exists ? 'Edit year level' : 'Add year level' }}</h1>@if($errors->any())<div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>@endif
<p class="muted">Year levels are shared across courses. Assign a year level to a course when creating or editing its sections.</p>
<form method="POST" action="{{ $year->exists ? route('admin.year-levels.update', $year) : route('admin.year-levels.store') }}">@csrf @if($year->exists)@method('PUT')@endif
<div class="card narrow"><x-field name="name" label="Year level name" :value="$year->name" required maxlength="30" placeholder="e.g. 1st Year"/><div class="form-actions"><button class="btn" type="submit">{{ $year->exists ? 'Save changes' : 'Create year level' }}</button><a class="btn btn-light" href="{{ route('admin.academics.index') }}">Cancel</a></div></div></form>
@endsection
