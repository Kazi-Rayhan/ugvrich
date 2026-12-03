@php([$title, $description, $owner] = $record)

<x-research-wing-page :title="$title" label="Policies & Governance" :intro="$description">
    <div class="rw-card">
        <span class="rw-badge rw-library-pending">To be announced</span>
        <dl class="rw-call-terms">
            <div><dt>Owner</dt><dd>{{ $owner }}</dd></div>
            <div><dt>Effective</dt><dd>To be announced</dd></div>
        </dl>
        <p>The full policy and its requirements will be published once confirmed.</p>
    </div>
    <div class="rw-actions rw-space">
        <a class="rw-button" href="{{ route('research.policies') }}">All policies</a>
        @if ($slug === 'publication-and-authorship')
            <a class="rw-button" href="{{ route('research.library.authorship') }}">Read the draft authorship guidance</a>
        @endif
        <a class="rw-button" href="{{ route('research.framework') }}">About & Governance</a>
    </div>
</x-research-wing-page>
