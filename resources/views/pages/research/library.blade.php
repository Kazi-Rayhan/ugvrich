<x-layouts.app title="Research Library" description="A public record of research from Barishal.">
    <div class="rw-page rw-library rw-library-catalog" lang="en">
        <nav class="rw-library-breadcrumb" aria-label="Breadcrumb">
            <div class="rw-wrap">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">›</span>
                <span aria-current="page">Research Library</span>
            </div>
        </nav>

        <section class="rw-hero rw-inner-banner" aria-labelledby="rw-library-title">
            <img class="rw-hero-image" src="{{ asset('images/heroes/research-library.jpg') }}" alt="" width="1920" height="920" fetchpriority="high">
            <div class="rw-wrap">
                <p class="rw-hero-kicker">Research Library</p>
                <h1 id="rw-library-title">A public record of research from Barishal</h1>
                <p class="rw-lead">Student, faculty, product and innovation records, each with an abstract and a full page.</p>
                <span class="rw-library-sample rw-uppercase">Sample records</span>
                <div class="rw-actions">
                    @auth
                        <a class="rw-button rw-primary" href="{{ route('researcher.manuscripts.create') }}">Submit a record</a>
                    @else
                        <a class="rw-button rw-primary" href="{{ route('researcher.register') }}">Join RICH to submit a record</a>
                    @endauth
                </div>
            </div>
        </section>

        <section class="rw-wrap rw-library-grid" id="records" aria-label="Research records">
            <form role="search" method="get" action="{{ route('research.library') }}#records" x-data>
                <div class="rw-library-search">
                    <button type="submit" aria-label="Search">
                        <x-ui-icon name="search" class="h-5 w-5" />
                    </button>
                    <input type="search" name="q" aria-label="Search titles, authors and abstracts" placeholder="Search titles, authors and abstracts" value="{{ $search }}">
                </div>
                <div class="rw-library-filters">
                    @foreach (['type' => 'Type', 'department' => 'Department', 'field' => 'Field', 'sdg' => 'SDG', 'year' => 'Year', 'status' => 'Status'] as $facet => $label)
                        <select name="{{ $facet }}" aria-label="{{ $label }}" @change="$el.form.requestSubmit()">
                            <option value="">{{ $label }}: all</option>
                            @foreach ($options[$facet] as $value => $option)
                                <option value="{{ $value }}" @selected($filters[$facet] === (string) $value)>{{ $option }}</option>
                            @endforeach
                        </select>
                    @endforeach
                </div>
            </form>

            <div class="rw-library-count">
                <span>{{ $records->total() }} {{ Str::plural('record', $records->total()) }}</span>
                <a class="rw-text-link" href="{{ route('research.library') }}#records">Clear filters</a>
            </div>

            @if ($records->isNotEmpty())
                <div class="rw-discipline-grid rw-library-cards">
                    @foreach ($records as $slug => $record)
                        <article class="rw-card rw-library-tile">
                            <div class="rw-meta">
                                <span class="rw-badge">{{ $record['type'] }}</span>
                                <span>{{ $record['year'] }}</span>
                            </div>
                            <h3>{{ $record['title'] }}</h3>
                            <p class="rw-library-authors">{{ $record['authors'] }}</p>
                            <p class="rw-library-abstract">{{ $record['abstract'] }}</p>
                            @if ($record['goals'])
                                <ul class="rw-library-goals" aria-label="Sustainable Development Goals">
                                    @foreach ($record['goals'] as $goal)
                                        <li>SDG {{ $goal }} {{ $sdgs[$goal] }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            <div class="rw-library-tile-bottom">
                                <span class="rw-uppercase">{{ $record['field'] }}</span>
                                <a class="rw-text-link" href="{{ route('research.library.record', $slug) }}" aria-label="Open record: {{ $record['title'] }}">Open</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="rw-library-empty">No records match your search.</p>
            @endif

            @if ($records->hasPages())
                <nav class="rw-library-pagination" aria-label="Research record pages">
                    @if ($records->onFirstPage())
                        <span aria-disabled="true">Previous</span>
                    @else
                        <a href="{{ $records->previousPageUrl() }}">Previous</a>
                    @endif
                    @foreach ($records->getUrlRange(1, $records->lastPage()) as $page => $url)
                        @if ($page === $records->currentPage())
                            <span aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                    @if ($records->hasMorePages())
                        <a href="{{ $records->nextPageUrl() }}">Next</a>
                    @else
                        <span aria-disabled="true">Next</span>
                    @endif
                </nav>
            @endif
        </section>
    </div>
</x-layouts.app>
