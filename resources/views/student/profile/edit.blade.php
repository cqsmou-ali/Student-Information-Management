@extends('layouts.cvsu')
@section('title', 'Edit contact information')
@section('content')
<h1>Edit contact information</h1>
<p class="muted">You can update your contact number, address, and emergency contact. Identity and enrollment details are managed by the Registrar.</p>
@if ($errors->any())<div class="alert alert-error" role="alert">Please correct the highlighted fields.</div>@endif
<form method="POST" action="{{ route('student.profile.update') }}" novalidate>
  @csrf
  @method('PUT')
  <div class="card wide">
    <h3>Contact information</h3>
    <div class="form-grid">
      <x-field name="contact_number" label="Contact number" type="tel" :value="$student->contact_number" maxlength="20" />
      <x-field name="emergency_contact" label="Emergency contact" :value="$student->emergency_contact" maxlength="150" />
    </div>
    <x-field name="address" label="Address" :value="$student->address" maxlength="255" />
  </div>
  <div class="form-actions">
    <button type="submit" class="btn">Save changes</button>
    <a class="btn btn-light" href="{{ route('student.profile') }}">Cancel</a>
  </div>
</form>
@endsection
