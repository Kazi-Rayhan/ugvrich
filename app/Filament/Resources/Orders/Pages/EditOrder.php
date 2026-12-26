<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\OrderAssignmentFields;
use App\Models\Order;
use App\Models\WorkOrder;
use App\Services\OrderDelivery;
use App\Support\Money;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Progress, dates and staff can always change. The lines and figures can only
 * change while no payment is pending or confirmed; the form locks them, and
 * the check after saving makes sure nothing got past the lock.
 */
class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    /** In paisa, so 100 and 100.00 compare as the same amount. */
    protected ?int $totalBeforeSave = null;

    protected bool $wasLocked = false;

    /** The batch and expert team are kept outside the orders table, so they are saved separately. */
    protected array $assignmentData = [];

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [
            ...$data,
            ...OrderAssignmentFields::state($this->record),
            'batch' => $this->record->workOrder?->detail('admission.batch'),
        ];
    }

    protected function beforeSave(): void
    {
        $fresh = Order::findOrFail($this->record->id);
        $this->totalBeforeSave = Money::toMinor($fresh->total);
        $this->wasLocked = $fresh->linesAreLocked();
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->assignmentData = Arr::only($data, ['batch', 'experts', 'percentages']);
        $data = Arr::except($data, ['batch', 'experts', 'percentages']);

        if ($this->record->proposal_id !== null) {
            unset($data['client_id']);
        }

        if ($this->wasLocked) {
            unset($data['extra_discount'], $data['tax_rate']);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->recalculate();

        // Rolls the whole save back (the page runs in a transaction).
        if ($this->wasLocked && Money::toMinor($this->record->total) !== $this->totalBeforeSave) {
            throw ValidationException::withMessages([
                'data.items' => 'Payments have been recorded against this order, so its figures cannot change.',
            ]);
        }

        $this->saveBatch();
        $this->saveExperts();
    }

    private function saveBatch(): void
    {
        if (! array_key_exists('batch', $this->assignmentData) || ! $this->record->isCourseAdmission()) {
            return;
        }

        $workOrder = WorkOrder::whereKey($this->record->work_order_id)->lockForUpdate()->firstOrFail();
        if ($workOrder->detail('admission.batch') !== $this->assignmentData['batch']) {
            $details = $workOrder->details;
            data_set($details, 'admission.batch', $this->assignmentData['batch']);
            $workOrder->update(['details' => $details]);
        }
    }

    private function saveExperts(): void
    {
        if (! array_key_exists('experts', $this->assignmentData)) {
            return;
        }

        $experts = collect($this->assignmentData['experts'])->map(fn ($id) => (int) $id)->sort()->values()->all();
        $percentages = $this->assignmentData['percentages'] ?? [];
        $saved = OrderAssignmentFields::state($this->record);

        $changed = $experts !== collect($saved['experts'])->map(fn ($id) => (int) $id)->sort()->values()->all()
            || collect($percentages)->contains(fn ($rate, $id) => (float) $rate !== (float) ($saved['percentages'][$id] ?? -1));
        if (! $changed) {
            return;
        }

        try {
            app(OrderDelivery::class)->assign($this->record, auth()->user(), $experts, $percentages);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['data.experts' => Arr::flatten($exception->errors())]);
        }
    }

    protected function getRedirectUrl(): ?string
    {
        return OrderResource::getUrl('view', ['record' => $this->record]);
    }
}
