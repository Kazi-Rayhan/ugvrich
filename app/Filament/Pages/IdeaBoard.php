<?php

namespace App\Filament\Pages;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Models\IdeaSubmission;
use App\Notifications\IdeaStageAdvanced;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification as MailNotification;
use Throwable;

class IdeaBoard extends Page
{
    private const LATE_AFTER_DAYS = 14;

    protected string $view = 'filament.pages.idea-board';

    protected static ?string $title = 'Idea board';

    protected static ?string $slug = 'idea-board';

    protected static bool $shouldRegisterNavigation = false;

    public string $area = '';

    public bool $onlyLate = false;

    public int $cardsPerStage = 10;

    public static function canAccess(): bool
    {
        return auth()->check() && IdeaSubmissionResource::canViewAny();
    }

    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);
        $stages = collect(['idea', 'evaluation', 'delivery', 'deal_agreement'])
            ->mapWithKeys(fn (string $stage) => [$stage => config("rich.idea_stages.{$stage}")])
            ->all();
        $ideas = IdeaSubmission::query()->orderByRaw('COALESCE(stage_changed_at, created_at) ASC')->orderBy('id')->get();
        $areas = $ideas->mapWithKeys(fn (IdeaSubmission $idea) => [
            $this->areaKey($idea) => $idea->details['area_name'] ?? $idea->category_name ?? 'Uncategorized',
        ])->sort();
        $cutoff = now()->subDays(self::LATE_AFTER_DAYS);
        $ideas = $ideas->filter(function (IdeaSubmission $idea) use ($cutoff) {
            $entered = $this->enteredStageAt($idea);

            return ($this->area === '' || $this->areaKey($idea) === $this->area)
                && (! $this->onlyLate || ($entered && $entered->lte($cutoff)
                    && ! in_array($idea->status, ['declined', 'on_hold'], true) && $idea->boardStage() !== 'delivery'));
        })->groupBy(fn (IdeaSubmission $idea) => $idea->boardStage());

        if ($ideas->has('idea') && ! $this->onlyLate) {
            $ideas->put('idea', $ideas->get('idea')->sortByDesc(
                fn (IdeaSubmission $idea) => [$idea->created_at->getTimestamp(), $idea->getKey()]
            ));
        }

        return compact('stages', 'areas', 'ideas', 'cutoff');
    }

    public function showMore(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->cardsPerStage += 10;
    }

    public function advance(int $ideaId, string $from, string $to): void
    {
        abort_unless(static::canAccess(), 403);
        $steps = IdeaSubmission::REVIEW_STAGES;
        $index = array_search($from, $steps, true);
        if ($index === false || ($steps[$index + 1] ?? null) !== $to) {
            Notification::make()->warning()->title('Move the card to the next stage')->send();

            return;
        }

        $idea = DB::transaction(function () use ($ideaId, $from, $to) {
            $idea = IdeaSubmission::lockForUpdate()->findOrFail($ideaId);
            Gate::authorize('update', $idea);
            if ($idea->boardStage() !== $from || ! $this->canAdvance($idea)) {
                return null;
            }
            $idea->update(['stage' => $to, 'status' => $idea->status === 'new' ? 'in_review' : $idea->status]);

            return $idea;
        });

        if (! $idea) {
            Notification::make()->warning()->title('This idea can no longer be moved from that stage')->send();

            return;
        }

        try {
            MailNotification::route('mail', $idea->email)->notifyNow(new IdeaStageAdvanced($idea));
            Notification::make()->success()->title('Stage updated and email sent')->send();
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->warning()->title('Stage updated, but the email could not be sent')->send();
        }
    }

    public function canAdvance(IdeaSubmission $idea): bool
    {
        return ! $idea->isApproved() && ! in_array($idea->status, ['declined', 'on_hold'], true);
    }

    public function enteredStageAt(IdeaSubmission $idea): ?Carbon
    {
        return $idea->stage_changed_at ?? $idea->reviewed_at ?? $idea->created_at;
    }

    private function areaKey(IdeaSubmission $idea): string
    {
        return isset($idea->details['area']) ? 'area:'.$idea->details['area'] : 'category:'.$idea->category;
    }
}
