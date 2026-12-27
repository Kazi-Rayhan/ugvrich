<?php

namespace App\Filament\Resources\AdmissionIntegration\Widgets;

use App\Models\PrAdmissionMapping;
use App\Models\UgvosAdmissionRecord as Record;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class AdmissionFigures extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Record::class);
    }

    /** A run has just finished: count again. */
    #[On('admissions-synced')]
    public function synced(): void
    {
        $this->cachedStats = null;
    }

    protected function getStats(): array
    {
        $by = Record::toBase()->selectRaw('match_status, count(*) as total')->groupBy('match_status')->pluck('total', 'match_status');
        $links = fn (string $column, string $value) => PrAdmissionMapping::where($column, $value)->count();
        $attention = $links('attribution_status', PrAdmissionMapping::ATTENTION);

        [$ready, $sent] = array_map(fn (string $status) => PrAdmissionMapping::withRewardStatus($status)->count(), ['ready', 'sent']);

        return [
            Stat::make('UGVOS applications synced', number_format($by->sum())),
            Stat::make('Automatically matched', number_format($links('verification_status', PrAdmissionMapping::AUTOMATIC)))->color('success'),
            Stat::make('Pending verification', number_format($by[Record::PENDING] ?? 0))->color('warning'),
            Stat::make('Unmatched applications', number_format($by[Record::UNMATCHED] ?? 0)),
            Stat::make('Conflicted applications', number_format($by[Record::CONFLICT] ?? 0))->color('danger'),
            Stat::make('Verified admissions', number_format($links('verification_status', PrAdmissionMapping::VERIFIED)))
                ->description('Matches confirmed by a person'),
            Stat::make('Incentive eligible admissions', number_format($ready + $sent))
                ->description($attention ? $attention.' reversed in UGVOS: check' : $ready.' ready to verify, '.$sent.' sent')
                ->color($attention ? 'danger' : 'success'),
        ];
    }
}
