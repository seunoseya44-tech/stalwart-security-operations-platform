@extends('layouts.app')

@section('title', 'Notifications | Stalwart Security Nigeria')

@section('content')
    <section class="section">
        <div class="container">
            <div class="toolbar">
                <div>
                    <span class="eyebrow">Workflow center</span>
                    <h1 style="color:var(--primary);margin:14px 0 0;">Notifications</h1>
                    <p class="muted" style="margin-top:8px">Assignments, incident updates, and operational alerts for your account.</p>
                </div>
                <a class="button button-light" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('staff.dashboard') }}">Dashboard</a>
            </div>

            <div class="grid" style="gap:14px">
                @forelse ($notifications as $notification)
                    <article class="card card-pad" style="border-left:6px solid {{ $notification->read_at ? '#d9e2ef' : 'var(--gold)' }}">
                        <div class="toolbar" style="margin-bottom:0">
                            <div>
                                <span class="badge {{ $notification->type === 'warning' ? 'danger' : 'ok' }}">{{ str($notification->type)->headline() }}</span>
                                <h3 style="color:var(--primary);margin:10px 0 6px">{{ $notification->title }}</h3>
                                <p class="muted">{{ $notification->message }}</p>
                                <p class="muted" style="margin-top:8px">{{ $notification->created_at->format('M d, Y H:i') }}</p>
                            </div>
                            <div style="display:flex;gap:8px;flex-wrap:wrap">
                                @if ($notification->action_url)
                                    <a class="button button-dark" href="{{ $notification->action_url }}">Open</a>
                                @endif
                                @unless ($notification->read_at)
                                    <form method="post" action="{{ route('notifications.read', $notification) }}" style="margin:0">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button button-light" type="submit">Mark Read</button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    </article>
                @empty
                    <article class="card card-pad">
                        <h3 style="color:var(--primary);margin-top:0">No notifications yet</h3>
                        <p class="muted">New assignments and workflow updates will appear here.</p>
                    </article>
                @endforelse
            </div>

            <div class="pagination">{{ $notifications->links() }}</div>
        </div>
    </section>
@endsection
