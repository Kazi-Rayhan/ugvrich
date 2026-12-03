<div class="rw-publications">
    @foreach (array_slice(config('research-wing.publications'), 0, 3) as [$discipline, $year, $status, $title, $authors])
        <article @class(['rw-publication-review' => $status === 'Under review'])>
            <div class="rw-meta">
                <span class="rw-uppercase">{{ $discipline }}</span><span aria-hidden="true">·</span><span>{{ $year }}</span>
                <span @class(['rw-badge', 'rw-green' => $status === 'Published'])>{{ $status }}</span>
            </div>
            <h3>{{ $title }}</h3>
            <p>{{ $authors }}</p>
        </article>
    @endforeach
</div>
