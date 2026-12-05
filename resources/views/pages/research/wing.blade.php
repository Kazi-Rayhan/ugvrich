@php
    $paths = [
        ['UGV Faculty', 'Lead funded research, publish through the library and supervise students.', route('research.membership')],
        ['UGV Student', 'Training, mentoring and a route into a supervised research team.', route('research.membership')],
        ['External Researcher', 'Work with our teams, data and field sites on a defined project.', route('research.membership')],
        ['Expert / Consultant', 'Advise a project on methods, sector practice or technical review.', route('research.partners')],
        ['Partner Organization', 'Commission applied research, co-fund a programme or share facilities.', route('research.partners')],
    ];
    $stages = [
        ['Register', 'Create an account, complete your profile and confirm your affiliation.'],
        ['Submit', 'Send a proposal with a question, method, team and timeline.'],
        ['Screening & ethics', 'The Research Office checks eligibility and the Ethics Committee reviews any work with people or animals.'],
        ['Review', 'Two reviewers assess originality, feasibility, impact and SDG alignment.'],
        ['Decision', 'The committee records a decision and contracting begins for funded work.'],
    ];
    $featured = [
        'salinity-intrusion-and-household-water-security' => ['Faculty research', 'Environmental science'],
        'community-health-workers-and-maternal-care' => ['Faculty research', 'Public health'],
        'post-harvest-loss-in-floating-vegetable-beds' => ['Student research', 'Agriculture'],
    ];
    $exchange = [
        'What RICH offers' => [
            'Research funding through internal and co-funded calls',
            'Researchers, students and a named academic lead',
            'Laboratory access, subject to availability',
            'Research and data-analysis software, subject to licence terms',
            'Publication and mentoring support from the Research Office',
        ],
        'What RICH asks' => [
            'Shared IP and commercialization as agreed in the project agreement',
            'Acknowledgement of RICH in outputs',
            'Ethical and integrity standards, including ethics approval before fieldwork',
            'Publication after an agreed review period',
        ],
    ];
    $policies = [
        'research-ethics' => 'Research Ethics',
        'intellectual-property' => 'Intellectual Property',
        'research-integrity-and-misconduct' => 'Research Integrity',
        'research-data-management' => 'Research Data Management',
    ];
@endphp

