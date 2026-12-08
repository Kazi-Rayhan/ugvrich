<?php

namespace App\Services;

use App\Models\ConsultancyApplication as Application;
use App\Models\ConsultancyEngagementPolicy;
use App\Models\User;
use App\Notifications\ConsultancyUpdate;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConsultancyEngagement
{
    public static function canAssign(User $user): bool
    {
        return $user->can('assignEngagement', Application::class);
    }

    public const PERCENTAGE_RULES = ['required', 'numeric', 'between:0,100', 'decimal:0,2'];

    public const MAX_TERM_YEARS = 4294967295;

    public function restoreExpertProfile(Application $record, User $user): void
    {
        abort_unless(self::canAssign($user), 403);

        DB::transaction(function () use ($record): void {
            $application = Application::query()->lockForUpdate()->findOrFail($record->id);
            abort_unless($application->status === Application::APPROVED && $application->signed_at !== null, 409);

            if ($application->expert_id === null) {
                $application->update(['expert_id' => $application->createExpertProfile()->id]);
            }
        });
    }

    public function assign(Application $record, User $assigner, string $contract, ?string $percentage, mixed $termYears): void
    {
        abort_unless(self::canAssign($assigner), 403);
        $data = validator(['contract' => $contract, 'percentage' => $percentage, 'term_years' => $termYears], [
            'contract' => ['required', Rule::in(['long_term'])],
            'percentage' => self::PERCENTAGE_RULES,
            'term_years' => ['required', 'integer', 'min:1', 'max:'.self::MAX_TERM_YEARS],
        ])->validate();
        $termYears = (int) $data['term_years'];

        DB::transaction(function () use ($record, $assigner, $contract, $percentage, $termYears): void {
            $application = Application::query()->lockForUpdate()->findOrFail($record->id);
            if ($application->status !== Application::APPROVED || $application->contract_type !== null || $application->signed_at) {
                throw ValidationException::withMessages(['contract' => __('consultancy_engagement.only_pending')]);
            }

            $policy = ConsultancyEngagementPolicy::where('contract_type', $contract)->sole();
            $terms = $policy->only(['version', ...ConsultancyEngagementPolicy::CONTENT_FIELDS]);
            $secondPartyShare = Money::toMinor($percentage);
            foreach ($terms['sections'] ?? [] as $index => $section) {
                foreach (['description', 'description_bn'] as $field) {
                    $description = $section[$field] ?? null;
                    if (filled($description)) {
                        $description = self::fillSharingRates($description, $secondPartyShare);
                        $terms['sections'][$index][$field] = Application::fillEngagementTerm($description, $section, $termYears);
                    }
                }
            }
            $application->update([
                'contract_type' => $contract,
                'engagement_policy' => $terms,
                'engagement_percentage' => $percentage,
                'engagement_term_years' => $termYears,
                'engagement_assigned_at' => now(),
                'engagement_assigned_by' => $assigner->id,
            ]);

            Notification::route('mail', $application->email)->notify(new ConsultancyUpdate(
                __('consultancy_engagement.notification_subject', locale: 'en').' / '.__('consultancy_engagement.notification_subject', locale: 'bn'),
                __('consultancy_engagement.notification_body', ['contract' => Application::contractLabel($contract, 'en')], 'en')
                    ."\n\n".__('consultancy_engagement.notification_body', ['contract' => Application::contractLabel($contract, 'bn')], 'bn'),
                route('expert.dashboard'),
                __('consultancy_engagement.notification_link', locale: 'en').' / '.__('consultancy_engagement.notification_link', locale: 'bn'),
            ));
        });
    }

    public static function fillSharingRates(string $description, int $secondPartyShare, bool $repair = false): string
    {
        $richRate = Money::fromMinor(10_000 - $secondPartyShare).'%';
        $expertRate = Money::fromMinor($secondPartyShare).'%';
        $placeholder = '(?:_{2,}|\.{3,}|…|\[\h*\])\h*%';

        // Previously assigned drafts may already contain the same rate on both lines.
        $rate = $repair ? "|[0-9০-৯]+(?:\.[0-9০-৯]+)?\h*%" : '';
        $value = "(?::(?:rich_percentage|second_party_percentage|percentage)\b(?:\h*%)?|{$placeholder}{$rate})";
        $party = '(?:Second\h+Party|দ্বিতী(?:য়|য়)\h+পক্ষ)(?:\h*\([^\r\n)]*\))?';
        $description = preg_replace_callback(
            "/(?<label>(?:(?<rich>UGV\h+RICH|ইউজিভি\h+রিচ)|{$party})\h*:\h*){$value}/iu",
            fn (array $match) => $match['label'].(filled($match['rich'] ?? null) ? $richRate : $expertRate),
            $description,
        );

        if ($repair) {
            return $description;
        }

        $description = preg_replace('/:rich_percentage\b(?:\h*%)?/u', $richRate, $description);

        return preg_replace("/:(?:second_party_percentage|percentage)\b(?:\h*%)?|{$placeholder}/u", $expertRate, $description);
    }
}
