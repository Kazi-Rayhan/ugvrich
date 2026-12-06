<x-layouts.app title="Research Policies" description="Research policies for internal and external research experts at UGV RICH.">
    <div class="rw-page rw-policy-library" lang="en">
        <div class="rw-wrap">
            <nav class="rw-policy-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Policies &amp; Governance</span>
            </nav>

            <header class="rw-policy-banner">
                <p class="rw-kicker">UGV RICH Research Wing</p>
                <h1>Research Policies</h1>
                <p>Read the policies for internal and external research experts at the University of Global Village.</p>
            </header>

            <div class="rw-expert-policy-grid">
                @foreach ($policies as $slug => $policy)
                    <article class="rw-expert-policy-card">
                        <p class="rw-kicker">{{ $policy['control']['Document No.'] }}</p>
                        <h2>{{ $policy['title'] }}</h2>
                        <p>{{ $policy['control']['Document title'] }}</p>
                        <dl>
                            <div><dt>Version</dt><dd>{{ $policy['control']['Version'] }}</dd></div>
                            <div><dt>Effective date</dt><dd>{{ $policy['control']['Effective date'] }}</dd></div>
                        </dl>
                        <a class="rw-button rw-policy-read" href="{{ route('research.policy', $slug) }}" aria-label="Read the policy for {{ $policy['title'] }}">
                            Read policy <span aria-hidden="true">&rarr;</span>
                        </a>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.app>
