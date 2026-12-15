{{-- The Admission Ambassador Programme on the public site. --}}
<x-layouts.app :title="$programme->title" :description="$programme->summary">
    <div class="earn" data-theme="earn">
        @include('affiliate.partials.ambassador-page')
    </div>
</x-layouts.app>
