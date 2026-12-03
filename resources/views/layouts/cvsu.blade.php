<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Student Information System') | CvSU SIS</title>
    <link rel="stylesheet" href="{{ asset('css/cvsu.css') }}">
</head>
@php($studentPortal = auth()->check() ? auth()->user()->role === 'student' : request()->routeIs('student.login'))
<body class="{{ auth()->check() ? 'with-sidebar' : 'public' }}{{ $studentPortal ? ' student-portal' : (auth()->check() ? ' staff-portal' : '') }}">
@auth
<div class="app">
    <nav class="sidebar" id="sidebar" aria-label="Main navigation">
        <div class="side-brand">
            @if (auth()->user()->role === 'student')
                <img class="student-logo sidebar-logo" src="{{ asset('images/cvsu-logo.png') }}" alt="Cavite State University seal">
                <div><strong>Student Information System</strong><span>Cavite State University</span></div>
            @else
                <img class="student-logo sidebar-logo" src="{{ asset('images/cvsu-logo.png') }}" alt="Cavite State University seal">
                <div><strong>Student Information System</strong><span>Cavite State University</span></div>
            @endif
        </div>

        <ul>
            @if (auth()->user()->role === 'admin')
                <li><a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">@include('partials.icon', ['name' => 'dash'])Overview</a></li>
                <li><a href="{{ route('admin.students.index') }}" class="{{ request()->routeIs('admin.students.*') ? 'active' : '' }}">@include('partials.icon', ['name' => 'users'])Manage students</a></li>
                <li><a href="{{ route('admin.dashboard') }}#academic-summary">@include('partials.icon', ['name' => 'book'])Academic summary</a></li>
                <li><a href="{{ route('admin.dashboard') }}#new-students-heading">@include('partials.icon', ['name' => 'users'])Recent students</a></li>
                <li><a href="{{ route('admin.dashboard') }}#activity-heading">@include('partials.icon', ['name' => 'file'])Recent activity</a></li>
                @if (\Illuminate\Support\Facades\Route::has('admin.academics.index'))
                    <li><a href="{{ route('admin.academics.index') }}" class="{{ request()->routeIs('admin.academics.*', 'admin.courses.*', 'admin.sections.*', 'admin.year-levels.*') ? 'active' : '' }}">@include('partials.icon', ['name' => 'book'])Courses &amp; sections</a></li>
                @endif
                @if (\Illuminate\Support\Facades\Route::has('admin.reports'))
                    <li><a href="{{ route('admin.reports') }}" class="{{ request()->routeIs('admin.reports*') ? 'active' : '' }}">@include('partials.icon', ['name' => 'file'])Reports</a></li>
                @endif
                @if (\Illuminate\Support\Facades\Route::has('admin.user-roles.index'))
                    <li><a href="{{ route('admin.user-roles.index') }}" class="{{ request()->routeIs('admin.user-roles.*') ? 'active' : '' }}">@include('partials.icon', ['name' => 'users'])User roles</a></li>
                @endif
                @if (\Illuminate\Support\Facades\Route::has('admin.activity-logs.index'))
                    <li><a href="{{ route('admin.activity-logs.index') }}" class="{{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}">@include('partials.icon', ['name' => 'file'])Activity logs</a></li>
                @endif
            @elseif (auth()->user()->role === 'student')
                <li><a href="{{ route('student.dashboard') }}" class="{{ request()->routeIs('student.dashboard') ? 'active' : '' }}">@include('partials.icon', ['name' => 'dash'])Dashboard</a></li>
                <li><a href="{{ route('student.profile') }}" class="{{ request()->routeIs('student.profile*') ? 'active' : '' }}">@include('partials.icon', ['name' => 'user'])My profile</a></li>
                <li><a href="{{ route('student.academics') }}" class="{{ request()->routeIs('student.academics') ? 'active' : '' }}">@include('partials.icon', ['name' => 'book'])Academic information</a></li>
            @else
                <li><a href="{{ route('dashboard') }}" class="{{ request()->routeIs('*.dashboard', 'dashboard') ? 'active' : '' }}">@include('partials.icon', ['name' => 'dash'])Dashboard</a></li>
            @endif

            @if (auth()->user()->role === 'staff')
                <li><a href="{{ route('staff.students.index') }}" class="{{ request()->routeIs('staff.students.index', 'staff.students.show', 'staff.students.edit', 'staff.students.enrollment.*') ? 'active' : '' }}">@include('partials.icon', ['name' => 'users'])Students</a></li>
                <li><a href="{{ route('staff.students.create') }}" class="{{ request()->routeIs('staff.students.create') ? 'active' : '' }}">@include('partials.icon', ['name' => 'plus'])Register student</a></li>
                <li><a href="{{ route('staff.reports') }}" class="{{ request()->routeIs('staff.reports', 'staff.reports.*', 'staff.students.print') ? 'active' : '' }}">@include('partials.icon', ['name' => 'file'])Reports</a></li>
                <li><a href="{{ route('staff.academics') }}" class="{{ request()->routeIs('staff.academics') ? 'active' : '' }}">@include('partials.icon', ['name' => 'book'])Courses &amp; sections</a></li>
            @endif

            @if (auth()->user()->role !== 'student')
                <li><a href="{{ route('profile') }}" class="{{ request()->routeIs('profile') ? 'active' : '' }}">@include('partials.icon', ['name' => 'user'])My profile</a></li>
            @endif
        </ul>

        <div class="side-foot">Don Severino de las Alas Campus<br>Indang, Cavite</div>
    </nav>

    <div class="app-main">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false">Menu</button>
            @if (auth()->user()->role === 'student')
                <div class="topbar-title student-topbar-title"><img class="student-logo header-logo" src="{{ asset('images/cvsu-logo.png') }}" alt="Cavite State University seal"><span><small>Student Information System</small><strong>Cavite State University</strong></span></div>
            @else
                <div class="topbar-title student-topbar-title"><img class="student-logo header-logo" src="{{ asset('images/cvsu-logo.png') }}" alt="Cavite State University seal"><span><small>Student Information System</small><strong>Cavite State University</strong></span></div>
            @endif
            <div class="user-box">
                <span class="user-name">@include('partials.icon', ['name' => 'user']){{ auth()->user()->username }}</span>
                <span class="role-badge">{{ ucfirst(auth()->user()->role) }}</span>
                <form method="POST" action="{{ route('logout') }}" class="inline-form">
                    @csrf
                    <button type="submit" class="btn btn-light btn-sm">Log out</button>
                </form>
            </div>
        </header>

        <main class="content">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @yield('content')
        </main>

        <footer class="site-footer">
            &copy; {{ date('Y') }} Cavite State University. Student Information System.
        </footer>
    </div>
</div>
@else
<div class="auth-shell">
    <section class="auth-brand student-auth-brand">
            <div class="student-auth-logo"><img class="student-logo" src="{{ asset('images/cvsu-logo.png') }}" alt="Cavite State University seal"></div>
            <div class="student-brand-copy">
                <h2>Cavite State University</h2>
                <h1>Student Information System</h1>
                <p>Access your records, schedules and grades in one secure place.</p>
            </div>
            <div class="brand-campus">Don Severino de las Alas Campus &middot; Indang, Cavite</div>
    </section>

    <section class="auth-panel">
        <div class="auth-box">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @yield('content')
        </div>
        <p class="auth-foot">&copy; {{ date('Y') }} Cavite State University. Student Information System.</p>
    </section>
</div>
@endauth
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
