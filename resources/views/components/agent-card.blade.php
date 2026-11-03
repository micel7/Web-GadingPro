@props(['agent'])<article
    class="agent-card"
    data-aos="fade-up"
><a href="{{ route('agents.show', ['agent' => $agent->public_id]) }}"><img
            src="{{ $agent->photo_url }}"
            alt="{{ $agent->name }}"
            loading="lazy"
        >
        <div class="agent-info"><small>{{ $agent->position ?? 'Property Consultant' }}</small>
            <h3>{{ $agent->name }}</h3>
            <p>{{ $agent->properties_count ?? 0 }} listing aktif <span>↗</span></p>
        </div>
    </a></article>