<x-layouts.app title="Research Wing" description="The Research Wing of UGV RICH supports researchers, experts and partners from first idea to published, applied results.">
    <div class="rw-page rw-landing" lang="en">
        <section class="rw-wrap rw-hero">
            <div class="rw-hero-copy">
                <div>
                    <p class="rw-kicker">Research Wing · University of Global Village</p>
                    <h1>Where research<br> becomes impact</h1>
                    <p class="rw-lead">The Research Wing of UGV RICH supports researchers, experts and partners from first idea to published, applied results.</p>
                </div>
                <div>
                    <div class="rw-actions">
                        <a class="rw-button rw-primary" href="{{ route('research.proposal') }}">Submit a proposal <span aria-hidden="true">→</span></a>
                        <a class="rw-button" href="{{ route('research.partners') }}">Partner with us</a>
                    </div>
                    <p class="rw-demo">Design review demo · every listing on this site is sample data</p>
                </div>
            </div>
            <img class="rw-hero-image" src="{{ asset('images/heroes/research-wing.jpg') }}" alt="University reading room with an inset view of a research laboratory" width="1254" height="1254" fetchpriority="high">
        </section>

        <section class="rw-section" id="areas">
            <div class="rw-wrap">
                <div class="rw-heading-action">
                    <div>
                        <p class="rw-kicker">Find your path</p>
                        <h2>Start where you are</h2>
                        <p class="rw-intro">Five routes into the Research Wing. Each one tells you what you can do and what the office needs from you.</p>
                    </div>
                    <span class="rw-sample">Sample routes</span>
                </div>
                <div class="rw-discipline-grid">
                    @foreach ($paths as [$title, $description, $url])
                        <article class="rw-card rw-path">
                            <h3>{{ $title }}</h3>
                            <p>{{ $description }}</p>
                            <a class="rw-text-link" href="{{ $url }}" aria-label="Get started as {{ $title }}">Get started <span aria-hidden="true">→</span></a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="rw-section rw-journey" id="journey" aria-labelledby="rw-journey-title">
            <div class="rw-wrap">
                <div class="rw-heading-action">
                    <div>
                        <p class="rw-kicker">How it works</p>
                        <h2 id="rw-journey-title">From idea to a recorded decision</h2>
                        <p class="rw-intro">Five stages, each with a named owner in the Research Office.</p>
                    </div>
                    <a class="rw-button" href="{{ route('research.funding') }}">See funding details</a>
                </div>
                <ol class="rw-stages">
                    @foreach ($stages as [$title, $description])
                        <li>
                            <p class="rw-index" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</p>
                            <h3>{{ $title }}</h3>
                            <p>{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="rw-section" id="funding-call">
            <div class="rw-wrap">
                <div class="rw-heading-action">
                    <div>
                        <p class="rw-kicker">Open calls</p>
                        <h2>Two ways in this month</h2>
                        <p class="rw-intro">Amounts and dates marked “To be announced” are not final.</p>
                    </div>
                    <span class="rw-sample">Sample calls</span>
                </div>
                <div class="rw-call-grid">
                    <article class="rw-card rw-call">
                        <div class="rw-meta">
                            <h3>Annual Faculty Research Funding</h3>
                            <span class="rw-badge">To be announced</span>
                        </div>
                        <p>Yearly funding for faculty-led projects across the four research areas of the Wing.</p>
                        <a class="rw-text-link" href="{{ route('research.overview') }}#funding-call">View details <span aria-hidden="true">→</span></a>
                    </article>
                    <article class="rw-card rw-call">
                        <div class="rw-meta">
                            <h3>Open Call for Collaboration</h3>
                            <span class="rw-badge rw-green">Always open</span>
                        </div>
                        <p>For researchers, experts and organisations that want to work with a UGV team.</p>
                        <a class="rw-text-link" href="{{ route('research.partners') }}">Apply <span aria-hidden="true">→</span></a>
                    </article>
                </div>
            </div>
        </section>

        <section class="rw-section" id="library">
            <div class="rw-wrap">
                <div class="rw-heading-action">
                    <div>
                        <p class="rw-kicker">Research Library</p>
                        <h2>Featured research</h2>
                        <p class="rw-intro">Published and in-review work from our researchers and students.</p>
                    </div>
                    <a class="rw-button" href="{{ route('research.library') }}">Browse the library</a>
                </div>
                <div class="rw-discipline-grid">
                    @foreach ($featured as $slug => [$type, $field])
                        @php [, $year, , $title, $authors] = config("research-wing.publications.$slug"); @endphp
                        <article class="rw-card rw-featured">
                            <div class="rw-meta"><span class="rw-badge">{{ $type }}</span> <span>{{ $year }}</span></div>
                            <h3><a href="{{ route('research.library.record', $slug) }}">{{ $title }}</a></h3>
                            <p>{{ $authors }}</p>
                            <p class="rw-uppercase">{{ $field }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="rw-section" aria-labelledby="rw-exchange-title">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Why work with RICH</p>
                    <h2 id="rw-exchange-title">A fair exchange, written down</h2>
                    <p class="rw-intro">Terms differ by agreement, so each engagement records what each side gives and gets.</p>
                </div>
                <div class="rw-call-grid rw-exchange-grid">
                    @foreach ($exchange as $title => $items)
                        <article class="rw-card">
                            <h3>{{ $title }}</h3>
                            <ul class="rw-checklist">
                                @foreach ($items as $item)
                                    <li><x-ui-icon name="check" class="rw-check-icon" /> {{ $item }}</li>
                                @endforeach
                            </ul>
                        </article>
                    @endforeach
                </div>
                <div class="rw-terms">
                    <p>Terms differ by agreement.</p>
                    <a class="rw-button" href="{{ route('research.policies') }}">Read the policies</a>
                </div>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-heading-action">
                    <div>
                        <p class="rw-kicker">Research Support Desk</p>
                        <h2>Twelve services, one desk</h2>
                        <p class="rw-intro">Practical help at every stage, from the first question to the final deposit.</p>
                    </div>
                    <a class="rw-button rw-primary" href="{{ route('research.support.request') }}">Request research support</a>
                </div>
                <ul class="rw-discipline-grid rw-service-grid">
                    @foreach (__('research_hub.support.items', [], 'en') as $index => $service)
                        <li><a href="{{ route('research.support.request', ['service' => $index]) }}">{{ $service }} <span aria-hidden="true">→</span></a></li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-heading-action">
                    <div>
                        <p class="rw-kicker">Governance</p>
                        <h2>Governed by published policies</h2>
                        <p class="rw-intro">The policy suite is public, versioned and applies to everyone the Wing works with.</p>
                    </div>
                    <a class="rw-button" href="{{ route('research.policies') }}">Governance</a>
                </div>
                <div class="rw-policy-grid">
                    @foreach ($policies as $slug => $title)
                        <a class="rw-card" href="{{ route('research.policy', $slug) }}"><strong>{{ $title }}</strong><span>Read the policy</span></a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="rw-section rw-newsletter" id="newsletter">
            <div class="rw-wrap">
                <div>
                    <p class="rw-kicker">Newsletter</p>
                    <h2>Research notes, once a month</h2>
                    <p class="rw-intro">New calls, published records, workshops and policy changes from the Research Wing. No more than one email a month.</p>
                </div>
                <form method="POST" action="{{ route('subscribe') }}">
                    @csrf
                    <div class="rw-newsletter-fields">
                        <label class="sr-only" for="rw-newsletter-email">Email address</label>
                        <input id="rw-newsletter-email" type="email" name="email" placeholder="you@institution.edu" value="{{ old('email') }}" autocomplete="email" maxlength="180" required @error('email') aria-invalid="true" aria-describedby="rw-newsletter-error" @enderror>
                        <button class="rw-button rw-primary" type="submit">Subscribe <span aria-hidden="true">→</span></button>
                    </div>
                    @error('email')
                        <p class="rw-newsletter-error" id="rw-newsletter-error" role="alert">{{ $message }}</p>
                    @enderror
                    @if (session('subscribed'))
                        <p role="status">{{ session('subscribed') }}</p>
                    @endif
                </form>
            </div>
        </section>
    </div>
</x-layouts.app>

