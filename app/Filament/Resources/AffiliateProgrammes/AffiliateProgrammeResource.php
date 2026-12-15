<?php

namespace App\Filament\Resources\AffiliateProgrammes;

use App\Filament\Resources\AffiliateProgrammes\Pages\CreateAffiliateProgramme;
use App\Filament\Resources\AffiliateProgrammes\Pages\EditAffiliateProgramme;
use App\Filament\Resources\AffiliateProgrammes\Pages\ListAffiliateProgrammes;
use App\Models\AffiliateProgramme;
use App\Models\AffiliateProgrammeField;
use App\Models\ConsultancyApplication;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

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

    protected static ?string $navigationLabel = 'PR programmes';

    protected static ?string $modelLabel = 'PR programme';

    protected static ?string $recordTitleAttribute = 'title';

    /** Rewards and partner data: only roles given the PR programme permissions. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->allowedTo('viewAny', AffiliateProgramme::class);
    }

    public static function canCreate(): bool
    {
        return (bool) auth()->user()?->allowedTo('create', AffiliateProgramme::class);
    }

    public static function canEdit(Model $record): bool
    {
        return (bool) auth()->user()?->allowedTo('update', AffiliateProgramme::class);
    }

    /** Approving, sending back, closing and reopening. */
    public static function canReview(): bool
    {
        return (bool) auth()->user()?->allowedTo('review', AffiliateProgramme::class);
    }

    /** Programmes consultants have sent for review. */
    public static function getNavigationBadge(): ?string
    {
        $waiting = AffiliateProgramme::where('status', AffiliateProgramme::PENDING)->count();

        return $waiting ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /**
     * Approve, send back, close and reopen: the review actions, shared by the
     * table and the edit page.
     *
     * @return array<int, Action>
     */
    public static function reviewActions(): array
    {
        $done = fn (string $title) => Notification::make()->success()->title($title)->send();

        return array_map(fn (Action $action) => $action->authorize(fn () => static::canReview()), [
            Action::make('approve')->label('Approve and publish')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                ->visible(fn (AffiliateProgramme $record) => $record->status === AffiliateProgramme::PENDING)
                ->requiresConfirmation()
                ->modalDescription('The programme goes live on the Earn with us page and partners can join it.')
                ->action(function (AffiliateProgramme $record) use ($done) {
                    $record->update(['status' => AffiliateProgramme::LIVE, 'review_note' => null]);
                    $done('Published');
                }),
            Action::make('sendBack')->label('Send back')->icon(Heroicon::OutlinedArrowUturnLeft)->color('warning')
                ->visible(fn (AffiliateProgramme $record) => $record->status === AffiliateProgramme::PENDING)
                ->modalDescription('The programme returns to its owner as a draft, with your note.')
                ->schema([Textarea::make('note')->label('What needs to change')->required()->maxLength(1000)->rows(4)])
                ->action(function (AffiliateProgramme $record, array $data) use ($done) {
                    $record->update(['status' => AffiliateProgramme::DRAFT, 'review_note' => $data['note']]);
                    $done('Sent back to the owner');
                }),
            Action::make('close')->label('Close')->icon(Heroicon::OutlinedLockClosed)->color('danger')
                ->visible(fn (AffiliateProgramme $record) => $record->status === AffiliateProgramme::LIVE)
                ->requiresConfirmation()
                ->modalDescription('Partners can no longer join it or send leads. Existing leads and rewards stay.')
                ->action(function (AffiliateProgramme $record) use ($done) {
                    $record->update(['status' => AffiliateProgramme::CLOSED]);
                    $done('Closed');
                }),
            Action::make('reopen')->label('Reopen')->icon(Heroicon::OutlinedLockOpen)->color('gray')
                ->visible(fn (AffiliateProgramme $record) => $record->status === AffiliateProgramme::CLOSED)
                ->requiresConfirmation()
                ->action(function (AffiliateProgramme $record) use ($done) {
                    $record->update(['status' => AffiliateProgramme::LIVE]);
                    $done('Reopened');
                }),
        ]);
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
                Select::make('parent_id')->label('Group')
                    ->relationship('parent', 'title', fn (Builder $query, ?AffiliateProgramme $record) => $query
                        ->whereNull('parent_id')->when($record, fn (Builder $q) => $q->whereKeyNot($record->getKey())))
                    ->disabled(fn (?AffiliateProgramme $record) => (bool) $record?->isGroup())
                    ->helperText('Put this programme inside a group, such as Admission Ambassador. Partners join the programmes inside a group, never the group itself.'),
                Select::make('owner_id')->label('Run by (consultant)')
                    ->relationship('owner', 'name', fn (Builder $query) => $query->whereHas(
                        'consultancyApplication', fn (Builder $q) => $q->where('status', ConsultancyApplication::APPROVED),
                    ))->searchable()->preload(false)
                    ->helperText('An approved consultant, who then manages it and its leads from the expert dashboard. Leave empty for programmes the PR Management Cell runs.'),
                TextInput::make('review_note')->label('Note to the owner')->maxLength(1000)->columnSpanFull()
                    ->helperText('Shown to the consultant while the programme is a draft.')
                    ->visible(fn (?AffiliateProgramme $record) => $record?->owner_id !== null),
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

            Section::make('Points and period')->columns(2)->columnSpanFull()->collapsible()
                ->description('For programmes that reward in points, such as Admission Ambassador. A lead picks a level and earns its points; confirming pays points × point value.')
                ->schema([
                    TextInput::make('point_value_minor')->label('Value of one point (BDT)')->numeric()->minValue(0)->step(0.01)
                        ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
                        ->dehydrateStateUsing(fn ($state) => blank($state) ? null : (int) round(((float) $state) * 100))
                        ->helperText('Leave empty to pay the fixed reward above instead.'),
                    Grid::make(2)->schema([
                        DatePicker::make('starts_on')->label('Leads open on'),
                        DatePicker::make('ends_on')->label('Leads close after')->afterOrEqual('starts_on'),
                    ]),
                    Repeater::make('reward_tiers')->label('Levels')->columnSpanFull()->columns(4)->reorderable()
                        ->addActionLabel('Add a level')->defaultItems(0)
                        ->schema([
                            TextInput::make('key')->label('Key')->required()->alphaDash()->maxLength(30)
                                ->helperText('Stored on leads; do not change once leads use it.'),
                            TextInput::make('label')->label('Name (English)')->required()->maxLength(60),
                            TextInput::make('label_bn')->label('Name (Bangla)')->maxLength(60),
                            TextInput::make('points')->numeric()->integer()->minValue(0)->required(),
                        ]),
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['owner', 'parent'])->withCount(['fields', 'leads']))
            ->defaultSort('position')
            ->reorderable('position')
            ->columns([
                TextColumn::make('title')->searchable()->weight('semibold')
                    ->description(fn (AffiliateProgramme $record) => $record->parent ? 'In '.$record->parent->title : $record->slug),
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
                TextColumn::make('submitted_at')->label('Sent for review')->since()->placeholder('—')->toggleable(),
                TextColumn::make('fields_count')->label('Questions'),
                TextColumn::make('leads_count')->label('Leads'),
            ])
            ->filters([
                SelectFilter::make('status')->options(static::statusOptions()),
            ])
            ->recordActions([EditAction::make(), ...static::reviewActions()]);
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
