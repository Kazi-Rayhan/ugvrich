@php
    $collaboration = [
        'Local context, real access' => 'Field teams and long-standing relationships across Barishal division, from union health offices to coastal unions.',
        'Methods you can rely on' => 'Ethics-reviewed protocols, documented data handling and results reported in plain language as well as academically.',
        'Shared infrastructure' => 'Laboratory space, data support and a seminar programme, with a single contract and named academic lead.',
    ];
    $models = [
        ['Contract research', 'Applied research project', 'A defined question, a named academic lead and a delivery timeline, typically six to eighteen months.'],
        ['Six months', 'Industry residency', 'An engineer or analyst embedded with a research team to turn a practical problem into a testable study.'],
        ['Open call', 'Co-funded programme', "A joint call with a funder or institution, assessed through the Research Wing's peer review process."],
    ];
    $partners = [
        'Barishal Divisional Health Directorate' => 'Government',
        'Coastal Development Foundation' => 'Civil society',
        'Delta AgriTech Ltd.' => 'Industry',
        'Bangladesh Rice Research Institute' => 'Research institute',
        'University of Dhaka, Department of Geography' => 'Academia',
        'Southern Delta Water Alliance' => 'Civil society',
    ];
@endphp

<x-layouts.app title="Partner With Us" description="Explore research partnerships with the UGV RICH Research Wing.">
    <div class="rw-page rw-library rw-partners" lang="en">
        <nav class="rw-library-breadcrumb" aria-label="Breadcrumb">
            <div class="rw-wrap">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">›</span>
                <span aria-current="page">Partner With Us</span>
            </div>
        </nav>

        <section class="rw-hero rw-inner-banner" aria-labelledby="rw-partners-title">
            <img class="rw-hero-image" src="{{ asset('media/services/business-management-consultancy.jpg') }}" alt="" width="900" height="600" fetchpriority="high">
            <div class="rw-wrap">
                <p class="rw-hero-kicker">Partner With Us</p>
                <h1 id="rw-partners-title">Bring a real problem. Leave with a tested answer.</h1>
                <p class="rw-lead">The Research Wing works with government offices, civil society and companies on questions that need evidence. Partnerships are agreed in writing before work begins, with ownership and publication rights set out up front.</p>
                <span class="rw-library-sample rw-uppercase">Sample partners</span>
                <div class="rw-actions">
                    <a class="rw-button rw-primary" href="{{ route('contact') }}#message-form">Start a partnership enquiry <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </section>

        <section class="rw-section" aria-labelledby="rw-partner-reasons">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Why partner</p>
                    <h2 id="rw-partner-reasons">What a collaboration looks like</h2>
                </div>
                <div class="rw-partner-collaboration">
                    <div class="rw-partner-photo">
                        <img src="{{ asset('images/heroes/research-partners.jpg') }}" width="1586" height="992" alt="Tree-lined courtyard beside a university building" loading="lazy">
                    </div>
                    <div class="rw-partner-points">
                        @foreach ($collaboration as $title => $description)
                            <article>
                                <h3>{{ $title }}</h3>
                                <p>{{ $description }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Models</p>
                    <h2>Three ways to work together</h2>
                </div>
                <div class="rw-discipline-grid">
                    @foreach ($models as [$label, $title, $description])
                        <article class="rw-card rw-partner-model">
                            <span class="rw-uppercase">{{ $label }}</span>
                            <h3>{{ $title }}</h3>
                            <p>{{ $description }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Network</p>
                    <h2>Selected partners</h2>
                </div>
                <ul class="rw-partner-directory" aria-label="Sample partners">
                    @foreach ($partners as $name => $type)
                        <li><strong>{{ $name }}</strong><span class="rw-uppercase">{{ $type }}</span></li>
                    @endforeach
                </ul>
                <p class="rw-partner-sample-note">Partner names shown are sample data for this design review.</p>
            </div>
        </section>
    </div>
</x-layouts.app>
