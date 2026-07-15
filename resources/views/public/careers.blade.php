@extends('layouts.app')

@section('title', 'Careers | Stalwart Security Nigeria')

@section('content')
    <section class="section">
        <div class="container split">
            <div>
                <span class="eyebrow">Careers</span>
                <h1 style="font-size:clamp(34px,5vw,56px);line-height:1.1;color:var(--primary);margin:18px 0;">Recruitment and job applications</h1>
                <p class="muted">The careers module supports job posts, requirements, deadlines, CV upload readiness, ID upload readiness, guarantor details, and application statuses.</p>
            </div>
            <div class="panel">
                <h3>Open roles</h3>
                <ul class="list">
                    @foreach ($jobs as $job)
                        <li>{{ $job->title }} - {{ $job->location }} - {{ $job->type }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
@endsection
