
@extends('layouts.cvsu')

@section('title', 'Manage students')

@section('content')

{{-- Page heading --}}
<div class="page-head">
    <div>
        <p class="eyebrow page-eyebrow">
            Administrator workspace
        </p>

        <h1>Manage students</h1>

        <p class="summary-line">
            Search, filter, view, update, and archive student records.
        </p>
    </div>

    <div class="page-actions">
        <a class="btn btn-sm"
           href="{{ route('admin.students.create') }}">
            Add student
        </a>
    </div>
</div>

{{-- Search and academic filters --}}
<div class="card">
    @include('staff.students._filters', [
        'action' => route('admin.students.index'),
    ])
</div>

{{-- Student records table --}}
<div class="card">

    <div class="section-heading">
        <h2>Student records</h2>

        <span class="muted">
            {{ number_format($students->total()) }} visible record(s)
        </span>
    </div>

    <div class="table-wrap">

        <table class="data">

            <thead>
                <tr>
                    <th>Student no.</th>
                    <th>Name</th>
                    <th>Course</th>
                    <th>Year</th>
                    <th>Section</th>
                    <th>Enrollment</th>
                    <th>Account</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($students as $student)

                    <tr>

                        {{-- Student number --}}
                        <td>
                            {{ $student->student_number }}
                        </td>

                        {{-- Student name and email --}}
                        <td>
                            <a href="{{ route('admin.students.show', $student) }}">
                                {{ $student->fullName() }}
                            </a>

                            <div class="muted">
                                {{ $student->email }}
                            </div>
                        </td>

                        {{-- Academic information --}}
                        <td>
                            {{ $student->course?->course_code ?? '—' }}
                        </td>

                        <td>
                            {{ $student->yearLevel?->name ?? '—' }}
                        </td>

                        <td>
                            {{ $student->section?->section_name ?? '—' }}
                        </td>

                        {{-- Enrollment status --}}
                        <td>
                            <span class="badge {{
                                $student->enrollment_status === 'Enrolled'
                                    ? ''
                                    : (in_array(
                                        $student->enrollment_status,
                                        ['Not Enrolled', 'LOA'],
                                        true
                                    ) ? 'warn' : 'off')
                            }}">
                                {{ $student->enrollment_status }}
                            </span>
                        </td>

                        {{-- Student account status --}}
                        <td>
                            <span class="badge {{
                                $student->user?->is_active ? '' : 'off'
                            }}">
                                {{ $student->user?->is_active
                                    ? 'Active'
                                    : 'Inactive'
                                }}
                            </span>
                        </td>

                        {{-- Administrator actions --}}
                        <td>
                            <div class="page-actions">

                                {{-- View student --}}
                                <a
                                    class="btn btn-light btn-sm"
                                    href="{{ route('admin.students.show', $student) }}"
                                >
                                    View
                                </a>

                                {{-- Edit student --}}
                                <a
                                    class="btn btn-light btn-sm"
                                    href="{{ route('admin.students.edit', $student) }}"
                                >
                                    Edit
                                </a>

                                {{-- Archive student --}}
                                <form
                                    method="POST"
                                    action="{{ route('admin.students.destroy', $student) }}"
                                    class="inline-form"
                                    onsubmit="return confirm('Archive this student record and deactivate the linked login account? Academic history will be retained.');"
                                >

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="btn btn-danger btn-sm"
                                    >
                                        Archive
                                    </button>

                                </form>

                            </div>
                        </td>

                    </tr>

                @empty

                    {{-- Empty student records --}}
                    <tr>
                        <td colspan="8" class="empty">
                            No students match your search.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- Pagination --}}
    {{ $students->links('pagination.cvsu') }}

</div>

{{-- Return to admin dashboard --}}
<a href="{{ route('admin.dashboard') }}">
    &larr; Back to dashboard
</a>

@endsection
