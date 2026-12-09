<?php

namespace App\Filament\Resources\AffiliateProgrammes;

use App\Filament\Resources\AffiliateProgrammes\Pages\CreateAffiliateProgramme;
use App\Filament\Resources\AffiliateProgrammes\Pages\EditAffiliateProgramme;
use App\Filament\Resources\AffiliateProgrammes\Pages\ListAffiliateProgrammes;
use App\Models\AffiliateProgramme;
use App\Models\AffiliateProgrammeField;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The Earn with us programmes and each one's lead form. Every text has an
 * English field and a Bangla one; the Bangla page falls back to English
 * where the Bangla is left empty.
 */
class AffiliateProgrammeResource extends Resource
{
    protected static ?string $model = AffiliateProgramme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|\UnitEnum|null $navigationGroup = 'People & Partners';

    protected static ?string $navigationLabel = 'Affiliate programmes';

    protected static ?string $modelLabel = 'affiliate programme';

    protected static ?string $recordTitleAttribute = 'title';

    /** Rewards and partner data: administrators only. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function statusOptions(): array
    {
        return [
            AffiliateProgramme::DRAFT => 'Draft',
            AffiliateProgramme::PENDING => 'Waiting for review',
            AffiliateProgramme::LIVE => 'Live',
            AffiliateProgramme::CLOSED => 'Closed',
        ];
    }

    public static function categoryOptions(): array
    {
        return collect(AffiliateProgramme::CATEGORIES)
            ->mapWithKeys(fn (string $c) => [$c => __('affiliate.categories.'.$c, [], 'en')])
            ->all();
    }

    public static function fieldTypeOptions(): array
    {
        return [
            AffiliateProgrammeField::TEXT => 'Short text',
            AffiliateProgrammeField::TEXTAREA => 'Long text',
            AffiliateProgrammeField::NUMBER => 'Number',
            AffiliateProgrammeField::DATE => 'Date',
            AffiliateProgrammeField::FILE => 'File (PDF, Word, Excel, image)',
            AffiliateProgrammeField::IMAGE => 'Image',
        ];
    }

    /** An English input and its Bangla twin, side by side. */
    private static function pair(string $name, string $label, string $kind = 'text', int $max = 255, bool $required = false): array
    {
        $make = fn (string $field) => $kind === 'textarea'
            ? Textarea::make($field)->rows(3)->maxLength($max)
            : TextInput::make($field)->maxLength($max);

        return [
            $make($name)->label($label.' (English)')->required($required),
            $make($name.'_bn')->label($label.' (Bangla)'),
        ];
    }

    /** A list of short lines, such as the steps of "How it works". */
    private static function lines(string $name, string $label): Repeater
    {
        return Repeater::make($name)->label($label)
            ->simple(TextInput::make('line')->required()->maxLength(255))
            ->reorderableWithButtons()->defaultItems(0)->addActionLabel('Add a line');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Programme')->columns(2)->columnSpanFull()->schema([
                ...static::pair('title', 'Title', max: 150, required: true),
                ...static::pair('short_title', 'Short title', max: 60),
                ...static::pair('summary', 'One-line summary', 'textarea', 255, true),
                Select::make('category')->options(static::categoryOptions())->required(),
                Select::make('owner_id')->label('Run by (consultant)')
                    ->relationship('owner', 'name')->searchable()->preload(false)
                    ->helperText('Leave empty for programmes the Affiliate Management Cell runs.'),
                Select::make('status')->options(static::statusOptions())->required()->default(AffiliateProgramme::DRAFT),
                TextInput::make('position')->label('Order on the page')->numeric()->minValue(0)->default(0),
                TextInput::make('reward_minor')->label('Reward per confirmed lead (BDT)')->numeric()->minValue(0)->step(0.01)
                    ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
                    ->dehydrateStateUsing(fn ($state) => blank($state) ? null : (int) round(((float) $state) * 100))
                    ->helperText('Leave empty to show "set in the Incentive Schedule".'),
                TextInput::make('slug')->label('Link name')->disabled()->dehydrated(false)
                    ->visibleOn('edit')->helperText('Fixed once created: leads and enrolments refer to it.'),
                Toggle::make('asks_course')->label('Lead form asks for a UGV department'),
                Toggle::make('is_sample')->label('Sample programme (shows a "details being finalised" note)'),
            ]),

            Section::make('Media')->columns(2)->columnSpanFull()->schema([
                FileUpload::make('thumbnail')->image()->disk('public')->directory('affiliate/programmes')
                    ->maxSize(4096)->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->helperText(fn (?AffiliateProgramme $record) => str_starts_with((string) $record?->thumbnail, 'media/')
                        ? 'Uses the built-in picture until you upload one. A wide picture, about 1600 x 800.'
                        : 'A wide picture, about 1600 x 800.'),
                TextInput::make('video_url')->label('Video link')->url()->maxLength(255)
                    ->helperText('A YouTube or Vimeo link.'),
            ]),

            Section::make('Details')->columns(2)->columnSpanFull()->schema([
                ...static::pair('description', 'Description', 'textarea', 5000),
                static::lines('instructions', 'How it works (English)'),
                static::lines('instructions_bn', 'How it works (Bangla)'),
                static::lines('incentive', 'Incentive (English)'),
                static::lines('incentive_bn', 'Incentive (Bangla)'),
                ...static::pair('eligibility', 'Who can join', 'textarea', 2000),
                ...static::pair('conduct', 'Code of conduct', 'textarea', 2000),
            ]),

            Section::make('Lead form')->columnSpanFull()
                ->description('Every lead gives a name and phone number. Add the questions this programme needs on top of those.')
                ->schema([
                    Repeater::make('fields')->label('Questions')->relationship()->orderColumn('position')
                        ->reorderableWithButtons()->collapsible()->defaultItems(0)->addActionLabel('Add a question')
                        ->itemLabel(fn (array $state) => filled($state['label'] ?? null) ? $state['label'] : 'New question')
                        ->columns(2)
                        ->schema([
                            Select::make('type')->options(static::fieldTypeOptions())->required()->default(AffiliateProgrammeField::TEXT),
                            Toggle::make('is_required')->label('Required')->inline(false),
                            ...static::pair('label', 'Question', max: 120, required: true),
                            ...static::pair('help', 'Hint under the question'),
                        ]),
                    Grid::make(2)->schema(
                        static::pair('confirm_label', 'Confirmation date label', max: 60),
                    ),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('owner')->withCount(['fields', 'leads']))
            ->defaultSort('position')
            ->reorderable('position')
            ->columns([
                TextColumn::make('title')->searchable()->weight('semibold')
                    ->description(fn (AffiliateProgramme $record) => $record->slug),
                TextColumn::make('category')->formatStateUsing(fn (string $state) => static::categoryOptions()[$state] ?? $state),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => static::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        AffiliateProgramme::LIVE => 'success',
                        AffiliateProgramme::PENDING => 'warning',
                        AffiliateProgramme::CLOSED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('owner.name')->label('Run by')->placeholder('The Cell'),
                TextColumn::make('fields_count')->label('Questions'),
                TextColumn::make('leads_count')->label('Leads'),
            ])
            ->filters([
                SelectFilter::make('status')->options(static::statusOptions()),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAffiliateProgrammes::route('/'),
            'create' => CreateAffiliateProgramme::route('/create'),
            'edit' => EditAffiliateProgramme::route('/{record}/edit'),
        ];
    }
}
