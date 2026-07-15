@extends('layouts.app')

@section('title', 'Secure Login | Stalwart Security Nigeria')

@section('content')
    <section class="section">
        <div class="container">
            <div>
                <span class="eyebrow">Secure access</span>
                <h1 style="font-size:clamp(34px,5vw,56px);line-height:1.1;color:var(--primary);margin:18px 0;">Operations portal login</h1>
                <p class="muted" style="max-width:760px">Choose the portal that matches your assigned access level. Administrative areas are protected and activity is tied to individual staff accounts.</p>
            </div>
            <div class="grid grid-3" style="margin-top:32px;align-items:start">
                <article class="card card-pad">
                    <div class="icon-frame"><span class="material-symbols-outlined">admin_panel_settings</span></div>
                    <h3>Super Admin</h3>
                    <p>Full system ownership for users, roles, settings, services, operations, and reporting.</p>
                    <button class="button button-dark portal-choice" type="button" data-portal="super_admin">Select Super Admin</button>
                </article>
                <article class="card card-pad">
                    <div class="icon-frame"><span class="material-symbols-outlined">shield_person</span></div>
                    <h3>Admin</h3>
                    <p>Management access for quotes, clients, guards, deployments, incidents, and content modules.</p>
                    <button class="button button-dark portal-choice" type="button" data-portal="admin">Select Admin</button>
                </article>
                <article class="card card-pad">
                    <div class="icon-frame"><span class="material-symbols-outlined">badge</span></div>
                    <h3>Staff</h3>
                    <p>Field operations access for deployments, incidents, vehicle alerts, and assigned follow-ups.</p>
                    <button class="button button-dark portal-choice" type="button" data-portal="staff">Select Staff</button>
                </article>
            </div>
            <form class="panel form" method="post" action="{{ route('login.store') }}" style="margin-top:32px;max-width:720px">
                @csrf
                <input type="hidden" name="portal" id="portal-input" value="{{ old('portal', request('portal', 'admin')) }}">
                <div class="toolbar" style="margin-bottom:0">
                    <div>
                        <span class="badge gold" id="portal-label">Admin Portal</span>
                        <h2 style="color:var(--primary);margin:12px 0 0">Enter account credentials</h2>
                    </div>
                </div>
                <div class="field-grid">
                    <label>Email address<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
                    <label>Password<input type="password" name="password" required></label>
                </div>
                <label style="display:flex;grid-template-columns:auto 1fr;align-items:center;gap:10px;text-transform:none;font-size:14px"><input style="width:auto;min-height:auto" type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
                <button class="button button-gold" type="submit">Continue Securely</button>
            </form>
        </div>
    </section>
    <script>
        const labels = {
            super_admin: 'Super Admin Portal',
            admin: 'Admin Portal',
            staff: 'Staff Portal',
        };
        const input = document.querySelector('#portal-input');
        const label = document.querySelector('#portal-label');
        const syncPortal = (portal) => {
            input.value = portal;
            label.textContent = labels[portal];
            document.querySelectorAll('.portal-choice').forEach((button) => {
                button.classList.toggle('button-gold', button.dataset.portal === portal);
                button.classList.toggle('button-dark', button.dataset.portal !== portal);
            });
        };
        document.querySelectorAll('.portal-choice').forEach((button) => {
            button.addEventListener('click', () => syncPortal(button.dataset.portal));
        });
        syncPortal(input.value);
    </script>
@endsection
