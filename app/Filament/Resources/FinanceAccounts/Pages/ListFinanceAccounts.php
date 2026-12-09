<?php

namespace App\Filament\Resources\FinanceAccounts\Pages;

use App\Filament\Resources\FinanceAccounts\FinanceAccountResource;
use App\Models\FinanceAccount;
use App\Models\FinanceTransaction;
use App\Services\FinanceLedger;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ListFinanceAccounts extends ListRecords
{
    protected static string $resource = FinanceAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add account')
                ->schema(fn (Schema $schema) => $schema->components([
                    ...FinanceAccountResource::form($schema)->getComponents(),
                    Section::make('Opening balance')->columnSpanFull()
                        ->visible(fn () => auth()->user()->can('create', FinanceTransaction::class))
                        ->schema([
                            FinanceAccountResource::openingBalanceAmount()->helperText('Leave blank to start at zero.'),
                            FinanceAccountResource::openingBalanceDate()->requiredWith('opening_amount'),
                        ]),
                ]))
                ->using(function (CreateAction $action, array $data): FinanceAccount {
                    try {
                        return DB::transaction(function () use ($data): FinanceAccount {
                            $account = FinanceAccount::create(Arr::except($data, ['opening_amount', 'opening_date']));
                            if (filled($data['opening_amount'] ?? null)) {
                                app(FinanceLedger::class)->post(auth()->user(), [
                                    'kind' => FinanceTransaction::OPENING,
                                    'to_account_id' => $account->id,
                                    'amount' => $data['opening_amount'],
                                    'transaction_date' => $data['opening_date'],
                                    'request_key' => (string) Str::uuid(),
                                ]);
                            }

                            return $account->refresh();
                        }, attempts: 5);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title($exception->validator->errors()->first())->send();
                        $action->halt();
                    }
                }),
        ];
    }
}
