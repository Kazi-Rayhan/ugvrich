<?php

namespace App\Services;

use App\Models\IdeaSubmission;
use App\Models\User;
use App\Notifications\IdeaRequestedAmountChanged;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class IdeaBudget
{
    public const ROW_RULES = [
        'name' => ['required', 'string', 'max:150'],
        'quantity' => ['required', 'integer', 'min:1', 'max:99999'],
        'price' => ['required', 'regex:/\A[0-9]{1,9}(?:\.[0-9]{1,2})?\z/'],
        'version' => ['required', 'string', 'size:64'],
    ];

    public static function rowVersion(array $row): string
    {
        return hash('sha256', serialize([$row['name'], (int) $row['quantity'], Money::toMinor($row['price'])]));
    }

    public function updateRow(IdeaSubmission $idea, User $editor, int $index, array $row, string $version): bool
    {
        return DB::transaction(function () use ($idea, $editor, $index, $row, $version): bool {
            $idea = IdeaSubmission::lockForUpdate()->findOrFail($idea->getKey());
            $details = $idea->details;
            $before = $details['items'][$index] ?? null;
            abort_if($before === null, 404);
            if (self::rowVersion($before) !== $version) {
                throw ValidationException::withMessages(['name' => 'This row changed. Review the latest values before saving.']);
            }
            if (self::rowVersion($row) === $version) {
                return false;
            }

            $previous = $idea->requestedAmountInPaisa();
            $details['items'][$index] = array_replace($before, [
                'name' => $row['name'],
                'quantity' => (int) $row['quantity'],
                'price' => Money::fromMinor(Money::toMinor($row['price'])),
            ]);
            unset($details['requested_amount_paisa']);
            $idea->update(['details' => $details]);

            $describe = fn (array $item): string => $item['name'].' × '.$item['quantity'].' at '.$this->formatAmount(Money::toMinor($item['price']));
            $this->recordChange($idea, $previous, $idea->requestedAmountInPaisa(), $editor, $row['name'], $describe($before).' → '.$describe($row));

            return true;
        });
    }

    public function recordChange(IdeaSubmission $idea, ?int $previous, int $amount, User $editor, ?string $item = null, ?string $description = null): void
    {
        $summary = $this->formatAmount($previous).' → '.$this->formatAmount($amount).' · '.$editor->name;
        $idea->messages()->create([
            'kind' => 'requested_amount',
            'subject' => $item === null ? 'Money asked updated' : 'Budget row updated',
            'body' => $description === null ? $summary : $description."\n".$summary,
            'from_team' => true,
        ]);

        $recipients = $idea->team()->get()->push($idea->user)->filter()->unique('id');
        Notification::sendNow($recipients, new IdeaRequestedAmountChanged($idea, $previous, $amount, $item));
    }

    private function formatAmount(?int $paisa): string
    {
        return $paisa === null ? 'No amount recorded' : str_replace(Money::SYMBOL, 'Tk', Money::format($paisa, isMinor: true));
    }
}
