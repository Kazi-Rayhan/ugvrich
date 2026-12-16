{{-- The Admission Ambassador Programme on the public site. --}}
<x-layouts.app :title="$programme->title" :description="$programme->summary">
    <div class="earn" data-theme="earn">
        {{-- The group page lists the institutions; each institution has a page of its own. --}}
        @include($programme->is($family) ? 'affiliate.partials.ambassador-page' : 'affiliate.partials.admission-programme-page')
    </div>
</x-layouts.app>
