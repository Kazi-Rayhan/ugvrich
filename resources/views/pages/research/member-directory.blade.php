@php
    $contributors = collect(config('research-wing.publications'))
        ->flatMap(fn ($record, $slug) => array_map(fn ($author) => ['author' => $author, 'record' => $record[3], 'slug' => $slug], explode(', ', $record[4])))
        ->groupBy('author')
        ->sortKeys();
@endphp

<x-research-wing-page title="Browse members" label="Membership" intro="Sample contributors from the Research Library for this design demo.">
    <div class="rw-discipline-grid">
        @foreach ($contributors as $author => $records)
            <article class="rw-card">
                <h2>{{ $author }}</h2>
                <ul>
                    @foreach ($records as $record)
                        <li><a class="rw-text-link" href="{{ route('research.library.record', $record['slug']) }}">{{ $record['record'] }}</a></li>
                    @endforeach
                </ul>
            </article>
        @endforeach
    </div>
    <div class="rw-space"><a class="rw-text-link" href="{{ route('research.membership') }}">← Back to membership</a></div>
</x-research-wing-page>
