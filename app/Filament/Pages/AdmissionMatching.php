<?php

namespace App\Filament\Pages;

use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The Admission Office's one task (proposal 6.3): when a student's admission
 * is final, find their lead by mobile number or lead ID and confirm it. The
 * list stays empty until something is searched, so the office sees only the
 * lead in front of it, never the whole list.
 */
class AdmissionMatching extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.admission-matching';

    protected static ?string $title = 'Admission matching';

    protected static ?string $slug = 'admission-matching';

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->allowedTo('admit', AffiliateLead::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => AffiliateLead::query()
                ->whereIn('programme', AffiliateProgramme::admissionSlugs())
                ->when(blank($this->getTableSearch()), fn (Builder $q) => $q->whereRaw('1 = 0'))
                ->with('programmeRecord'))
            ->searchable()
            ->searchPlaceholder('Mobile number or lead ID')
            ->splitSearchTerms(false)
            ->emptyStateHeading(fn () => blank($this->getTableSearch()) ? 'Search for a lead' : 'No lead found')
            ->emptyStateDescription(fn () => blank($this->getTableSearch())
                ? 'Type the student’s mobile number or the lead ID (such as LD-261221-0042).'
                : 'No PR registered this student before admission, so no points are due.')
            ->emptyStateIcon(Heroicon::OutlinedMagnifyingGlass)
            ->paginated(false)
            ->columns([
                TextColumn::make('reference')->label('Lead ID')->fontFamily('mono')
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q
                        ->where('reference', mb_strtoupper(trim($search)))
                        ->orWhere('phone_key', AffiliateLead::phoneKey($search) ?? '-'))),
                TextColumn::make('name')->label('Student')->weight('semibold')->description(fn (AffiliateLead $record) => $record->phone),
                TextColumn::make('programme')->label('University')
                    ->formatStateUsing(fn (AffiliateLead $record) => $record->programmeRecord?->inLocale('short_title', 'en') ?? $record->programme),
                TextColumn::make('level')->label('Level')
                    ->formatStateUsing(fn (AffiliateLead $record) => $record->levelLabel())
                    ->description(fn (AffiliateLead $record) => $record->interest),
                TextColumn::make('created_at')->label('Registered')->dateTime('j M Y, g:i a'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => __('affiliate.leads.statuses.'.$state, [], 'en'))
                    ->color(fn (string $state) => match ($state) {
                        AffiliateLead::PENDING, AffiliateLead::REVIEW => 'warning',
                        AffiliateLead::NOT_CONFIRMED, AffiliateLead::CANCELLED => 'danger',
                        default => 'success',
                    }),
            ])
            ->recordActions([
                Action::make('admit')->label('Confirm admission')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (AffiliateLead $record) => in_array($record->status, [AffiliateLead::PENDING, AffiliateLead::REVIEW], true))
                    ->modalDescription(fn (AffiliateLead $record) => in_array($record->programme, config('ugvos.programmes'), true)
                        ? 'Only when the admission is approved in UGVOS; payments are not needed. The reward also needs the match under Admission Integration.'
                        : 'Only when the admission fee and the first instalment are paid.')
                    ->schema(fn (AffiliateLead $record) => [
                        DatePicker::make('admitted_on')->label('Admission date')->required()->native(false)->displayFormat('j M Y')
                            ->default(now()->toDateString())
                            // A lead counts only if registered at least a day before the admission (6.2.3); nor after the programme ends (4.চ).
                            ->minDate($record->earliestAdmissionOn()->toDateString())
                            ->maxDate(collect([now(), $record->programmeRecord?->ends_on])->filter()->min()->toDateString())
                            ->helperText('The lead was registered on '.$record->created_at->format('j M Y').'. It counts for an admission on '.$record->earliestAdmissionOn()->format('j M Y').' or later.')
                            ->validationMessages(['after_or_equal' => 'A lead must be registered at least '.AffiliateLead::DAYS_BEFORE_ADMISSION.' day before the admission, so it does not count for this date.']),
                    ])
                    ->action(function (AffiliateLead $record, array $data) {
                        DB::transaction(function () use ($record, $data) {
                            $lead = AffiliateLead::lockForUpdate()->findOrFail($record->id);
                            if (! in_array($lead->status, [AffiliateLead::PENDING, AffiliateLead::REVIEW], true)) {
                                return;
                            }
                            $lead->update([
                                'status' => AffiliateLead::ADMITTED,
                                'confirmed_on' => $data['admitted_on'],
                                'admitted_at' => now(),
                                'admitted_by' => auth()->id(),
                            ]);
                        });
                        Notification::make()->success()->title('Admission confirmed')
                            ->body('RICH verifies the lead within '.AffiliateLead::VERIFY_DAYS.' days.')->send();
                    }),
            ]);
    }
}
