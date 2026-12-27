<?php

namespace App\Filament\Resources\AdmissionIntegration\Pages;

use App\Filament\Resources\AdmissionIntegration\AdmissionIntegrationResource;
use App\Models\AffiliateLead;
use App\Models\PrAdmissionMapping;
use App\Models\UgvosAdmissionRecord as Record;
use App\Services\Ugvos\AdmissionAttribution;
use App\Services\Ugvos\AdmissionMatcher;
use Closure;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewAdmission extends ViewRecord
{
    protected static string $resource = AdmissionIntegrationResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        app(AdmissionAttribution::class)->catchUp();
        $this->record->refresh();
    }

    public function getTitle(): string
    {
        return 'Admission '.$this->getRecord()->ugvos_application_id;
    }

    protected function getHeaderActions(): array
    {
        $remark = fn () => Textarea::make('remarks')->label('Remark for the audit log')->required()->maxLength(1000)->rows(3);
        $lead = fn (bool $linkable) => Select::make('lead')->label('PR lead')->required()->native(false)
            ->options(fn (Record $record) => AdmissionIntegrationResource::leadOptions($record, $linkable))
            // The service refuses it as well; this says why next to the field.
            ->rule(fn (Record $record) => function (string $attribute, mixed $value, Closure $fail) use ($record, $linkable): void {
                $lead = $linkable ? AffiliateLead::find($value) : null;
                if ($lead && AdmissionMatcher::timing($record, $lead) === 'late') {
                    $fail(AdmissionAttribution::TOO_LATE);
                }
            });
        $unlinked = fn (bool $linkable) => fn (Record $record) => ! $record->mapping()->exists()
            && AdmissionIntegrationResource::leadOptions($record, $linkable) !== [];

        // To check with one's own UGVOS account; UGVOS decides what it shows.
        $ugvos = fn (string $path) => config('ugvos.base_url').'/dashboard/'.$path;
        $links = [
            Action::make('openInUgvos')->label('Check admission in UGVOS')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->visible(fn (Record $record) => filled(config('ugvos.base_url')) && ! $record->missing_at)
                ->url(fn (Record $record) => $ugvos('admissions/'.rawurlencode($record->ugvos_application_id)), shouldOpenInNewTab: true),
            Action::make('openLedger')->label('Check fees in UGVOS')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->visible(fn (Record $record) => filled(config('ugvos.base_url')) && filled($record->ugvos_student_id))
                ->url(fn (Record $record) => $ugvos('students/ledger?'.http_build_query(['search' => $record->ugvos_student_id])), shouldOpenInNewTab: true),
        ];

        return array_merge($links, array_map(fn (Action $action) => $action->authorize(fn (Record $record) => AdmissionIntegrationResource::canReview($record)), [
            Action::make('confirmMatch')->label('Confirm a match')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                // Never for an unmatched admission: there is no lead to credit.
                ->visible(fn (Record $record) => match ($record->match_status) {
                    Record::MATCHED => $record->mapping?->verification_status === PrAdmissionMapping::AUTOMATIC && ! $record->isStopped(),
                    Record::PENDING, Record::CONFLICT => $unlinked(true)($record),
                    default => false,
                })
                ->modalDescription(fn (Record $record) => $record->mapping
                    ? 'You agree that lead '.$record->mapping->lead->reference.' brought this applicant. The PR stays the same.'
                    : 'Credits this admission to the PR who sent the lead. One admission can have one PR only.')
                ->schema(fn (Record $record) => $record->mapping ? [$remark()] : [$lead(true), $remark()])
                ->action(fn (Record $record, array $data) => $this->attempt('Match confirmed', fn (AdmissionAttribution $service) => isset($data['lead'])
                    ? $service->confirm($record, AffiliateLead::findOrFail($data['lead']), auth()->user(), $data['remarks'])
                    : $service->verify($record, auth()->user(), $data['remarks']))),

            Action::make('rejectCandidate')->label('Reject a lead')->icon(Heroicon::OutlinedXCircle)->color('danger')
                ->visible($unlinked(false))
                ->modalDescription('This lead will not be suggested for this admission again. The lead itself does not change.')
                ->schema(fn () => [$lead(false), $remark()])
                ->action(fn (Record $record, array $data) => $this->attempt('Lead rejected', function (AdmissionAttribution $service) use ($record, $data): void {
                    $service->reject($record, AffiliateLead::findOrFail($data['lead']), auth()->user(), $data['remarks']);
                    app(AdmissionMatcher::class)->match($record->refresh(), automatic: false);
                })),

            Action::make('unlink')->label('Remove link')->icon(Heroicon::OutlinedLinkSlash)->color('danger')
                ->visible(fn (Record $record) => $record->mapping()->exists())
                ->modalDescription('The PR loses this admission. If the lead was moved to “Admission confirmed” by this link, it goes back to waiting.')
                ->schema(fn () => [$remark()])
                ->action(fn (Record $record, array $data) => $this->attempt('Link removed', function (AdmissionAttribution $service) use ($record, $data): void {
                    $service->unlink($record, auth()->user(), $data['remarks']);
                    app(AdmissionMatcher::class)->match($record->refresh(), automatic: false);
                })),

            Action::make('remark')->label('Add remark')->icon(Heroicon::OutlinedChatBubbleLeft)->color('gray')
                ->schema(fn () => [$remark()])
                ->action(fn (Record $record, array $data) => $this->attempt('Remark added', fn (AdmissionAttribution $service) => $service
                    ->remark($record, auth()->user(), $data['remarks']))),
        ]));
    }

    private function attempt(string $done, Closure $work): void
    {
        try {
            $work(app(AdmissionAttribution::class));
            Notification::make()->success()->title($done)->send();
        } catch (DomainException $error) {
            Notification::make()->danger()->title('Not changed')->body($error->getMessage())->send();
        }

        $this->record = $this->getRecord()->fresh();
    }
}
