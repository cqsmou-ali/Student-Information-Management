@extends('layouts.cvsu')
@section('title', 'Activity logs')
@section('content')
<div class="page-head"><div><h1>Activity logs</h1><p class="muted">Read-only audit history recorded by the system.</p></div></div>
@if($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
<form method="GET" action="{{ route('admin.activity-logs.index') }}" class="card filter-bar" role="search">
  <div class="field grow"><label for="q">Search user</label><input id="q" type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Username or user name"></div>
  <div class="field"><label for="role">User role</label><select id="role" name="role"><option value="">All roles</option><option value="student" @selected(($filters['role'] ?? '') === 'student')>Student</option><option value="staff" @selected(($filters['role'] ?? '') === 'staff')>Staff / Registrar</option><option value="admin" @selected(($filters['role'] ?? '') === 'admin')>Administrator</option></select></div>
  <div class="field"><label for="action">Activity type</label><select id="action" name="action"><option value="">All activity</option>@foreach($actions as $action)<option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ \Illuminate\Support\Str::headline($action) }}</option>@endforeach</select></div>
  <div class="field"><label for="module">Affected module</label><select id="module" name="module"><option value="">All modules</option>@foreach($modules as $key => $label)<option value="{{ $key }}" @selected(($filters['module'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
  <div class="field"><label for="date_from">From date</label><input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></div>
  <div class="field"><label for="date_to">To date</label><input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></div>
  <button type="submit" class="btn btn-sm">Apply filters</button><a class="btn btn-light btn-sm" href="{{ route('admin.activity-logs.index') }}">Clear</a>
</form>
<div class="card"><p class="summary-line">{{ number_format($logs->total()) }} recorded activity(ies)</p><div class="table-wrap"><table class="data activity-logs-table"><colgroup><col class="activity-logs-col-date"><col class="activity-logs-col-user"><col class="activity-logs-col-role"><col class="activity-logs-col-activity"><col class="activity-logs-col-affected"><col class="activity-logs-col-description"><col class="activity-logs-col-details"></colgroup><thead><tr><th>Date and time</th><th>User</th><th>Role</th><th>Activity</th><th>Affected record / module</th><th>Description</th><th></th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->created_at?->format('M j, Y g:i:s A \\P\\H\\T') ?? '—' }}</td><td>{{ $log->actor_name }}</td><td><span class="badge role-label {{ $log->role ? 'role-'.$log->role : 'off' }}">{{ $log->role ? ['student' => 'Student', 'staff' => 'Staff / Registrar', 'admin' => 'Administrator'][$log->role] ?? ucfirst($log->role) : 'Unknown' }}</span></td><td>{{ $log->action_label }}</td><td><strong>{{ $log->affected_label }}</strong><br><small>{{ $log->module_label }}</small></td><td>{{ \Illuminate\Support\Str::limit($log->safe_description ?: 'No description recorded.', 120) }}</td><td><a href="{{ route('admin.activity-logs.show', $log) }}">Details</a></td></tr>
@empty<tr><td colspan="7" class="empty">{{ collect($filters)->filter()->isNotEmpty() ? 'No activity matches the selected filters.' : 'No activity has been recorded yet.' }}</td></tr>@endforelse
</tbody></table></div>@include('pagination.cvsu', ['paginator' => $logs])</div>
@endsection
