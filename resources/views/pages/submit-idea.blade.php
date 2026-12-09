@isset($adminTeamToken)
    <x-layouts.app title="Create Idea Submission" workspace>
        <div class="mx-auto max-w-5xl px-4 py-6">
            <a href="{{ \App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource::getUrl('index', panel: 'admin') }}" class="idea-button">Back to Idea Submissions</a>
            @include('pages.partials.idea-submission-wizard', [
                'teamUrl' => route('admin.ideas.create.team'),
                'storeUrl' => route('admin.ideas.create.store'),
                'draftKey' => 'admin.'.auth()->id().'.'.$innovator->id,
            ])
        </div>
    </x-layouts.app>
@else
    <x-innovator-workspace :user="$innovator" section="submit">
        @include('pages.partials.idea-submission-wizard', [
            'teamUrl' => route('innovator.ideas.supervisors'),
            'storeUrl' => route('ideas.store'),
            'draftKey' => $innovator->id,
        ])
    </x-innovator-workspace>
@endisset
