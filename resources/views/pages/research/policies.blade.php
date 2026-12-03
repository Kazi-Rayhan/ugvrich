<x-layouts.app title="Policies & Governance" description="Explore the Research Wing’s policies and their responsible bodies.">
    <div class="rw-page rw-library rw-policies" lang="en">
        <nav class="rw-library-breadcrumb" aria-label="Breadcrumb">
            <div class="rw-wrap">
                <a href="{{ route('research') }}">Research Wing</a>
                <span aria-hidden="true">›</span>
                <span aria-current="page">Policies & Governance</span>
            </div>
        </nav>

        <section class="rw-library-hero">
            <div class="rw-wrap">
                <p class="rw-kicker">Policies & Governance</p>
                <h1>The rules we work by</h1>
                <p class="rw-lead">Twelve policies govern how research is approved, funded, published and retained. Each page sets out scope, requirements and who is responsible.</p>
                <div class="rw-actions">
                    <a class="rw-button" href="{{ route('research.framework') }}">About & Governance</a>
                </div>
            </div>
        </section>

        <section class="rw-section">
            <div class="rw-wrap">
                <ol class="rw-policy-list" aria-label="Research policies">
                    @foreach (config('research-wing.policies') as $slug => [$title, $description, $owner])
                        <li>
                            <span class="rw-index" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <div class="rw-policy-summary">
                                <h3>{{ $title }}</h3>
                                <p>{{ $description }}</p>
                                <p class="rw-policy-meta">Owner: {{ $owner }} · Effective: To be announced</p>
                            </div>
                            <div class="rw-policy-action">
                                <span class="rw-badge rw-library-pending">To be announced</span>
                                <a class="rw-text-link" href="{{ route('research.policy', $slug) }}" aria-label="Read {{ $title }}">Read <span aria-hidden="true">→</span></a>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    </div>
</x-layouts.app>
