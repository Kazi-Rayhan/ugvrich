@props(['heading' => null])

@push('styles')
    @vite(['resources/css/app.css', 'resources/js/admin-idea-submission.js'])
@endpush

<x-filament-panels::layout.index>
    <div class="mx-auto w-full max-w-5xl space-y-5 py-6">
        <x-filament::button tag="a" color="gray" icon="heroicon-o-arrow-left"
            :href="\App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource::getUrl('index')">
            Idea Submissions
        </x-filament::button>
        @if ($heading)
            <h1 class="fi-header-heading">{{ $heading }}</h1>
        @endif
        {{ $slot }}
    </div>
</x-filament-panels::layout.index>
