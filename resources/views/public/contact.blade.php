@extends('layouts.app')

@section('title', 'Contact | Stalwart Security Nigeria')

@section('content')
    <section class="section alt">
        <div class="container split">
            <div>
                <span class="eyebrow">24/7 contact desk</span>
                <h1 style="font-size:clamp(34px,5vw,56px);line-height:1.1;color:var(--primary);margin:18px 0;">Talk to operations</h1>
                <p class="muted">For urgent coverage, CCTV support, vehicle alerts, recruitment, or general enquiries.</p>
                <div class="grid grid-2" style="margin-top:24px">
                    <div class="panel"><span class="badge gold">Emergency</span><h3>+234 800 STALWART</h3><p class="muted">Rapid response desk</p></div>
                    <div class="panel"><span class="badge">Office</span><h3>Abuja, Nigeria</h3><p class="muted">Central operations</p></div>
                </div>
            </div>
            <form class="panel form" method="post" action="{{ route('contact.store') }}">
                @csrf
                <div class="field-grid">
                    <label>Name<input name="name" value="{{ old('name') }}" required></label>
                    <label>Phone<input name="phone" value="{{ old('phone') }}"></label>
                    <label>Email<input type="email" name="email" value="{{ old('email') }}" required></label>
                    <label>Subject<input name="subject" value="{{ old('subject') }}" required></label>
                </div>
                <label>Message<textarea name="message" required>{{ old('message') }}</textarea></label>
                <button class="button button-dark" type="submit">Send Message</button>
            </form>
        </div>
    </section>
@endsection
