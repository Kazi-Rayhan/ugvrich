<?php

namespace App\Filament\Resources\AffiliateLeads\Pages;

use App\Filament\Resources\AffiliateLeads\AffiliateLeadResource;
use App\Models\AffiliateLead;
use App\Services\Ugvos\AdmissionAttribution;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAffiliateLeads extends ListRecords
{
    protected static string $resource = AffiliateLeadResource::class;

    public function mount(): void
    {
        parent::mount();
        app(AdmissionAttribution::class)->catchUp();
    }

    /**
     * Leads grouped by where they stand. The first tab is the work still to
     * do: leads that can be verified now. Those whose admission is not matched
     * or not eligible in UGVOS wait under the second.
     */
    public function getTabs(): array
    {
        return [
            'open' => $this->tabOf('To verify', fn (Builder $query) => $query->readyToVerify()),
            'waiting' => $this->tabOf('Waiting for admission', fn (Builder $query) => $query->readyToVerify(false)),
            'admitted' => $this->tab('Admission confirmed', [AffiliateLead::ADMITTED]),
            'paid' => $this->tab('Verified', [AffiliateLead::PAID]),
            'closed' => $this->tab('Invalid or cancelled', [AffiliateLead::NOT_CONFIRMED, AffiliateLead::CANCELLED]),
            'all' => Tab::make('All'),
        ];
    }

    /** @param  array<int, string>  $statuses */
    protected function tab(string $label, array $statuses): Tab
    {
        return $this->tabOf($label, fn (Builder $query) => $query->whereIn('status', $statuses));
    }

    protected function tabOf(string $label, \Closure $scope): Tab
    {
        $count = $scope(AffiliateLead::query())->count();

        return Tab::make($label)
            ->badge($count > 0 ? (string) $count : null)
            ->modifyQueryUsing($scope);
    }
}
