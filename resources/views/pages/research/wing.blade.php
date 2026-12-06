@php
    $stages = [
        ['Register', 'Create an account, complete your profile and confirm your affiliation.'],
        ['Submit', 'Send a proposal with a question, method, team and timeline.'],
        ['Screening & ethics', 'The Research Office checks eligibility and the Ethics Committee reviews any work with people or animals.'],
        ['Review', 'Two reviewers assess originality, feasibility, impact and SDG alignment.'],
        ['Decision', 'The committee records a decision and contracting begins for funded work.'],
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
        <section class="rw-hero" aria-labelledby="rw-hero-title">
            <img class="rw-hero-image" src="{{ asset('images/heroes/research-wing.jpg') }}" alt="" width="1254" height="1254" fetchpriority="high">
            <div class="rw-wrap">
                <p class="rw-hero-kicker">Research Wing <span aria-hidden="true">&middot;</span> University of Global Village</p>
                <h1 id="rw-hero-title">Where research<br> becomes impact</h1>
                <p class="rw-lead">The Research Wing of UGV RICH supports researchers, experts and partners from first idea to published, applied results.</p>
                <div class="rw-actions">
                    <a class="rw-button rw-primary" href="#areas">Learn more <span aria-hidden="true">&rarr;</span></a>
                    {{-- <a class="rw-button" href="{{ route('research.partners') }}">Partner with us</a> --}}
                </div>
                {{-- <p class="rw-demo">Design review demo <span aria-hidden="true">&middot;</span> every listing on this site is sample data</p> --}}
            </div>
        </section>

        <section class="rw-section" id="areas" aria-labelledby="rw-registration-path-heading">
            <div class="rw-wrap">
                <x-research-registration-paths />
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

