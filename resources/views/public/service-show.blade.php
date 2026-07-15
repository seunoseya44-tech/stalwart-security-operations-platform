@extends('layouts.app')

@section('title', $service->title . ' | Stalwart Security Nigeria')

@section('content')
    <section class="section">
        <div class="container split">
            <div>
                <span class="eyebrow">{{ $service->category?->name }}</span>
                <h1 style="font-size:clamp(36px,5vw,60px);line-height:1.08;color:var(--primary);margin:18px 0;">{{ $service->title }}</h1>
                <p class="muted">{{ $service->short_description }}</p>
                <div class="service-meta"><span class="badge gold">Featured service</span><span class="badge">Service enquiry enabled</span><span class="badge ok">Published</span></div>
                <h3>Benefits</h3>
                <ul class="list">
                    @foreach ($service->benefits ?? [] as $benefit)
                        <li>{{ $benefit }}</li>
                    @endforeach
                </ul>
                <h3 style="margin-top:28px;">Who needs this service</h3>
                <p class="muted">{{ $service->who_needs_this }}</p>
                <div class="hero-actions">
                    <a class="button button-gold" href="{{ route('quote', ['service' => $service->title]) }}">Request Quote</a>
                    <a class="button button-light" href="{{ route('services.index') }}">Back to Services</a>
                </div>
            </div>
            <div class="card">
                <div class="media" style="min-height:420px;background-image:url('{{ $service->image }}')"></div>
                <div class="card-pad">
                    <h3>Service FAQ</h3>
                    @foreach ($service->faqs ?? [] as $faq)
                        <p><b>{{ $faq['question'] }}</b><br><span class="muted">{{ $faq['answer'] }}</span></p>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection
