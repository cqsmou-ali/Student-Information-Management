{{-- The version is always read from the current database record, not old() input. --}}
<input type="hidden" name="loaded_at" value="{{ $student->editVersion() }}">
@error('loaded_at')
  <div class="alert alert-warning" role="alert">
    <strong>{{ $message }}</strong><br>
    Your edits are still in the form below. Reload the page to see the latest saved version before submitting again.
    <a href="{{ route('admin.students.edit', $student) }}">Reload this form</a>.
  </div>
@enderror
