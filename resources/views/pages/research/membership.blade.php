@php
    $individualRoute = auth()->check() ? 'researcher.dashboard' : 'researcher.register';
    $categories = [
        [
            'title' => 'Student member',
            'audience' => 'Enrolled postgraduate researchers',
            'fee' => 'BDT 1,500 per year (sample)',
            'benefits' => ['Library and journal access on campus', 'Eligibility for doctoral fieldwork support', 'Methods workshops and the summer school'],
            'label' => 'Apply as student member',
            'url' => route($individualRoute, auth()->guest() ? ['category' => 'student'] : []),
        ],
        [
            'title' => 'Faculty & researcher',
            'audience' => 'Academic staff and independent researchers',
            'fee' => 'BDT 3,000 per year (sample)',
            'benefits' => ['Lead applicant status on RICH funding calls', 'A research profile in the public library', 'Seminar series and partner introductions'],
            'label' => 'Apply as faculty & researcher',
            'url' => route($individualRoute),
            'featured' => true,
        ],
        [
            'title' => 'Institutional',
            'audience' => 'Universities, NGOs and companies',
            'fee' => 'To be announced',
            'benefits' => ['Named collaboration agreement', 'Joint proposals and shared facilities', 'Team access to programmes and training'],
            'label' => 'Apply as institutional',
            'url' => auth()->guest() ? route('researcher.register', ['category' => 'institutional']) : route('research.partners'),
        ],
    ];
    $benefits = [
        'A public research profile' => 'Members appear in the research library with their discipline, publications and current projects.',
        'Access to funding calls' => 'Faculty and researcher members can lead applications to RICH seed grants, fellowships and vouchers.',
        'Methods training' => 'Places on the summer research school and monthly workshops on quantitative and qualitative methods.',
        'Partner introductions' => 'The Research Office introduces members to government, NGO and industry partners working in the delta.',
    ];
@endphp

<x-layouts.app title="Membership" description="Research Wing membership for postgraduate students, academic staff, independent researchers and institutions.">
    <div class="rw-page rw-library rw-membership" lang="en">
        <nav class="rw-library-breadcrumb" aria-label="Breadcrumb">
            <div class="rw-wrap">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">›</span>
                <span aria-current="page">Membership</span>
            </div>
        </nav>

        <section class="rw-library-hero">
            <div class="rw-wrap">
                <p class="rw-kicker">Membership</p>
                <h1>A membership for<br class="rw-library-title-break"> people who do the work</h1>
                <p class="rw-lead">Membership is open to postgraduate students, academic staff, independent researchers and institutions working with UGV. Fees shown are samples for this design review.</p>
                <span class="rw-library-sample rw-uppercase">Sample fees</span>
                <div class="rw-actions">
                    <a class="rw-button rw-primary" href="{{ route($individualRoute) }}">{{ auth()->check() ? 'Open Researcher Portal' : 'Join RICH' }} <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Categories</p>
                    <h2>Choose the membership that fits</h2>
                </div>
                <div class="rw-discipline-grid">
                    @foreach ($categories as $category)
                        <article @class(['rw-card rw-membership-category', 'rw-membership-featured' => $category['featured'] ?? false])>
                            <div class="rw-membership-heading">
                                <h3>{{ $category['title'] }}</h3>
                                @if ($category['featured'] ?? false)
                                    <span class="rw-membership-badge rw-uppercase">Most common</span>
                                @endif
                            </div>
                            <p class="rw-membership-audience">{{ $category['audience'] }}</p>
                            <p class="rw-membership-fee">{{ $category['fee'] }}</p>
                            <ul>
                                @foreach ($category['benefits'] as $benefit)
                                    <li><span aria-hidden="true">✓</span>{{ $benefit }}</li>
                                @endforeach
                            </ul>
                            <a class="rw-text-link" href="{{ $category['url'] }}">{{ $category['label'] }} <span aria-hidden="true">→</span></a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">What members get</p>
                    <h2>Support beyond the fee</h2>
                </div>
                <div class="rw-call-grid rw-membership-benefits">
                    @foreach ($benefits as $title => $description)
                        <article class="rw-card">
                            <h3>{{ $title }}</h3>
                            <p>{{ $description }}</p>
                        </article>
                    @endforeach
                </div>
                <p class="rw-membership-note">Membership does not by itself confer ethics approval or grant eligibility. Read the <a href="{{ route('research.policy', 'research-ethics') }}">research ethics policy</a> and the <a href="{{ route('research.policy', 'grant-governance-and-financial-compliance') }}">grant governance policy</a> before applying for funding.</p>
            </div>
        </section>
    </div>
</x-layouts.app>
