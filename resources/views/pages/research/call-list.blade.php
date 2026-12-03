<div class="rw-call-grid">
    @foreach (array_slice(config('research-wing.calls'), 0, 2) as $slug => $call)
        <article class="rw-card rw-call">
            <div class="rw-meta">
                <span class="rw-uppercase">{{ $call['discipline'] }}</span>
                <span @class(['rw-badge', 'rw-green' => $call['status'] === 'Open', 'rw-amber' => $call['status'] !== 'Open'])>{{ $call['status'] }}</span>
            </div>
            <h3>{{ $call['title'] }}</h3>
            <p>{{ $call['description'] }}</p>
            @include('pages.research.call-terms')
            <a class="rw-text-link" href="{{ route('research.call', $slug) }}" aria-label="View call: {{ $call['title'] }}">View call <span aria-hidden="true">→</span></a>
        </article>
    @endforeach
</div>
