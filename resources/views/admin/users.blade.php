@extends('layouts.admin')

@section('title', 'Users & Roles | Admin')

@section('admin-content')
    <div class="toolbar">
        <div>
            <span class="eyebrow">Super Admin only</span>
            <h1 style="color:var(--primary);margin:14px 0 0;">Users & Roles</h1>
            <p class="muted" style="margin-top:8px">Create and manage system access for Super Admin, Admin, and Staff accounts.</p>
        </div>
        <a class="button button-light" href="{{ route('admin.dashboard') }}">Dashboard</a>
    </div>

    <section class="panel" style="margin-bottom:24px">
        <h2 style="color:var(--primary);margin-bottom:18px">Create Account</h2>
        <form class="form" method="post" action="{{ route('admin.users.store') }}">
            @csrf
            <div class="field-grid">
                <label>Name<input name="name" value="{{ old('name') }}" required></label>
                <label>Email<input type="email" name="email" value="{{ old('email') }}" required></label>
                <label>Password<input type="password" name="password" required minlength="8"></label>
                <label>Role
                    <select name="role" required>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Status
                    <select name="status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(old('status', 'active') === $status)>{{ str($status)->headline() }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Linked Guard ID<input name="guard_id_number" value="{{ old('guard_id_number') }}" placeholder="Staff only, for example SG-1024"></label>
            </div>
            <div class="panel" style="background:#fff;margin:8px 0 18px;padding:18px">
                <strong style="color:var(--primary)">Admin module permissions</strong>
                <p class="muted" style="margin:6px 0 14px">Super Admin receives full access automatically. Staff accounts use the linked Guard ID for field assignments.</p>
                <div class="field-grid">
                    @foreach ($moduleOptions as $value => $label)
                        <label style="display:flex;align-items:center;gap:10px;font-weight:700">
                            <input type="checkbox" name="permissions[]" value="{{ $value }}" @checked(in_array($value, old('permissions', \App\Models\User::ADMIN_MODULES), true))>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>
            <button class="button button-gold" type="submit">Create User</button>
        </form>
    </section>

    <div class="grid" style="gap:16px">
        @foreach ($users as $user)
            <article class="card card-pad">
                <form class="form" method="post" action="{{ route('admin.users.update', $user) }}">
                    @csrf
                    @method('PATCH')
                    <div class="toolbar" style="margin-bottom:0">
                        <div>
                            <span class="badge {{ $user->status === 'active' ? 'ok' : 'danger' }}">{{ str($user->status)->headline() }}</span>
                            <h3 style="margin-top:12px">{{ $user->name }}</h3>
                            <p class="muted">{{ $user->email }} | {{ $user->roleLabel() }} | Last login: {{ $user->last_login_at?->format('M d, Y H:i') ?? 'Never' }}</p>
                        </div>
                        <button class="button button-dark" type="submit">Save</button>
                    </div>
                    <div class="field-grid">
                        <label>Name<input name="name" value="{{ old("users.{$user->id}.name", $user->name) }}" required></label>
                        <label>Email<input type="email" name="email" value="{{ old("users.{$user->id}.email", $user->email) }}" required></label>
                        <label>New password<input type="password" name="password" minlength="8" placeholder="Leave blank to keep current"></label>
                        <label>Role
                            <select name="role" required>
                                @foreach ($roles as $value => $label)
                                    <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Status
                            <select name="status" required>
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected($user->status === $status)>{{ str($status)->headline() }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Linked Guard ID<input name="guard_id_number" value="{{ old("users.{$user->id}.guard_id_number", $user->guard_id_number) }}" placeholder="For staff field assignments"></label>
                    </div>
                    <div class="panel" style="background:#fff;margin-top:14px;padding:18px">
                        <strong style="color:var(--primary)">Module permissions</strong>
                        <p class="muted" style="margin:6px 0 14px">
                            {{ $user->isSuperAdmin() ? 'Full Super Admin access.' : 'Select the admin modules this account may open.' }}
                        </p>
                        <div class="field-grid">
                            @foreach ($moduleOptions as $value => $label)
                                <label style="display:flex;align-items:center;gap:10px;font-weight:700">
                                    <input type="checkbox" name="permissions[]" value="{{ $value }}" @checked(in_array($value, $user->adminPermissions(), true) || in_array('*', $user->adminPermissions(), true))>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                </form>
            </article>
        @endforeach
    </div>

    <div class="pagination">{{ $users->links() }}</div>
@endsection
