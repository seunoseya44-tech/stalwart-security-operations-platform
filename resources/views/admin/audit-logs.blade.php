@extends('layouts.admin')

@section('title', 'Audit Logs | Admin')

@section('admin-content')
    <div class="toolbar">
        <div>
            <span class="eyebrow">Super Admin only</span>
            <h1 style="color:var(--primary);margin:14px 0 0;">Audit Logs</h1>
            <p class="muted" style="margin-top:8px">Track administrative and staff portal activity across the system.</p>
        </div>
        <a class="button button-light" href="{{ route('admin.dashboard') }}">Dashboard</a>
    </div>

    <form class="filters" method="get">
        <select class="filter" name="module" onchange="this.form.submit()">
            <option value="">All modules</option>
            @foreach ($modules as $module)
                <option value="{{ $module }}" @selected(request('module') === $module)>{{ str($module)->headline() }}</option>
            @endforeach
        </select>
        <select class="filter" name="action" onchange="this.form.submit()">
            <option value="">All actions</option>
            @foreach ($actions as $action)
                <option value="{{ $action }}" @selected(request('action') === $action)>{{ str($action)->headline() }}</option>
            @endforeach
        </select>
        <a class="filter" href="{{ route('admin.audit-logs.index') }}">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Time</th>
                <th>Actor</th>
                <th>Action</th>
                <th>Module</th>
                <th>Description</th>
                <th>Source</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->created_at->format('M d, Y H:i') }}</td>
                    <td>
                        <strong>{{ $log->actor_name ?? 'System' }}</strong>
                        <br><span class="muted">{{ str($log->actor_role ?? 'system')->headline() }}</span>
                    </td>
                    <td><span class="badge">{{ str($log->action)->headline() }}</span></td>
                    <td>{{ str($log->module ?? '-')->headline() }}</td>
                    <td>
                        <strong>{{ $log->description }}</strong>
                        @if ($log->metadata)
                            <br><span class="muted">{{ collect($log->metadata)->map(fn ($value, $key) => str($key)->headline().': '.(is_array($value) ? implode(', ', $value) : $value))->implode(' | ') }}</span>
                        @endif
                    </td>
                    <td>
                        {{ $log->ip_address ?? '-' }}
                        <br><span class="muted">Record #{{ $log->auditable_id ?? '-' }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No audit logs yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">{{ $logs->links() }}</div>
@endsection
