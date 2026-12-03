<x-layouts.app title="Research Library" description="A public record of research from Barishal.">
    <div class="rw-page rw-library" lang="en">
        <nav class="rw-library-breadcrumb" aria-label="Breadcrumb">
            <div class="rw-wrap">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">›</span>
                <span aria-current="page">Research Library</span>
            </div>
        </nav>

        <section class="rw-library-hero">
            <div class="rw-wrap">
                <p class="rw-kicker">Research Library</p>
                <h1>A public record of<br class="rw-library-title-break"> research from Barishal</h1>
                <p class="rw-lead">Browse published studies and work in review. Records show the research team, discipline and current status, with a full abstract on each page.</p>
                <span class="rw-library-sample rw-uppercase">Sample records</span>
                <div class="rw-actions">
                    @auth
                        <a class="rw-button rw-primary" href="{{ route('researcher.manuscripts.create') }}">Submit a manuscript</a>
                    @else
                        <a class="rw-button rw-primary" href="{{ route('researcher.register') }}">Join RICH to submit a manuscript</a>
                    @endauth
                    <a class="rw-text-link" href="{{ route('research.library.authorship') }}">Read the authorship policy</a>
                </div>
            </div>
        </section>

        <div class="rw-wrap rw-library-grid" id="records">
            <aside aria-label="Filter research records">
                <form class="rw-library-search" role="search" method="get" action="{{ route('research.library') }}#records">
                    @if ($discipline !== '')
                        <input type="hidden" name="discipline" value="{{ $discipline }}">
                    @endif
                    <button type="submit" aria-label="Search">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg>
                    </button>
                    <input type="search" name="q" aria-label="Search titles and authors" placeholder="Search titles, authors" value="{{ $search }}">
                </form>
                <nav class="rw-library-filters" aria-labelledby="library-filter-heading">
                    <h2 id="library-filter-heading" class="rw-uppercase">Refine by discipline</h2>
                    @foreach (['' => 'All disciplines', ...$disciplines->all()] as $slug => $label)
                        <a href="{{ route('research.library', array_filter(['q' => $search, 'discipline' => $slug], fn ($value) => $value !== '')) }}#records"
                            @if ($slug === $discipline) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </aside>

            <section aria-label="Research records">
                <div class="rw-library-count">
                    <span>{{ $records->count() }} {{ Str::plural('record', $records->count()) }}</span>
                    <span class="rw-uppercase">Sample data</span>
                </div>
                @forelse ($records as $slug => [$area, $year, $status, $title, $authors, $abstract])
                    <article class="rw-library-record">
                        @include('pages.research.library-meta')
                        <h3>{{ $title }}</h3>
                        <p class="rw-library-authors">{{ $authors }}</p>
                        <p class="rw-library-abstract">{{ $abstract }}</p>
                        <a class="rw-text-link" href="{{ route('research.library.record', $slug) }}" aria-label="View record: {{ $title }}">View record <span aria-hidden="true">→</span></a>
                    </article>
                @empty
                    <p class="rw-library-record">No records match your search. <a class="rw-text-link" href="{{ route('research.library') }}#records">Clear filters</a></p>
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.app>
