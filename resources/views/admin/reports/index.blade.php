@extends('layouts.cvsu')
@section('title', 'Student information report')
@section('content')
<div class="page-head no-print"><div><h1>Student information report</h1><p class="muted">Generate and export a filtered report from current student and academic records.</p></div><div class="page-actions"><a class="btn btn-light btn-sm" href="{{ route('admin.reports.export', $filters) }}">Download CSV</a><button type="button" class="btn btn-sm" data-print>Print</button></div></div>
<div class="card no-print">
  <form method="GET" action="{{ route('admin.reports') }}" class="filter-bar" role="search">
    <div class="field grow"><label for="q">Search</label><input id="q" name="q" type="search" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Student name or number"></div>
    <div class="field"><label for="course_id">Course / program</label><select id="course_id" name="course_id"><option value="">All courses</option>@foreach($courses as $id => $name)<option value="{{ $id }}" @selected(($filters['course_id'] ?? '') == $id)>{{ $name }}</option>@endforeach</select></div>
    <div class="field"><label for="year_level_id">Year level</label><select id="year_level_id" name="year_level_id"><option value="">All years</option>@foreach($years as $id => $name)<option value="{{ $id }}" @selected(($filters['year_level_id'] ?? '') == $id)>{{ $name }}</option>@endforeach</select></div>
    <div class="field"><label for="section_id">Section</label><select id="section_id" name="section_id"><option value="">All sections</option>@foreach($sections as $id => $name)<option value="{{ $id }}" @selected(($filters['section_id'] ?? '') == $id)>{{ $name }}</option>@endforeach</select></div>
    <div class="field"><label for="account_status">Account status</label><select id="account_status" name="account_status"><option value="">All</option><option value="active" @selected(($filters['account_status'] ?? '') === 'active')>Active</option><option value="inactive" @selected(($filters['account_status'] ?? '') === 'inactive')>Inactive</option><option value="no_account" @selected(($filters['account_status'] ?? '') === 'no_account')>No account</option></select></div>
    <button type="submit" class="btn btn-sm">Generate report</button><a class="btn btn-light btn-sm" href="{{ route('admin.reports') }}">Clear</a>
  </form>
</div>
<section class="card report-sheet" aria-labelledby="report-heading">
  <div class="report-heading"><h2 id="report-heading">Student information report</h2><p class="muted">Generated {{ now()->format('F j, Y g:i A') }}</p></div>
  <p class="summary-line"><strong>{{ number_format($students->total()) }}</strong> matching student record(s)</p>
  <div class="selected-filters"><strong>Selected filters:</strong> {{ $selectedFilters ? implode(' · ', $selectedFilters) : 'All records' }}</div>
  <div class="table-wrap"><table class="data"><thead><tr><th>Student number</th><th>Student full name</th><th>Course / program</th><th>Year level</th><th>Section</th><th>Account status</th><th>Enrollment</th><th>Academic records</th></tr></thead><tbody>
  @forelse($students as $student)
    <tr><td>{{ $student->student_number }}</td><td>{{ $student->fullName() }}</td><td>{{ $student->course?->course_code ?? '—' }}@if($student->course?->course_name)<br><small>{{ $student->course->course_name }}</small>@endif</td><td>{{ $student->yearLevel?->name ?? '—' }}</td><td>{{ $student->section?->section_name ?? '—' }}</td><td><span class="badge {{ $student->user?->is_active ? '' : 'off' }}">{{ $student->user ? ($student->user->is_active ? 'Active' : 'Inactive') : 'No account' }}</span></td><td>{{ $student->enrollment_status }}</td><td>@if($student->grades_count)<details><summary>{{ $student->grades_count }} record(s)</summary><ul class="grade-summary">@foreach($student->grades as $grade)<li>{{ $grade->subject?->subject_code }} · {{ $grade->school_year }} · {{ $grade->semester }}: {{ $grade->grade !== null ? number_format((float) $grade->grade, 2) : ($grade->remarks ?: 'No grade') }}</li>@endforeach</ul></details>@else 0 @endif</td></tr>
  @empty<tr><td colspan="8" class="empty">No student records match the selected filters.</td></tr>@endforelse
  </tbody></table></div>
  @include('pagination.cvsu', ['paginator' => $students])
</section>
@endsection
