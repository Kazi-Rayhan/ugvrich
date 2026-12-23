<?php

namespace App\Filament\Resources\AffiliateLeads\Pages;

use App\Filament\Resources\AffiliateLeads\AffiliateLeadResource;
use App\Models\AffiliateLead;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAffiliateLeads extends ListRecords
{
    protected static string $resource = AffiliateLeadResource::class;

    /**
     * Leads grouped by where they stand. The first tab is the work still to
     * do: leads waiting to be verified, the office's matched admissions first.
     */
    public function getTabs(): array
    {
        return [
            'open' => $this->tab('To verify', AffiliateLead::OPEN),
            'admitted' => $this->tab('Admission confirmed', [AffiliateLead::ADMITTED]),
            'paid' => $this->tab('Verified', [AffiliateLead::PAID]),
            'closed' => $this->tab('Invalid or cancelled', [AffiliateLead::NOT_CONFIRMED, AffiliateLead::CANCELLED]),
            'all' => Tab::make('All'),
        ];
    }

    /** @param  array<int, string>  $statuses */
    protected function tab(string $label, array $statuses): Tab
    {
        $count = AffiliateLead::whereIn('status', $statuses)->count();

        return Tab::make($label)
            ->badge($count > 0 ? (string) $count : null)
            ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', $statuses));
    }
}
