@php
  $selectedCourse = (string) old('course_id', $student->course_id ?? '');
  $selectedYear = (string) old('year_level_id', $student->year_level_id ?? '');
  $selectedSection = (string) old('section_id', $student->section_id ?? '');
  $matchingSections = collect($sectionOptions)->filter(fn ($section) => $section['course_id'] === $selectedCourse && $section['year_level_id'] === $selectedYear);
@endphp
<div class="form-grid">
  <x-select-field name="course_id" label="Course" :options="$courses" :value="$selectedCourse" required />
  <x-select-field name="year_level_id" label="Year level" :options="$years" :value="$selectedYear" required />
  <div class="field {{ $errors->has('section_id') ? 'has-error' : '' }}">
    <label for="section_id">Section</label>
    <select id="section_id" name="section_id" data-dependent-sections="{{ json_encode($sectionOptions) }}" @disabled($selectedCourse === '' || $selectedYear === '')>
      <option value="">{{ $selectedCourse === '' || $selectedYear === '' ? 'Select a course and year level first' : ($matchingSections->isEmpty() ? 'No matching sections available' : 'Select a section') }}</option>
      @foreach ($matchingSections as $section)
        <option value="{{ $section['id'] }}" @selected($selectedSection === $section['id'])>{{ $section['label'] }}</option>
      @endforeach
    </select>
    @error('section_id')<div class="field-error">{{ $message }}</div>@enderror
  </div>
  <x-select-field name="enrollment_status" label="Enrollment status" :options="$statuses" :value="$student->enrollment_status ?? 'Enrolled'" required />
  <x-field name="date_enrolled" label="Date enrolled" type="date" :value="isset($student) ? $student->date_enrolled?->format('Y-m-d') : date('Y-m-d')" required />
</div>
