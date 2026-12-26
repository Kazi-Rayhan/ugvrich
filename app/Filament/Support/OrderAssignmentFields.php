<?php

namespace App\Filament\Support;

use App\Models\ConsultancyApplication as Application;
use App\Models\CourseBatch;
use App\Models\Order;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;

/** The batch and expert team of an order, shared by its edit page and the "Assign experts" button. */
class OrderAssignmentFields
{
    public static function batch(): Select
    {
        return Select::make('batch')
            ->label('Batch')
            ->searchable()
            ->options(function (?Order $record): array {
                $options = CourseBatch::orderBy('name')->pluck('name', 'name')->all();
                $saved = $record?->workOrder?->detail('admission.batch');

                // A batch that was renamed or deleted since stays selectable on the orders that have it.
                if (filled($saved) && ! array_key_exists($saved, $options)) {
                    $options[$saved] = $saved.' (previously selected)';
                }

                return $options;
            });
    }

    public static function experts(): array
    {
        return [
            Select::make('experts')->multiple()->searchable()->maxItems(30)->live()
                ->options(fn (?Order $record) => self::selectable($record)
                    ->orderBy('name')->get(['id', 'name', 'contract_type', 'engagement_percentage'])
                    ->mapWithKeys(fn (Application $expert) => [$expert->id => collect([
                        $expert->name,
                        Application::contractLabel($expert->contract_type ?? 'freelancer'),
                        $expert->contract_type && $expert->engagement_percentage !== null ? $expert->engagement_percentage.'%' : null,
                    ])->filter()->implode(' · ')])->all())
                ->helperText('Each expert’s rate is divided by the number of assigned experts.'),
            Group::make(fn (Get $get): array => Application::assignableToOrders()
                ->whereKey($get('experts') ?? [])->whereNull('contract_type')->orderBy('name')->get(['id', 'name'])
                ->map(fn (Application $expert) => TextInput::make("percentages.{$expert->id}")
                    ->label("{$expert->name} — Short-term percentage")
                    ->required()->numeric()->minValue(0)->maxValue(100)->step(0.01)->suffix('%')->rule('decimal:0,2'))
                ->all()),
        ];
    }

    /** @return array{experts: array<int>, percentages: array<int, string>} */
    public static function state(Order $order): array
    {
        $assignments = $order->expertAssignments()->whereHas('application', fn ($query) => $query->withoutTrashed())->get();

        return [
            'experts' => $assignments->pluck('consultancy_application_id')->all(),
            'percentages' => $assignments->pluck('engagement_percentage', 'consultancy_application_id')->all(),
        ];
    }

    /** Assignable experts, plus those already on the order, so an unrelated edit still saves. */
    private static function selectable(?Order $order)
    {
        $current = $order ? $order->expertAssignments()->pluck('consultancy_application_id') : [];

        return Application::where(fn ($query) => $query->assignableToOrders()->orWhereIn('id', $current));
    }
}
