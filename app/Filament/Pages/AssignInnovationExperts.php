<?php

namespace App\Filament\Pages;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Models\IdeaSubmission;
use App\Models\InnovationExpertApplication;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class AssignInnovationExperts extends Page
{
    protected string $view = 'filament.pages.innovation-expert-assignment-form';

    protected static ?string $title = 'Create expert assignment';

    protected static ?string $slug = 'assign-innovation-experts/create';

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    #[Locked]
    public ?int $selectedIdea = null;

    #[Locked]
    public array $originalAssignments = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && IdeaSubmissionResource::canViewAny() && $user->can('update', new IdeaSubmission);
    }

    protected function editing(): bool
    {
        return false;
    }

    public function mount(?int $idea = null): void
    {
        $id = $idea ?? request()->integer('idea');
        $ids = $id ? $this->loadAssignments($id) : [];
        if (! $this->editing() && $this->originalAssignments !== []) {
            $this->redirect(EditInnovationExpertAssignment::getUrl(['idea' => $id]));
        }
        $this->form->fill(['idea_id' => $id ?: null, 'expert_ids' => $ids]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Expert assignments')->schema([
                Select::make('idea_id')->label('Idea')->required()->live()
                    ->disabled($this->editing())
                    ->options(fn (): array => IdeaSubmission::query()
                        ->when($this->editing(), fn ($query) => $query->whereKey($this->selectedIdea),
                            fn ($query) => $query->whereDoesntHave('innovationExperts'))
                        ->latest('id')->get(['id', 'title'])
                        ->mapWithKeys(fn (IdeaSubmission $idea) => [$idea->id => $idea->reference.' · '.$idea->title])->all())
                    ->afterStateUpdated(function ($state, callable $set) {
                        $set('expert_ids', $this->loadAssignments((int) $state));
                    }),
                Select::make('expert_ids')->label('Approved innovation experts')
                    ->multiple()->native(false)
                    ->required(! $this->editing())
                    ->options(fn (): array => InnovationExpertApplication::query()->where('status', 'approved')->whereNotNull('user_id')
                        ->orderBy('name')->get()
                        ->mapWithKeys(fn (InnovationExpertApplication $expert) => [
                            $expert->id => $expert->name.' · '.$expert->email,
                        ])->all())
                    ->disabled(fn (Get $get) => blank($get('idea_id')))
                    ->helperText('Select one or more experts. Remove a name to unassign that expert when you save.'),
            ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->getState();
        $data = $this->validate([
            'data.idea_id' => [$this->editing() ? 'nullable' : 'required', 'integer'],
            'data.expert_ids' => [$this->editing() ? 'nullable' : 'required', 'array'],
            'data.expert_ids.*' => ['integer', 'distinct', Rule::exists('innovation_expert_applications', 'id')
                ->where('status', 'approved')->whereNotNull('user_id')],
        ])['data'];
        $id = $this->editing() ? $this->selectedIdea : (int) $data['idea_id'];
        abort_unless($id === $this->selectedIdea, 409);
        $ids = array_map('intval', $data['expert_ids'] ?? []);
        sort($ids);

        DB::transaction(function () use ($id, $ids) {
            $idea = IdeaSubmission::lockForUpdate()->findOrFail($id);
            Gate::authorize('update', $idea);
            $current = $this->assignmentIds($idea);
            if ($current !== $this->originalAssignments || (! $this->editing() && $current !== [])) {
                throw ValidationException::withMessages(['data.expert_ids' => 'These assignments changed. Reopen the idea and try again.']);
            }
            $idea->innovationExperts()->sync($ids);
        });

        Notification::make()->success()->title('Expert assignments saved')->send();
        $this->redirect(ListInnovationExpertAssignments::getUrl());
    }

    private function loadAssignments(int $id): array
    {
        $this->selectedIdea = null;
        $this->originalAssignments = [];
        if (! $id) {
            return [];
        }
        $idea = IdeaSubmission::findOrFail($id);
        Gate::authorize('update', $idea);
        $this->selectedIdea = $id;
        $this->originalAssignments = $this->assignmentIds($idea);

        return $idea->innovationExperts()->where('status', 'approved')->whereNotNull('user_id')
            ->pluck('innovation_expert_applications.id')->all();
    }

    private function assignmentIds(IdeaSubmission $idea): array
    {
        return $idea->innovationExperts()->orderBy('innovation_expert_applications.id')
            ->pluck('innovation_expert_applications.id')->map(fn ($id) => (int) $id)->all();
    }
}
