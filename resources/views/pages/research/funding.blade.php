@php
    $calls = config('research-wing.calls');
    $prioritySlug = 'community-health-partnership';
    $priority = $calls[$prioritySlug];
    $process = [
        'Eligibility check' => 'The Research Office confirms your affiliation, ethics status and any partner requirement before the call closes.',
        'Peer review' => 'Two reviewers assess the question, method and feasibility. Reviews are confidential and reported within four weeks.',
        'Committee decision' => 'The Grants Committee makes the award decision and contracting begins. Decisions for open calls are to be announced.',
    ];
@endphp

<x-layouts.app title="Funding & Calls" description="Research grants, fellowships and collaboration vouchers from the Research Wing.">
    <div class="rw-page rw-library rw-funding" lang="en">
        <nav class="rw-library-breadcrumb" aria-label="Breadcrumb">
            <div class="rw-wrap">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">›</span>
                <span aria-current="page">Funding & Calls</span>
            </div>
        </nav>

        <section class="rw-library-hero">
            <div class="rw-wrap">
                <p class="rw-kicker">Funding & Calls</p>
                <h1>Support for research that starts here</h1>
                <p class="rw-lead">Grants, fellowships and collaboration vouchers for researchers working on questions that matter to the southern delta. Awards are contracted with the university, not with an individual.</p>
                <span class="rw-library-sample rw-uppercase">Sample awards</span>
                <div class="rw-actions">
                    @auth
                        <a class="rw-button rw-primary" href="{{ route('research.proposal') }}">Submit a research proposal</a>
                    @else
                        <a class="rw-button rw-primary" href="{{ route('researcher.register') }}">Join RICH to apply</a>
                    @endauth
                    <a class="rw-button" href="{{ route('research.programs') }}">See programmes</a>
                </div>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Priority call</p>
                    <h2>Closing soon</h2>
                </div>
                <article class="rw-card rw-priority-call">
                    <div>
                        <span class="rw-badge rw-amber">{{ $priority['status'] }}</span>
                        <h3>{{ $priority['title'] }}</h3>
                        <p>{{ $priority['description'] }}</p>
                        <a class="rw-text-link" href="{{ route('research.call', $prioritySlug) }}">Read the full call <span aria-hidden="true">→</span></a>
                    </div>
                    <dl class="rw-priority-terms">
                        @foreach (['Focus area' => $priority['discipline'], 'Award' => $priority['award'].' (sample)', 'Closing date' => $priority['closes'], 'Decision' => 'To be announced'] as $label => $value)
                            <div><dt class="rw-uppercase">{{ $label }}</dt><dd>{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                </article>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">All calls</p>
                    <h2>Current and upcoming funding</h2>
                    <p class="rw-intro">Dates and amounts marked “To be announced” are not final and will be confirmed by the Grants Committee.</p>
                </div>
                <table class="rw-funding-table" aria-label="Current and upcoming funding calls">
                    <colgroup><col><col><col><col></colgroup>
                    <thead>
                        <tr><th scope="col">Call</th><th scope="col">Award</th><th scope="col">Closes</th><th scope="col"><span class="sr-only">Status</span></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($calls as $slug => $call)
                            <tr>
                                <th scope="row">
                                    <a class="rw-funding-title" href="{{ route('research.call', $slug) }}">{{ $call['title'] }}</a>
                                    <span class="rw-uppercase">{{ $call['discipline'] }}</span>
                                </th>
                                <td>{{ $call['award'] ? $call['award'].' (sample)' : 'To be announced' }}</td>
                                <td>{{ $call['closes'] ?? 'To be announced' }}</td>
                                <td>
                                    <span @class(['rw-badge', 'rw-green' => $call['status'] === 'Open', 'rw-amber' => $call['status'] === 'Closing soon', 'rw-library-pending' => $call['status'] === 'To be announced'])>{{ $call['status'] }}</span>
                                    <a class="rw-funding-arrow" href="{{ route('research.call', $slug) }}" aria-label="View call: {{ $call['title'] }}">→</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <div class="rw-section-heading">
                    <p class="rw-kicker">Process</p>
                    <h2>How an application is assessed</h2>
                </div>
                <ol class="rw-discipline-grid rw-funding-process">
                    @foreach ($process as $title => $description)
                        <li class="rw-card">
                            <p class="rw-index" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</p>
                            <h3>{{ $title }}</h3>
                            <p>{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    </div>
</x-layouts.app>
