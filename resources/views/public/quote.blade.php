@extends('layouts.app')

@section('title', 'Request a Quote | Stalwart Security Nigeria')

@section('content')
    <section class="section">
        <div class="container split">
            <div>
                <span class="eyebrow">Quote request</span>
                <h1 style="font-size:clamp(34px,5vw,56px);line-height:1.1;color:var(--primary);margin:18px 0;">Schedule a security assessment</h1>
                <p class="muted">This form persists the V1 quote fields from the brief and adds the request to the admin dashboard.</p>
            </div>
            <form class="panel form" method="post" action="{{ route('quote.store') }}">
                @csrf
                <div class="field-grid">
                    <label>Full name<input name="full_name" value="{{ old('full_name') }}" required></label>
                    <label>Company name<input name="company_name" value="{{ old('company_name') }}"></label>
                    <label>Phone number<input name="phone" value="{{ old('phone') }}" required></label>
                    <label>Email address<input type="email" name="email" value="{{ old('email') }}" required></label>
                    <label>Location<input name="location" value="{{ old('location') }}" required></label>
                    <label>Service needed<select name="service_needed">@foreach ($services as $service)<option @selected(old('service_needed', request('service')) === $service->title)>{{ $service->title }}</option>@endforeach</select></label>
                    <label>Property type<select name="property_type"><option>Corporate</option><option>Estate</option><option>Residential</option><option>School</option><option>Hotel</option><option>Event</option><option>Government</option></select></label>
                    <label>Number of guards<input name="number_of_guards" type="number" min="0" value="{{ old('number_of_guards') }}" placeholder="0 if not applicable"></label>
                    <label>Preferred start date<input name="preferred_start_date" type="date" value="{{ old('preferred_start_date') }}"></label>
                </div>
                <label>Message<textarea name="message">{{ old('message') }}</textarea></label>
                <button class="button button-gold" type="submit">Submit Quote Request</button>
            </form>
        </div>
    </section>
@endsection
