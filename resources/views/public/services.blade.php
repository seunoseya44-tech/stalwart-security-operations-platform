@extends('layouts.app')

@section('title', 'Services | Stalwart Security Nigeria')

@section('content')
    <section class="section">
        <div class="container">
            <div class="section-title">
                <div><span class="eyebrow">Dynamic catalogue</span><h1 style="color:var(--primary);font-size:clamp(36px,5vw,60px);line-height:1.08;">Services management preview</h1><p>Each service is database-backed with category, icon, image, descriptions, benefits, intended customers, FAQ, and quote route.</p></div>
            </div>
            <div class="filters">
                <button class="filter active" data-filter="all">All Services</button>
                @foreach ($categories as $category)
                    <button class="filter" data-filter="{{ $category->slug }}">{{ $category->name }}</button>
                @endforeach
            </div>
            <div class="grid grid-3">
                @foreach ($services as $service)
                    @include('public.partials.service-card')
                @endforeach
            </div>
        </div>
    </section>
@endsection
