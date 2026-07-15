<article class="card service-card" data-category="{{ $service->category?->slug }}">
    <div class="media" style="background-image:url('{{ $service->image }}')"></div>
    <div class="card-pad">
        <div class="icon-frame"><span class="material-symbols-outlined">{{ $service->icon }}</span></div>
        <h3>{{ $service->title }}</h3>
        <p>{{ $service->short_description }}</p>
        <div class="service-meta">
            <span class="badge">{{ $service->category?->name }}</span>
            @if ($service->is_featured)
                <span class="badge gold">Featured</span>
            @endif
        </div>
        <a class="button button-dark" href="{{ route('services.show', $service) }}">View Details</a>
    </div>
</article>
