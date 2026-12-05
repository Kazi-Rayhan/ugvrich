@php
    $join = fn (string $category) => auth()->check()
        ? route('researcher.dashboard')
        : route('researcher.register', ['category' => $category]);
    $categories = [
        ['Faculty Member', 'UGV academic and research staff', 'Join as Faculty', 'faculty', [
            'A public researcher profile with an organised list of publications',
            'Eligibility to lead internal funding calls',
            'Collaboration and institutional support from the Research Office',
            'Laboratory and software access, subject to licence terms',
        ]],
        ['Student Member', 'UGV undergraduate and postgraduate students', 'Join as Student', 'student', [
            'Methods training and the annual research school',
            'Mentoring from a named supervisor',
            'Research opportunities with an active project team',
            'A student research record in the public library',
        ]],
    ];
    $responsibilities = [
        ['Keep your profile current, including your department and research fields.', 'Read your profile', route('researcher.profile')],
        ['Acknowledge RICH in outputs that the Wing supported.', 'Read authorship policy', route('research.library.authorship')],
        ['Follow the policies, including ethics, integrity and data protection.', 'Read the policy suite', route('research.policies')],
    ];
@endphp

<x-layouts.app title="Membership" description="Research Wing membership for UGV students and faculty, with routes for external researchers and experts.">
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
                <p class="rw-lead">Two membership categories, plus routes for external researchers and experts. Fees, where they apply, are sample data in this demo.</p>
                <span class="rw-library-sample rw-uppercase">Sample membership</span>
                <div class="rw-actions">
                    <a class="rw-button" href="{{ route('research.membership.directory') }}">Browse members</a>
                </div>
            </div>
        </section>

        <section class="rw-section" aria-labelledby="rw-membership-categories">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Categories</p>
                    <h2 id="rw-membership-categories">Choose the membership that fits</h2>
                </div>
                <div class="rw-call-grid">
                    @foreach ($categories as [$title, $audience, $label, $category, $benefits])
                        <article class="rw-card rw-membership-category">
                            <h3>{{ $title }}</h3>
                            <p class="rw-membership-audience">{{ $audience }}</p>
                            <ul>
                                @foreach ($benefits as $benefit)
                                    <li><x-ui-icon name="check" class="rw-check-icon" />{{ $benefit }}</li>
                                @endforeach
                            </ul>
                            <a class="rw-button rw-primary" href="{{ $join($category) }}">{{ $label }} <span aria-hidden="true">→</span></a>
                        </article>
                    @endforeach
                </div>
                <div class="rw-membership-note rw-membership-external">
                    <strong>External researchers and experts</strong>
                    <p>Join through the <a href="{{ $join('external') }}">external researcher</a> or <a href="{{ route('consultancy.registration.register') }}">expert</a> route.</p>
                </div>
            </div>
        </section>

        <section class="rw-section" aria-labelledby="rw-membership-responsibilities">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Responsibilities</p>
                    <h2 id="rw-membership-responsibilities">What members do</h2>
                </div>
                <div class="rw-discipline-grid rw-membership-responsibilities">
                    @foreach ($responsibilities as [$description, $label, $url])
                        <article class="rw-card">
                            <p>{{ $description }}</p>
                            <a class="rw-text-link" href="{{ $url }}">{{ $label }} <span aria-hidden="true">→</span></a>
                        </article>
                    @endforeach
                </div>
                <div class="rw-membership-note rw-membership-terms">
                    <p>Membership does not by itself confer ethics approval or grant eligibility.</p>
                    <a class="rw-text-link" href="{{ route('research.policies') }}">Membership terms <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
