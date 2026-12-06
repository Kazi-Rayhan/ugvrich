@php
    $programmes = [
        ['Research Fellowship', 'To be announced', 'Protected time and mentorship for one substantial piece of research, with a publication expectation at the end of the year.', '12 months', 'Full-time, Barishal'],
        ['Seed Grant Programme', 'Open', 'Small grants that let a team collect the pilot data needed to pursue larger national or international funding.', '18 months', 'Project-based'],
        ['Visiting Scholar Residency', 'To be announced', 'Desk space, library access and a seminar slot for scholars from other institutions working on delta-related questions.', '3 to 6 months', 'On campus'],
        ['Doctoral Fieldwork Support', 'Open', 'Field costs, local research assistants and data management support for doctoral candidates working in the division.', 'Up to 9 months', 'Field-based'],
        ['Industry Residency', 'To be announced', 'An engineer or analyst embedded with a research team to turn a practical problem into a testable study.', '6 months', 'Hybrid'],
        ['Summer Research School', 'Applications open', 'Methods training in quantitative and qualitative research for postgraduate students, taught by UGV faculty and visiting scholars.', '4 weeks', 'On campus'],
    ];
@endphp

<x-layouts.app title="Programs" description="Research Wing programmes for postgraduate students, academic researchers and industry partners.">
    <div class="rw-page rw-library rw-programs" lang="en">
        <nav class="rw-library-breadcrumb" aria-label="Breadcrumb">
            <div class="rw-wrap">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">›</span>
                <span aria-current="page">Programs</span>
            </div>
        </nav>

        <section class="rw-hero rw-inner-banner" aria-labelledby="rw-programs-title">
            <img class="rw-hero-image" src="{{ asset('media/services/education-research-consultancy.jpg') }}" alt="" width="900" height="600" fetchpriority="high">
            <div class="rw-wrap">
                <p class="rw-hero-kicker">Programs</p>
                <h1 id="rw-programs-title">Structured support across a research career</h1>
                <p class="rw-lead">From a first doctoral fieldwork season to an industry residency, our programmes provide time, funding and mentorship. Intakes marked “To be announced” will open once dates are confirmed.</p>
                <span class="rw-library-sample rw-uppercase">Sample programmes</span>
                <div class="rw-actions">
                    <a class="rw-button rw-primary" href="{{ route(auth()->check() ? 'researcher.dashboard' : 'researcher.register') }}">{{ auth()->check() ? 'Open Researcher Portal' : 'Join RICH to take part' }} <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Programmes</p>
                    <h2>Six ways to join a research team</h2>
                </div>
                <div class="rw-discipline-grid">
                    @foreach ($programmes as [$title, $status, $description, $duration, $mode])
                        <article class="rw-card rw-program-card">
                            <div class="rw-program-heading">
                                <h3>{{ $title }}</h3>
                                <span @class(['rw-badge', 'rw-green' => $status !== 'To be announced', 'rw-library-pending' => $status === 'To be announced'])>{{ $status }}</span>
                            </div>
                            <p>{{ $description }}</p>
                            <dl class="rw-call-terms">
                                <div><dt>Duration</dt><dd>{{ $duration }}</dd></div>
                                <div><dt>Mode</dt><dd>{{ $mode }}</dd></div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Not sure where to start</p>
                    <h2>Talk to the Research Office</h2>
                </div>
                <div class="rw-card rw-program-contact">
                    <p>The office can tell you which programme fits your career stage and which funding calls are open. Bring a one-paragraph outline of what you want to study.</p>
                    <a class="rw-text-link" href="{{ route('contact') }}#message-form">Contact the Research Office</a>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
