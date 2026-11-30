<?php

namespace App\Filament\Pages;

use App\Models\IdeaSubmission;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Livewire\WithPagination;

class ListInnovationExpertAssignments extends Page
{
    use WithPagination;

    protected string $view = 'filament.pages.assign-innovation-experts';

    protected static ?string $title = 'Assign experts';

    protected static ?string $slug = 'assign-innovation-experts';

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return AssignInnovationExperts::canAccess();
    }

    public function mount(): void
    {
        if ($idea = request()->integer('idea')) {
            $this->redirect(AssignInnovationExperts::getUrl(['idea' => $idea]));
        }
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('create')->label('Create assignment')->url(fn () => AssignInnovationExperts::getUrl())];
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        return [
            'assignedIdeas' => IdeaSubmission::query()->whereHas('innovationExperts')
                ->with(['innovationExperts' => fn ($query) => $query->orderBy('name')->select([
                    'innovation_expert_applications.id',
                    'innovation_expert_applications.name',
                    'innovation_expert_applications.email',
                    'innovation_expert_applications.status',
                ])])
                ->orderByDesc('id')->paginate(15, ['id', 'title', 'stage'], 'assignmentsPage'),
        ];
    }
}
