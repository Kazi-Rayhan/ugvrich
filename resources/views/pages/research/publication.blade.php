@php([$area, $year, $status, $title, $authors, $abstract] = $publication)

<x-research-wing-page :title="$title" label="Research Library">
    <article class="rw-library-record">
        @include('pages.research.library-meta')
        <p class="rw-library-authors">{{ $authors }}</p>
        <h2>Sample abstract</h2>
        <p class="rw-intro">{{ $abstract }}</p>
        <a class="rw-text-link" href="{{ route('research.library') }}#records"><span aria-hidden="true">←</span> Back to the research library</a>
    </article>
</x-research-wing-page>
