<x-layouts.app title="Research Wing" description="Research at the University of Global Village in Barishal, Bangladesh.">
    <div class="rw-page" lang="en">
        <section class="rw-wrap rw-hero">
            <div class="rw-hero-copy">
                <div>
                    <p class="rw-kicker">Research Wing · University of Global Village</p>
                    <h1>Research that serves the delta, and the world beyond it.</h1>
                    <p class="rw-lead">The Research Wing connects scholars in Barishal with funding, partners and a public record of their work across health, climate, agriculture, engineering and policy.</p>
                </div>
                <div>
                    <div class="rw-actions">
                        <a class="rw-button rw-primary" href="{{ route('research.library') }}">Explore the research library <span aria-hidden="true">→</span></a>
                        <a class="rw-button" href="{{ route('research.membership') }}">Join RICH</a>
                    </div>
                    <p class="rw-demo">Design review demo · every listing on this site is sample data</p>
                </div>
            </div>
            <img class="rw-hero-image" src="{{ asset('images/heroes/research-wing.jpg') }}" alt="University reading room with an inset view of a research laboratory" width="1254" height="1254" fetchpriority="high">
        </section>

        <section class="rw-stats" aria-label="Sample Research Wing statistics">
            <dl class="rw-wrap rw-stats-grid">
                @foreach (['Affiliated researchers' => 142, 'Active research projects' => 38, 'Partner institutions' => 21, 'Research disciplines' => 9] as $label => $count)
                    <div><dt>{{ $label }}</dt><dd>{{ $count }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section class="rw-section" id="areas">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Disciplines</p>
                    <h2>Six research areas, one delta</h2>
                    <p class="rw-intro">Each area is led by a convener and supported by the Research Office, with shared access to field staff, data support and partner networks.</p>
                </div>
                <div class="rw-discipline-grid">
                    @foreach (config('research-wing.disciplines') as [$title, $description])
                        <article class="rw-card">
                            <p class="rw-index" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</p>
                            <h3>{{ $title }}</h3>
                            <p>{{ $description }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="rw-section" id="library">
            <div class="rw-wrap">
                <div class="rw-section-heading rw-heading-action">
                    <div>
                        <p class="rw-kicker">Research Library</p>
                        <h2>Recent work from our researchers</h2>
                        <p class="rw-intro">A public record of published and in-review studies. Every record here is sample data for design review.</p>
                    </div>
                    <a class="rw-button" href="{{ route('research.library') }}">All publications</a>
                </div>
                @include('pages.research.publication-list')
            </div>
        </section>

        <section class="rw-section" id="funding-call">
            <div class="rw-wrap">
                <div class="rw-section-heading rw-heading-action">
                    <div>
                        <p class="rw-kicker">Funding & Calls</p>
                        <h2>Open calls</h2>
                        <p class="rw-intro">Awards are contracted with the university. Amounts and closing dates shown here are samples.</p>
                    </div>
                    <a class="rw-button" href="{{ route('research.funding') }}">All calls</a>
                </div>
                @include('pages.research.call-list')
                <div class="rw-actions rw-space">
                    <a class="rw-text-link" href="{{ route('research.proposal') }}">Submit a research proposal <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
