
@extends('layouts.cvsu')

@section('title', $student->fullName())

@section('content')

{{-- Page heading and administrator actions --}}
<div class="page-head">
    <div>
        <p class="eyebrow page-eyebrow">Administrator workspace</p>
        <h1>{{ $student->fullName() }}</h1>
        <p class="summary-line">
            Student account details · {{ $student->student_number }}
        </p>
    </div>

    <div class="page-actions">
        <a class="btn btn-light btn-sm"
           href="{{ route('admin.students.edit', $student) }}">
            Edit profile
        </a>

        <a class="btn btn-light btn-sm"
           href="{{ route('admin.students.enrollment.edit', $student) }}">
            Edit enrollment
        </a>

        {{-- Activate or deactivate student account --}}
        @if ($student->user)
            <form method="POST"
                action="{{ route('admin.students.status', $student) }}"
                class="inline-form"
                onsubmit="return confirm('Are you sure you want to change this student account status?');">

                @csrf
                @method('PATCH')

                <input type="hidden"
                      name="is_active"
                      value="{{ $student->user->is_active ? 0 : 1 }}">

                <button type="submit"
                        class="btn btn-sm {{ $student->user->is_active ? 'btn-light' : '' }}">

                    {{ $student->user->is_active ? 'Deactivate account' : 'Activate account' }}

        
                </button>
            </form>
        @endif

        {{-- Archive student record --}}
        <form method="POST"
              action="{{ route('admin.students.destroy', $student) }}"
              class="inline-form"
              onsubmit="return confirm('Archive this student record and deactivate the linked login account? Academic history will be retained.');">

            @csrf
            @method('DELETE')

            <button type="submit" class="btn btn-danger btn-sm">
                Archive student
            </button>
        </form>
    </div>
</div>

{{-- Successful operation messages --}}
@if (session('status'))
    <div class="alert alert-success" role="status">
        {{ session('status') }}
    </div>
@endif

{{-- Temporary password after registration --}}
@if ($temporaryPassword)
    <div class="alert alert-warning" role="alert">
        Give this temporary password to the student:
        <code class="temp">{{ $temporaryPassword }}</code>
        <br>
        Username:
        <strong>{{ $student->student_number }}</strong>.
        It is shown only once, and the student must change it at first login.
    </div>
@endif

{{-- Account information --}}
<div class="card wide">
    <h3>Account</h3>

    <dl class="details">
        <div>
            <dt>Student number</dt>
            <dd>{{ $student->student_number }}</dd>
        </div>

        <div>
            <dt>Username</dt>
            <dd>{{ $student->user?->username ?? $student->student_number }}</dd>
        </div>

        <div>
            <dt>Account status</dt>
            <dd>
                <span class="badge {{ $student->user?->is_active ? '' : 'off' }}">
                    {{ $student->user?->is_active ? 'Active' : 'Inactive' }}
                </span>
            </dd>
        </div>

        <div>
            <dt>Email</dt>
            <dd>{{ $student->email ?: '—' }}</dd>
        </div>

        <div>
            <dt>Enrollment status</dt>
            <dd>
                <span class="badge {{ $student->enrollment_status === 'Enrolled' ? '' : 'warn' }}">
                    {{ $student->enrollment_status }}
                </span>
            </dd>
        </div>

        @if ($student->user)
            <div>
                <dt>Password requirement</dt>
                <dd>
                    {{ $student->user->must_change_password ? 'Must change at next login' : 'No password change required' }}
                </dd>
            </div>
        @endif
    </dl>
</div>

{{-- Personal information --}}
<div class="card wide">
    <h3>Personal information</h3>

    <dl class="details">
        <div>
            <dt>Full name</dt>
            <dd>{{ $student->fullName() }}</dd>
        </div>

        <div>
            <dt>Birthdate</dt>
            <dd>{{ $student->birthdate?->format('F j, Y') ?? '—' }}</dd>
        </div>

        <div>
            <dt>Sex</dt>
            <dd>{{ $student->sex ?: '—' }}</dd>
        </div>

        <div>
            <dt>Contact number</dt>
            <dd>{{ $student->contact_number ?: '—' }}</dd>
        </div>

        <div>
            <dt>Address</dt>
            <dd>{{ $student->address ?: '—' }}</dd>
        </div>

        <div>
            <dt>Emergency contact</dt>
            <dd>{{ $student->emergency_contact ?: '—' }}</dd>
        </div>
    </dl>
</div>

{{-- Enrollment information --}}
<div class="card wide">
    <h3>Enrollment information</h3>

    <dl class="details">
        <div>
            <dt>Course</dt>
            <dd>
                {{ $student->course?->course_code ?? '—' }}
                @if ($student->course?->course_name)
                    — {{ $student->course->course_name }}
                @endif
            </dd>
        </div>

        <div>
            <dt>Year level</dt>
            <dd>{{ $student->yearLevel?->name ?? '—' }}</dd>
        </div>

        <div>
            <dt>Section</dt>
            <dd>{{ $student->section?->section_name ?? 'Not assigned' }}</dd>
        </div>

        <div>
            <dt>Date enrolled</dt>
            <dd>{{ $student->date_enrolled?->format('F j, Y') ?? '—' }}</dd>
        </div>
    </dl>
</div>

{{-- Academic subjects and grades --}}
<div class="card wide">
    <h3>Academic information</h3>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Units</th>
                    <th>School year</th>
                    <th>Semester</th>
                    <th>Grade</th>
                    <th>Remarks</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($student->grades as $grade)
                    <tr>
                        <td>
                            {{ $grade->subject?->subject_code ?? '—' }}
                            @if ($grade->subject?->subject_title)
                                — {{ $grade->subject->subject_title }}
                            @endif
                        </td>

                        <td>{{ $grade->subject?->units ?? '—' }}</td>
                        <td>{{ $grade->school_year ?? '—' }}</td>
                        <td>{{ $grade->semester ?? '—' }}</td>

                        <td>
                            {{ $grade->grade !== null ? number_format($grade->grade, 2) : '—' }}
                        </td>

                        <td>{{ $grade->remarks ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">
                            No academic records yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Back to student records --}}
<div class="form-actions no-print">
    <a class="btn btn-light"
       href="{{ route('admin.students.index') }}">
        &larr; Back to students
    </a>
</div>

@endsection
