<?php

namespace App\Filament\Resources\AffiliateLeads;

use App\Filament\Resources\AffiliateLeads\Pages\EditAffiliateLead;
use App\Filament\Resources\AffiliateLeads\Pages\ListAffiliateLeads;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Where the Cell checks what partners refer. A lead only adds to a partner's
 * wallet once it is marked paid with a reward, so the money moves here.
 */
class AffiliateLeadResource extends Resource
{
    protected static ?string $model = AffiliateLead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|\UnitEnum|null $navigationGroup = 'People & Partners';

    protected static ?string $navigationLabel = 'Affiliate leads';

    protected static ?string $modelLabel = 'affiliate lead';

    protected static ?string $recordTitleAttribute = 'name';

    /** Partner money: administrators only, not every reviewer the panel lets in. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function statusOptions(): array
    {
        return collect(AffiliateLead::STATUSES)
            ->mapWithKeys(fn (string $s) => [$s => __('affiliate.leads.statuses.'.$s, [], 'en')])
            ->all();
    }

    public static function programmeOptions(): array
    {
        return once(fn () => AffiliateProgramme::ordered()->get()
            ->mapWithKeys(fn (AffiliateProgramme $p) => [$p->slug => $p->inLocale('title', 'en')])
            ->all());
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            AffiliateLead::REVIEW => 'info',
            AffiliateLead::CONFIRMED => 'primary',
            AffiliateLead::PAID => 'success',
            AffiliateLead::NOT_CONFIRMED => 'danger',
            default => 'warning',
        };
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Referral')->columns(2)->schema([
                TextEntry::make('affiliate.user.name')->label('Partner')
                    ->state(fn (AffiliateLead $record) => $record->affiliate->user->name.' ('.$record->affiliate->code.')'),
                TextEntry::make('programme')->formatStateUsing(fn (string $state) => static::programmeOptions()[$state] ?? $state),
                TextEntry::make('name')->label('Lead'),
                TextEntry::make('phone'),
                TextEntry::make('interest')->label(fn (AffiliateLead $record) => $record->programmeRecord?->asks_course ? 'Department' : 'What they need')
                    ->visible(fn (AffiliateLead $record) => filled($record->interest)),
                TextEntry::make('expected_on')->label('Expected date')->date()
                    ->visible(fn (AffiliateLead $record) => filled($record->expected_on)),
            ]),
            Section::make('Answers')->columns(2)
                ->visible(fn (AffiliateLead $record) => filled($record->answers))
                ->schema(fn (AffiliateLead $record) => collect($record->answerList())->map(fn (array $answer) => TextEntry::make('answer_'.$answer['id'])
                    ->label($answer['label'])
                    ->state($answer['text'])
                    ->url($answer['url'], shouldOpenInNewTab: true)
                    ->color($answer['url'] ? 'primary' : null)
                    ->columnSpan($answer['type'] === 'textarea' ? 2 : 1)
                )->all()),
            Section::make('Decision')->columns(2)->schema([
                Select::make('status')->options(static::statusOptions())->required()->live()
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set, AffiliateLead $record) {
                        // Offer the programme's fixed reward when a lead is confirmed.
                        if (in_array($state, [AffiliateLead::CONFIRMED, AffiliateLead::PAID], true) && blank($get('reward_minor'))) {
                            $fixed = $record->programmeRecord?->reward_minor;
                            $set('reward_minor', $fixed === null ? null : $fixed / 100);
                        }
                    }),
                TextInput::make('reward_minor')->label('Reward (BDT)')->numeric()->minValue(0)->step(0.01)
                    ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
                    ->dehydrateStateUsing(fn ($state) => blank($state) ? null : (int) round(((float) $state) * 100))
                    ->required(fn (Get $get) => in_array($get('status'), [AffiliateLead::CONFIRMED, AffiliateLead::PAID], true))
                    ->helperText('Added to the partner\'s wallet once the status is Paid.'),
                DatePicker::make('confirmed_on')
                    ->label(fn (AffiliateLead $record) => $record->programmeRecord?->confirmLabel() ?? 'Confirmation date')
                    ->native(false)->displayFormat('j M Y')
                    ->required(fn (Get $get) => in_array($get('status'), [AffiliateLead::CONFIRMED, AffiliateLead::PAID], true))
                    ->visible(fn (Get $get) => in_array($get('status'), [AffiliateLead::CONFIRMED, AffiliateLead::PAID], true))
                    ->helperText('The date that confirms this lead, such as the admission or deal closing date.'),
                TextInput::make('reason')->label('Reason shown to the partner')->maxLength(255)->columnSpanFull()
                    ->required(fn (Get $get) => $get('status') === AffiliateLead::NOT_CONFIRMED)
                    ->visible(fn (Get $get) => $get('status') === AffiliateLead::NOT_CONFIRMED),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['affiliate.user', 'programmeRecord']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('affiliate.user.name')->label('Partner')->searchable()
                    ->description(fn (AffiliateLead $record) => $record->affiliate->code),
                TextColumn::make('programme')->formatStateUsing(fn (string $state) => static::programmeOptions()[$state] ?? $state),
                TextColumn::make('name')->label('Lead')->searchable()->weight('semibold')
                    ->description(fn (AffiliateLead $record) => $record->interest),
                TextColumn::make('phone')->searchable()->copyable(),
                TextColumn::make('confirmed_on')->label('Confirmed on')->date('j M Y')->sortable()->toggleable()->placeholder('—'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => static::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state) => static::statusColor($state)),
                TextColumn::make('reward_minor')->label('Reward')
                    ->formatStateUsing(fn ($state) => $state === null ? null : 'BDT '.number_format($state / 100))
                    ->placeholder('—')->sortable(),
                TextColumn::make('created_at')->label('Sent')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(static::statusOptions()),
                SelectFilter::make('programme')->options(static::programmeOptions()),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAffiliateLeads::route('/'),
            'edit' => EditAffiliateLead::route('/{record}/edit'),
        ];
    }
}
