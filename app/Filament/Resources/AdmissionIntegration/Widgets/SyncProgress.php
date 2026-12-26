<?php

namespace App\Filament\Resources\AdmissionIntegration\Widgets;

use App\Models\UgvosAdmissionRecord;
use App\Models\UgvosSyncLog;
use App\Services\Ugvos\AdmissionSync;
use App\Services\Ugvos\UgvosClient;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

/**
 * How far a synchronization is: the given run, or the latest one. While it is
 * unfinished the panel also does the work, a few leads at every poll, when the
 * person looking may synchronize. No queue worker is needed.
 */
class SyncProgress extends Widget
{
    protected string $view = 'filament.admissions.sync-progress';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    #[Locked]
    public ?Model $record = null;

    /** Whether the run was unfinished when last shown. */
    #[Locked]
    public bool $wasActive = false;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->allowedTo('viewAny', UgvosAdmissionRecord::class);
    }

    /** Checked on every poll, not only when the page opens. */
    public function booted(): void
    {
        abort_unless(static::canView(), 403);
    }

    public function mount(): void
    {
        $this->wasActive = (bool) $this->run()?->isActive();
    }

    public function poll(AdmissionSync $sync): void
    {
        if ($this->works() && $this->run()?->isActive()) {
            $sync->work();
        }

        $active = (bool) $this->run()?->isActive();
        if ($this->wasActive && ! $active) {
            $this->dispatch('admissions-synced');
        }
        $this->wasActive = $active;
    }

    protected function getViewData(): array
    {
        return ['run' => $this->run(), 'latest' => $this->record === null, 'works' => $this->works()];
    }

    private function works(): bool
    {
        return (bool) auth()->user()?->allowedTo('sync', UgvosAdmissionRecord::class) && app(UgvosClient::class)->isConfigured();
    }

    private function run(): ?UgvosSyncLog
    {
        return $this->record instanceof UgvosSyncLog ? $this->record->fresh() : UgvosSyncLog::latest('id')->first();
    }
}
