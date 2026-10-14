@props(['project'])<article class="property-card project-card"><a
        href="{{ route('projects.show', $project) }}"
    >
        <div class="property-image"><img
                src="{{ $project->cover_url }}"
                alt="{{ $project->title }}"
                loading="lazy"
            ><span class="recommendation-tag">Primary</span></div>
        <div class="property-content">
            <p class="property-location">{{ $project->area }}, {{ $project->city }}</p>
            <h3>{{ $project->title }}</h3>
            <p>{{ $project->developer }}</p>
            <p class="property-price">Mulai {{ $project->price_label }}</p>
            <small>{{ $project->property_type }} · Lihat proyek →</small>
        </div>
    </a></article>
