@extends('layouts.admin')

@section('title', 'Admin Dashboard | Stalwart Security Nigeria')

@section('admin-content')
    <div class="toolbar">
        <div>
            <span class="eyebrow">Live command center</span>
            <h1 style="color:var(--primary);margin:14px 0 0;">Admin Dashboard</h1>
            <p class="muted" style="margin-top:8px">Signed in as {{ auth()->user()->name }} - {{ auth()->user()->roleLabel() }}</p>
        </div>
        <div style="display:flex;gap:12px;flex-wrap:wrap">
            @if (auth()->user()->isSuperAdmin())
                <a class="button button-light" href="{{ route('admin.audit-logs.index') }}">Audit Logs</a>
                <a class="button button-light" href="{{ route('admin.users.index') }}">Manage Users</a>
            @endif
            <a class="button button-gold" href="{{ route('admin.module', 'incidents') }}">Incident Desk</a>
        </div>
    </div>

    <div class="panel ops-panel" style="margin-bottom:24px">
        <div class="toolbar" style="margin-bottom:0">
            <div>
                <span class="badge gold">Operations posture</span>
                <h2 style="color:#fff;margin:14px 0 8px">Command center status: Active</h2>
                <p>Track intake, field coverage, open risk, vehicle alerts, and staff activity from one controlled workspace.</p>
            </div>
            <span class="badge ok">Authenticated</span>
        </div>
    </div>

    <div class="grid kpis">
        @foreach ($priorityKpis as $kpi)
            <article class="card card-pad kpi">
                <span class="material-symbols-outlined">{{ $kpi['icon'] }}</span>
                <b>{{ $kpi['value'] }}</b>
                <span class="muted">{{ $kpi['label'] }}</span>
                <span class="badge {{ $kpi['tone'] }}">{{ str($kpi['tone'])->headline() }}</span>
            </article>
        @endforeach
    </div>

    <div class="grid kpis" style="margin-top:16px">
        @foreach ($capacityKpis as $kpi)
            <article class="card card-pad kpi">
                <span class="material-symbols-outlined">{{ $kpi['icon'] }}</span>
                <b>{{ $kpi['value'] }}</b>
                <span class="muted">{{ $kpi['label'] }}</span>
            </article>
        @endforeach
    </div>

    <div class="grid grid-2" style="margin-top:24px">
        <section class="panel">
            <h2 style="color:var(--primary);margin-top:0">Action Queue</h2>
            <div class="grid" style="gap:10px">
                @foreach ($riskQueue as $item)
                    <a class="card card-pad" href="{{ $item['route'] }}" style="display:flex;align-items:center;justify-content:space-between;gap:12px;text-decoration:none;color:inherit">
                        <span>{{ $item['label'] }}</span>
                        <strong style="font-size:1.5rem;color:var(--primary)">{{ $item['value'] }}</strong>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="panel">
            <h2 style="color:var(--primary);margin-top:0">Status Breakdown</h2>
            <div class="grid grid-2">
                @foreach ($statusBreakdowns as $label => $items)
                    <div>
                        <h3 style="color:var(--primary);margin-bottom:10px">{{ $label }}</h3>
                        @forelse ($items as $item)
                            <div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #e8edf4;padding:8px 0">
                                <span class="muted">{{ str($item->status ?? 'unknown')->headline() }}</span>
                                <strong>{{ $item->total }}</strong>
                            </div>
                        @empty
                            <p class="muted">No records yet.</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="grid grid-2" style="margin-top:24px">
        <div>
            <h3 style="color:var(--primary)">Recent enquiries</h3>
            @include('admin.partials.table', ['records' => $messages, 'columns' => ['name', 'subject', 'status']])
        </div>
        <div>
            <h3 style="color:var(--primary)">Recent quote requests</h3>
            @include('admin.partials.table', ['records' => $quoteRequests, 'columns' => ['full_name', 'service_needed', 'status']])
        </div>
        <div>
            <h3 style="color:var(--primary)">Guard deployment summary</h3>
            @include('admin.partials.table', ['records' => $deployments, 'columns' => ['client.name', 'site_location', 'status']])
        </div>
        <div>
            <h3 style="color:var(--primary)">Recent shift updates</h3>
            @include('admin.partials.table', ['records' => $shiftUpdates, 'columns' => ['deployment.site_location', 'type', 'location_note', 'reported_at']])
        </div>
        <div>
            <h3 style="color:var(--primary)">Vehicle tracking alerts</h3>
            @include('admin.partials.table', ['records' => $vehicles, 'columns' => ['plate_number', 'tracking_status', 'last_known_location']])
        </div>
        <div>
            <h3 style="color:var(--primary)">Recent incidents</h3>
            @include('admin.partials.table', ['records' => $incidents, 'columns' => ['title', 'type', 'status']])
        </div>
        <div>
            <h3 style="color:var(--primary)">Active clients</h3>
            @include('admin.partials.table', ['records' => $clients, 'columns' => ['name', 'type', 'billing_status']])
        </div>
        @if (auth()->user()->isSuperAdmin())
            <div>
                <h3 style="color:var(--primary)">Recent audit activity</h3>
                @include('admin.partials.table', ['records' => $auditLogs, 'columns' => ['actor_name', 'action', 'module', 'created_at']])
            </div>
        @endif
    </div>
@endsection
