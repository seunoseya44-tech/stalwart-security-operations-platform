<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Stalwart Security Nigeria')</title>
    <meta name="description" content="@yield('description', 'Professional security guards, CCTV, access control, vehicle tracking, and risk management across Nigeria.')">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/site.css') }}">
    <style>
        .flash { margin: 24px auto 0; width: min(1280px, calc(100% - 32px)); background: #ddf7e9; color: #0f7b45; border-left: 6px solid #0f7b45; padding: 16px; border-radius: 8px; font-weight: 700; }
        .error-list { margin: 24px auto 0; width: min(1280px, calc(100% - 32px)); background: #ffdad6; color: #93000a; border-left: 6px solid #ba1a1a; padding: 16px; border-radius: 8px; }
        .admin-link-list { display: grid; gap: 8px; }
        .admin-link-list a { justify-content: flex-start; }
        .pagination { margin-top: 20px; }
    </style>
</head>
<body>
    <div class="top-strip">
        <div class="container strip-grid">
            <span><i class="material-symbols-outlined">call</i> +234 800 STALWART</span>
            <span><i class="material-symbols-outlined">mail</i> info@stalwartsecurity.ng</span>
            <span><i class="material-symbols-outlined">location_on</i> Abuja, Nigeria</span>
            <strong>Licensed private security operations</strong>
        </div>
    </div>

    <header class="site-header">
        <div class="container header-grid">
            <a class="brand" href="{{ route('home') }}">
                <span class="material-symbols-outlined">shield</span>
                <b>STALWART SECURITY</b>
            </a>
            <button class="icon-button menu-toggle" type="button" aria-label="Open menu">
                <span class="material-symbols-outlined">menu</span>
            </button>
            <nav class="nav-links" aria-label="Primary">
                <a @class(['active' => request()->routeIs('home')]) href="{{ route('home') }}">Home</a>
                <a href="{{ route('home') }}#about">About</a>
                <a @class(['active' => request()->routeIs('services.*')]) href="{{ route('services.index') }}">Services</a>
                <a href="{{ route('services.show', 'professional-security-guards') }}">Guard Services</a>
                <a href="{{ route('services.show', 'vehicle-asset-tracking') }}">Vehicle Tracking</a>
                <a @class(['active' => request()->routeIs('blog')]) href="{{ route('blog') }}">Blog</a>
                <a @class(['active' => request()->routeIs('contact')]) href="{{ route('contact') }}">Contact</a>
                <a class="button button-gold" href="{{ route('quote') }}">Request Assessment</a>
                @auth
                    <a class="button button-light" href="{{ route('notifications.index') }}">
                        Notifications
                        @if (\App\Models\AppNotification::where('user_id', auth()->id())->whereNull('read_at')->count())
                            ({{ \App\Models\AppNotification::where('user_id', auth()->id())->whereNull('read_at')->count() }})
                        @endif
                    </a>
                    <a class="button button-dark" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('staff.dashboard') }}">{{ auth()->user()->roleLabel() }}</a>
                    <form method="post" action="{{ route('logout') }}" style="margin:0">
                        @csrf
                        <button class="button button-light" type="submit">Logout</button>
                    </form>
                @else
                    <a class="button button-dark" href="{{ route('login') }}">Login</a>
                @endauth
            </nav>
        </div>
    </header>

    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="error-list">
            <strong>Please check the form:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    <footer class="footer">
        <div class="container footer-grid">
            <div>
                <a class="brand footer-brand" href="{{ route('home') }}">
                    <span class="material-symbols-outlined">shield</span>
                    <b>STALWART SECURITY</b>
                </a>
                <p>Elite manpower security, electronic surveillance, vehicle tracking, and risk management for homes, businesses, estates, schools, hotels, and organisations across Nigeria.</p>
            </div>
            <div>
                <h3>Services</h3>
                <a href="{{ route('services.show', 'professional-security-guards') }}">Security Guards</a>
                <a href="{{ route('services.show', 'cctv-access-control') }}">CCTV & Access Control</a>
                <a href="{{ route('services.show', 'vehicle-asset-tracking') }}">Vehicle Tracking</a>
                <a href="{{ route('services.show', 'security-risk-assessment') }}">Risk Assessment</a>
            </div>
            <div>
                <h3>Operations</h3>
                <a href="{{ route('quote') }}">Quote Request</a>
                <a href="{{ route('careers') }}">Careers</a>
                <a href="{{ route('login') }}">Admin Dashboard</a>
                <a href="{{ route('contact') }}">Emergency Contact</a>
            </div>
            <div>
                <h3>Contact</h3>
                <p>Plot 12, Central Business District, Abuja</p>
                <p>24/7 emergency response desk</p>
                <p>emergency@stalwartsecurity.ng</p>
            </div>
        </div>
        <div class="container copyright">Copyright {{ date('Y') }} Stalwart Security Nigeria. All rights reserved.</div>
    </footer>

    <script>
        document.querySelector('.menu-toggle')?.addEventListener('click', () => {
            document.querySelector('.nav-links')?.classList.toggle('open');
        });
        document.querySelectorAll('[data-filter]').forEach((button) => {
            button.addEventListener('click', () => {
                document.querySelectorAll('[data-filter]').forEach((item) => item.classList.toggle('active', item === button));
                document.querySelectorAll('[data-category]').forEach((card) => {
                    card.style.display = button.dataset.filter === 'all' || card.dataset.category === button.dataset.filter ? '' : 'none';
                });
            });
        });
    </script>
</body>
</html>
