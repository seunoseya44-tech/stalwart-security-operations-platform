@extends('layouts.app')

@section('title', 'Security Tips | Stalwart Security Nigeria')

@section('content')
    <section class="section">
        <div class="container">
            <div class="section-title"><div><span class="eyebrow">Blog</span><h1 style="color:var(--primary);font-size:clamp(36px,5vw,60px);line-height:1.08;">Security tips and company updates</h1></div></div>
            <div class="grid grid-3">
                @foreach ($posts as $post)
                    <article class="card card-pad"><span class="badge">{{ $post->category?->name ?? 'Security Tips' }}</span><h3 style="margin-top:16px">{{ $post->title }}</h3><p>{{ $post->excerpt }}</p><p class="muted">{{ optional($post->published_at)->format('M d, Y') }}</p></article>
                @endforeach
            </div>
        </div>
    </section>
@endsection
