@extends('layouts.app')

@section('title', 'Stalwart Security Nigeria | Professional Security Services')

@section('content')
    <section class="hero" style="--hero-image:url('https://lh3.googleusercontent.com/aida-public/AB6AXuDeECkEKX1ogHWbgVCCKaQUVJKreQL2GpYbwM4TWMM6hAKnNOYYy1DummQGPmRzvlT4ro9ceeH7o9FXF5qQ7aZIk6DErfcxff6WoD22rbCDrzTDbJUqRZCpGXLbo4Oi4xlj6lt_1koW8aiA7lL8viocNPQ2atMyxbKILoOJF_ed5TM6MgHTkQuUOtSyJazeRaDjrFAxnUOD-swVujPvaOwd9aEmLLy5JaYBo2BkTwqVJlJJowSZZsygjzLR7-_gXYCNxiZhx9x3P4Nl')">
        <div class="container">
            <div class="hero-content">
                <span class="eyebrow">Elite protection since 2010</span>
                <h1>Reliable security solutions for homes, businesses and organisations</h1>
                <p>Expertly trained security guards, smart surveillance, vehicle tracking, and bespoke risk management strategies designed for Nigerian operating realities.</p>
                <div class="hero-actions">
                    <a class="button button-gold" href="{{ route('quote') }}">Request a Quote</a>
                    <a class="button button-ghost" href="{{ route('services.index') }}" style="color:#fff;border-color:#fff">Explore Services</a>
                </div>
                <div class="hero-stats">
                    <div><b>1,284</b><span>Total guards</span></div>
                    <div><b>86</b><span>Active service locations</span></div>
                    <div><b>312</b><span>Tracked vehicles</span></div>
                    <div><b>24/7</b><span>Operations desk</span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="section alt" id="about">
        <div class="container split">
            <div>
                <span class="eyebrow">Strategic presence</span>
                <h2 style="font-size:clamp(30px,4vw,48px);line-height:1.12;color:var(--primary);margin:18px 0;">A disciplined security partner built around people, technology and compliance.</h2>
                <p class="muted">Stalwart Security combines licensed private guard operations, modern electronic security, and structured reporting. The operating model is designed for service visibility: clients, guards, vehicles, incidents, quotes, and deployments can all be managed from one command center.</p>
                <ul class="list" style="margin-top:24px">
                    <li>NSCDC-aware compliance document readiness for private guard operations.</li>
                    <li>Guard records, deployments, attendance, trainings, and supervisor notes.</li>
                    <li>Quote, contact, incident, vehicle tracking, and client management workflows.</li>
                </ul>
            </div>
            <div class="panel ops-panel">
                <span class="badge gold">Operations snapshot</span>
                <h3 style="font-size:28px;margin:18px 0 8px;color:#fff;">Command Center Ready</h3>
                <p>Dashboard cards and widgets are mapped to the PDF brief: services, quote requests, active clients, guards, deployments, vehicles, tracking alerts, incidents, enquiries, job applications, and service locations.</p>
                <div class="metric-row">
                    <div class="metric"><b>{{ $services->count() }}</b><span>Services</span></div>
                    <div class="metric"><b>{{ $featuredServices->count() }}</b><span>Featured services</span></div>
                    <div class="metric"><b>13</b><span>V1 modules</span></div>
                    <div class="metric"><b>30+</b><span>Database tables</span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-title">
                <div>
                    <span class="eyebrow">Service catalogue</span>
                    <h2>Professional protective services</h2>
                    <p>Filter core service categories, open details, and route users into the quote flow.</p>
                </div>
                <a class="button button-dark" href="{{ route('quote') }}">Request Assessment</a>
            </div>
            <div class="filters">
                <button class="filter active" data-filter="all">All Services</button>
                @foreach ($services->pluck('category')->filter()->unique('id') as $category)
                    <button class="filter" data-filter="{{ $category->slug }}">{{ $category->name }}</button>
                @endforeach
            </div>
            <div class="grid grid-3">
                @foreach ($featuredServices as $service)
                    @include('public.partials.service-card')
                @endforeach
            </div>
        </div>
    </section>

    <section class="section alt">
        <div class="container grid grid-3">
            <article class="card card-pad"><div class="icon-frame"><span class="material-symbols-outlined">badge</span></div><h3>Guard Management</h3><p>Profiles, documents, status, training, attendance, shifts, and deployment visibility.</p></article>
            <article class="card card-pad"><div class="icon-frame"><span class="material-symbols-outlined">location_searching</span></div><h3>Vehicle Tracking</h3><p>Live GPS readiness, route history, geo-fencing, speed alerts, device records, and subscriptions.</p></article>
            <article class="card card-pad"><div class="icon-frame"><span class="material-symbols-outlined">videocam</span></div><h3>CCTV & Equipment</h3><p>Equipment catalogue, installations, technician assignment, job status, warranty, and maintenance.</p></article>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-title"><div><span class="eyebrow">Security tips</span><h2>Blog and trust-building content</h2></div><a class="button button-light" href="{{ route('blog') }}">Read Blog</a></div>
            <div class="grid grid-3">
                @foreach ($posts as $post)
                    <article class="card card-pad"><span class="badge">{{ $post->category?->name ?? 'Security Tips' }}</span><h3 style="margin-top:16px">{{ $post->title }}</h3><p>{{ $post->excerpt }}</p></article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section alt">
        <div class="container grid grid-3">
            @foreach ($testimonials as $testimonial)
                <article class="card card-pad">
                    <span class="badge gold">{{ $testimonial->rating }} star rating</span>
                    <p style="margin-top:18px">{{ $testimonial->message }}</p>
                    <h3>{{ $testimonial->client_company }}</h3>
                    <p class="muted">{{ $testimonial->service_used }}</p>
                </article>
            @endforeach
        </div>
    </section>
@endsection
