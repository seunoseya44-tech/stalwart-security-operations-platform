@extends('layouts.app')

@section('content')
    <section class="admin-shell">
        <aside class="admin-nav">
            <h2>Command Center</h2>
            <div class="admin-link-list">
                <a class="button {{ request()->routeIs('admin.dashboard') ? 'button-dark' : 'button-light' }}" href="{{ route('admin.dashboard') }}"><span class="material-symbols-outlined">dashboard</span>Dashboard</a>
                <a class="button {{ request()->routeIs('notifications.*') ? 'button-dark' : 'button-light' }}" href="{{ route('notifications.index') }}"><span class="material-symbols-outlined">notifications</span>Notifications</a>
                @if (auth()->user()->isSuperAdmin())
                    <a class="button {{ request()->routeIs('admin.users.*') ? 'button-dark' : 'button-light' }}" href="{{ route('admin.users.index') }}"><span class="material-symbols-outlined">manage_accounts</span>Users & Roles</a>
                    <a class="button {{ request()->routeIs('admin.audit-logs.*') ? 'button-dark' : 'button-light' }}" href="{{ route('admin.audit-logs.index') }}"><span class="material-symbols-outlined">history</span>Audit Logs</a>
                @endif
                @if (auth()->user()->canAccessModule('archive'))
                    <a class="button {{ request()->routeIs('admin.archive') ? 'button-dark' : 'button-light' }}" href="{{ route('admin.archive') }}"><span class="material-symbols-outlined">archive</span>Archived</a>
                @endif
                @foreach ([
                    'services' => ['Services', 'security'],
                    'quotes' => ['Quotes', 'request_quote'],
                    'contacts' => ['Enquiries', 'mail'],
                    'guards' => ['Guards', 'badge'],
                    'deployments' => ['Deployments', 'groups'],
                    'clients' => ['Clients', 'business'],
                    'vehicles' => ['Vehicles', 'location_searching'],
                    'incidents' => ['Incidents', 'report_problem'],
                    'blog' => ['Blog', 'rss_feed'],
                    'testimonials' => ['Testimonials', 'reviews'],
                    'careers' => ['Careers', 'work'],
                    'settings' => ['Settings', 'settings'],
                ] as $slug => [$label, $icon])
                    @if (auth()->user()->canAccessModule($slug))
                        <a class="button {{ request()->route('module') === $slug ? 'button-dark' : 'button-light' }}" href="{{ route('admin.module', $slug) }}"><span class="material-symbols-outlined">{{ $icon }}</span>{{ $label }}</a>
                    @endif
                @endforeach
            </div>
        </aside>
        <div class="admin-main">
            @yield('admin-content')
        </div>
    </section>
@endsection
