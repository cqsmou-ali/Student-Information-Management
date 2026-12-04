@extends('layouts.cvsu')
@section('title', 'Administrator dashboard')

@section('content')
<div class="page-head">
  <div>
    <p class="eyebrow page-eyebrow">System administration</p>
    <h1>Administrator dashboard</h1>
    <p class="summary-line">Overview of student records, user accounts, academic structure, and recent system activity.</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="{{ route('admin.students.index') }}">Manage student records</a>
  </div>
</div>

<section class="welcome">
  <h2>Welcome, {{ auth()->user()->full_name ?: auth()->user()->username }}.</h2>
  <p>This is your central view of the Student Information Management System. Use the summaries below to monitor records and system activity.</p>
</section>

<section aria-labelledby="overview-heading">
  <div class="section-heading">
    <h2 id="overview-heading">System overview</h2>
    <span class="muted">Current database totals</span>
  </div>
  <div class="tiles admin-stat-grid">
    <article class="card tile admin-stat">
      <div class="eyebrow">Registered students</div>
      <div class="big num">{{ number_format($stats['students']) }}</div>
      <p class="muted">Visible student records</p>
    </article>
    <article class="card tile admin-stat">
      <div class="eyebrow">Currently enrolled</div>
      <div class="big num">{{ number_format($stats['enrolled']) }}</div>
      <p class="muted">Enrollment status: Enrolled</p>
    </article>
    <article class="card tile admin-stat">
      <div class="eyebrow">Staff accounts</div>
      <div class="big num">{{ number_format($stats['staff_accounts']) }}</div>
      <p class="muted">Registrar and staff users</p>
    </article>
    <article class="card tile admin-stat">
      <div class="eyebrow">Inactive student accounts</div>
      <div class="big num">{{ number_format($stats['inactive_accounts']) }}</div>
      <p class="muted">Student logins currently disabled</p>
    </article>
    <article class="card tile admin-stat">
      <div class="eyebrow">Courses / programs</div>
      <div class="big num">{{ number_format($stats['courses']) }}</div>
      <p class="muted">Configured courses</p>
    </article>
    <article class="card tile admin-stat">
      <div class="eyebrow">Sections</div>
      <div class="big num">{{ number_format($stats['sections']) }}</div>
      <p class="muted">Configured course sections</p>
    </article>
  </div>
</section>

<div class="admin-dashboard-columns">
  <section class="card" id="academic-summary" aria-labelledby="courses-heading">
    <div class="section-heading">
      <div>
        <h2 id="courses-heading">Students by course</h2>
        <p class="muted">Counts exclude soft-deleted student records.</p>
      </div>
    </div>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr><th scope="col">Course</th><th scope="col">Program</th><th scope="col">Students</th></tr>
        </thead>
        <tbody>
          @forelse ($courseSummary as $course)
            <tr>
              <td><strong>{{ $course->course_code }}</strong></td>
              <td>{{ $course->course_name }}</td>
              <td>{{ number_format($course->student_count) }}</td>
            </tr>
          @empty
            <tr><td colspan="3" class="empty">No courses have been configured.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <section class="card" aria-labelledby="activity-heading">
    <div class="section-heading">
      <div>
        <h2 id="activity-heading">Recent system activity</h2>
        <p class="muted">Latest recorded user actions.</p>
      </div>
    </div>
    @if ($recentActivity->isEmpty())
      <p class="empty">No activity has been recorded yet.</p>
    @else
      <ol class="activity-list">
        @foreach ($recentActivity as $activity)
          <li>
            <div class="activity-topline">
              <strong>{{ str($activity->action)->replace('_', ' ')->title() }}</strong>
              <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->format('M j, Y g:i:s A \\P\\H\\T') }}</time>
            </div>
            <p>{{ $activity->details ?: 'No additional details.' }}</p>
            <small class="muted">{{ $activity->user?->username ?? 'Deleted / unavailable account' }}{{ $activity->role ? ' · ' . ucfirst($activity->role) : '' }}</small>
          </li>
        @endforeach
      </ol>
    @endif
  </section>
</div>

<section class="card" aria-labelledby="new-students-heading">
  <div class="section-heading">
    <div>
      <h2 id="new-students-heading">Recently registered students</h2>
      <p class="muted">The five most recently created visible student records.</p>
    </div>
  </div>
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th scope="col">Student number</th>
          <th scope="col">Student name</th>
          <th scope="col">Course</th>
          <th scope="col">Year level</th>
          <th scope="col">Section</th>
          <th scope="col">Enrollment status</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($recentStudents as $student)
          <tr>
            <td>{{ $student->student_number }}</td>
            <td>{{ $student->fullName() }}</td>
            <td>{{ $student->course?->course_code ?? '—' }}</td>
            <td>{{ $student->yearLevel?->name ?? '—' }}</td>
            <td>{{ $student->section?->section_name ?? '—' }}</td>
            <td><span class="badge {{ $student->enrollment_status === 'Enrolled' ? '' : 'warn' }}">{{ $student->enrollment_status }}</span></td>
          </tr>
        @empty
          <tr><td colspan="6" class="empty">No student records are available.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>

<div class="tiles">
  <article class="card tile">
    <div class="eyebrow">Account</div>
    <div class="big">{{ auth()->user()->username }}</div>
    <p class="muted">{{ auth()->user()->email }} · Administrator</p>
    <a href="{{ route('profile') }}">View administrator profile</a>
  </article>
  <article class="card tile">
    <div class="eyebrow">Account security</div>
    <p>Keep your administrator account secure by using a strong, unique password.</p>
    <a href="{{ route('password.change') }}"><strong>Change password</strong></a>
  </article>
</div>
@endsection
