<x-research-wing-page :title="$call['title']" :label="$call['discipline']" :intro="$call['description']">
    <article class="rw-card">
        <p>This call is a design review sample.</p>
        @include('pages.research.call-terms')
        <div class="rw-actions rw-space">
            <a class="rw-button" href="{{ route('research.funding') }}"><span aria-hidden="true">←</span> All calls</a>
        </div>
    </article>
</x-research-wing-page>
