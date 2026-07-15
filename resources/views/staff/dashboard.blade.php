@extends('layouts.app')

@section('title', 'Staff Dashboard | Stalwart Security Nigeria')

@section('content')
    <section class="section">
        <div class="container">
            <div class="toolbar">
                <div>
                    <span class="eyebrow">Field operations</span>
                    <h1 style="color:var(--primary);margin:14px 0 0;">Staff Dashboard</h1>
                    <p class="muted" style="margin-top:8px">
                        Signed in as {{ auth()->user()->name }} - {{ auth()->user()->roleLabel() }}
                        @if ($guard)
                            | Linked guard: {{ $guard->guard_id_number }} / {{ $guard->full_name }}
                        @endif
                    </p>
                </div>
                <a class="button button-light" href="{{ route('home') }}">Public Site</a>
            </div>

            <div class="grid kpis">
                <article class="card card-pad kpi"><span class="material-symbols-outlined">groups</span><b>{{ $deployments->count() }}</b><span class="muted">{{ auth()->user()->isAdmin() ? 'Recent deployments' : 'Assigned deployments' }}</span></article>
                <article class="card card-pad kpi"><span class="material-symbols-outlined">report_problem</span><b>{{ $incidents->count() }}</b><span class="muted">{{ auth()->user()->isAdmin() ? 'Recent incidents' : 'Assigned incidents' }}</span></article>
                <article class="card card-pad kpi"><span class="material-symbols-outlined">location_searching</span><b>{{ $vehicleAlerts->count() }}</b><span class="muted">Vehicle alerts</span></article>
                <article class="card card-pad kpi"><span class="material-symbols-outlined">task_alt</span><b>Active</b><span class="muted">Account status</span></article>
            </div>

            <section class="panel" style="margin-top:24px">
                <div class="toolbar" style="margin-bottom:14px">
                    <div>
                        <span class="eyebrow">Field report</span>
                        <h2 style="color:var(--primary);margin:8px 0 0">Submit Incident Report</h2>
                    </div>
                </div>
                <form class="form" method="post" action="{{ route('staff.incidents.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="field-grid">
                        <label>Title<input name="title" value="{{ old('title') }}" required placeholder="Short incident headline"></label>
                        <label>Type
                            <select name="type" required>
                                @foreach (['Access violation', 'Theft attempt', 'Suspicious movement', 'Emergency', 'Equipment issue', 'Other'] as $type)
                                    <option value="{{ $type }}" @selected(old('type') === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Incident Date/Time<input type="datetime-local" name="incident_at" value="{{ old('incident_at') }}"></label>
                        <label>Location<input name="location" value="{{ old('location') }}" required placeholder="Gate, building, zone, or site"></label>
                        <label>Client / Site
                            <select name="client_id">
                                <option value="">No client selected</option>
                                @foreach ($assignedClients as $client)
                                    <option value="{{ $client->id }}" @selected((string) old('client_id') === (string) $client->id)>{{ $client->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Evidence Files<input type="file" name="evidence_upload[]" multiple></label>
                    </div>
                    <label>Description<textarea name="description" required rows="4" placeholder="What happened? Include people involved, sequence of events, and current risk.">{{ old('description') }}</textarea></label>
                    <label>Action Taken<textarea name="action_taken" rows="3" placeholder="What did you do immediately?">{{ old('action_taken') }}</textarea></label>
                    <label style="display:flex;gap:10px;align-items:center;font-weight:700"><input type="checkbox" name="police_contacted" value="1" @checked(old('police_contacted'))> Police contacted</label>
                    <button class="button button-gold" type="submit">Submit Report</button>
                </form>
            </section>

            <section class="panel" style="margin-top:24px">
                <div class="toolbar" style="margin-bottom:14px">
                    <div>
                        <span class="eyebrow">Shift activity</span>
                        <h2 style="color:var(--primary);margin:8px 0 0">Deployment Check-In / Updates</h2>
                    </div>
                </div>
                <div class="grid grid-2">
                    @forelse ($deployments as $deployment)
                        <article class="card card-pad">
                            <h3 style="color:var(--primary);margin-top:0">{{ $deployment->site_location }}</h3>
                            <p class="muted" style="margin-top:6px">{{ $deployment->client?->name ?? 'No client assigned' }} | {{ str($deployment->shift_type)->headline() }} | {{ str($deployment->status)->headline() }}</p>
                            <form class="form" method="post" action="{{ route('staff.deployments.updates.store', $deployment) }}">
                                @csrf
                                <div class="field-grid">
                                    <label>Update Type
                                        <select name="type" required>
                                            <option value="check_in">Check In</option>
                                            <option value="patrol_update">Patrol Update</option>
                                            <option value="handover">Handover</option>
                                            <option value="check_out">Check Out</option>
                                        </select>
                                    </label>
                                    <label>Reported At<input type="datetime-local" name="reported_at" value="{{ now()->format('Y-m-d\TH:i') }}"></label>
                                    <label>Location Note<input name="location_note" placeholder="Gate, block, post, or patrol point"></label>
                                </div>
                                <label>Remarks<textarea name="remarks" rows="3" placeholder="Condition of post, handover notes, patrol finding, or issue observed."></textarea></label>
                                <button class="button button-dark" type="submit">Record Update</button>
                            </form>
                        </article>
                    @empty
                        <article class="card card-pad">
                            <h3 style="color:var(--primary);margin-top:0">No assigned deployment</h3>
                            <p class="muted">Once an admin assigns your guard ID to a deployment, shift updates will appear here.</p>
                        </article>
                    @endforelse
                </div>

                <div style="margin-top:22px">
                    <h3 style="color:var(--primary)">Recent Shift Updates</h3>
                    @include('admin.partials.table', ['records' => $deploymentUpdates, 'columns' => ['deployment.site_location', 'type', 'location_note', 'reported_at']])
                </div>
            </section>

            <div class="grid grid-3" style="margin-top:24px">
                <div>
                    <h3 style="color:var(--primary)">Deployments</h3>
                    @include('admin.partials.table', ['records' => $deployments, 'columns' => ['client.name', 'site_location', 'shift_type', 'status']])
                </div>
                <div>
                    <h3 style="color:var(--primary)">Incidents</h3>
                    @include('admin.partials.table', ['records' => $incidents, 'columns' => ['title', 'type', 'location', 'status']])
                </div>
                <div>
                    <h3 style="color:var(--primary)">Vehicle Alerts</h3>
                    @include('admin.partials.table', ['records' => $vehicleAlerts, 'columns' => ['vehicle.plate_number', 'type', 'status']])
                </div>
            </div>
        </div>
    </section>
@endsection
