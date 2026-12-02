<?php

namespace App\Services;

use App\Models\IdeaSubmission;
use App\Models\InnovatorMembership;
use App\Models\User;
use App\Notifications\InnovatorIdeaAssigned;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class InnovatorIdeaTeam
{
    public const RULES = [
        'team_member_ids' => ['nullable', 'string', 'max:800'],
        'supervisor_ids' => ['nullable', 'string', 'max:800'],
    ];

    /**
     * @return Collection<int, InnovatorMembership>
     */
    public function resolve(array $data, ?User $leader): Collection
    {
        $roster = collect();
        foreach (['team_member_ids' => 'member', 'supervisor_ids' => 'supervisor'] as $field => $role) {
            $codes = array_values(array_unique(preg_split('/[\s,]+/', Str::upper(trim($data[$field] ?? '')), -1, PREG_SPLIT_NO_EMPTY)));
            if ($codes === []) {
                continue;
            }
            if (! $leader?->canLeadInnovatorIdea()) {
                throw ValidationException::withMessages([$field => __('innovator.membership.leader_required')]);
            }
            if (count($codes) > 20) {
                throw ValidationException::withMessages([$field => __('innovator.membership.too_many_ids')]);
            }
            $matches = InnovatorMembership::query()->with('user')->whereIn('member_code', $codes)
                ->where('team_role', $role)->where('user_id', '!=', $leader->id)
                ->whereHas('user', fn ($query) => $query->where('role', User::INNOVATOR))->get();
            if ($matches->count() !== count($codes)) {
                throw ValidationException::withMessages([$field => __('innovator.membership.invalid_ids')]);
            }
            $roster = $roster->concat($matches);
        }

        return $roster;
    }

    public function attach(IdeaSubmission $idea, Collection $roster): Collection
    {
        $changes = $idea->team()->syncWithoutDetaching($roster->mapWithKeys(
            fn (InnovatorMembership $member) => [$member->user_id => ['team_role' => $member->team_role]],
        )->all());

        return $roster->whereIn('user_id', $changes['attached']);
    }

    public function notify(IdeaSubmission $idea, Collection $added): void
    {
        foreach ($added as $member) {
            try {
                $member->user->notifyNow(new InnovatorIdeaAssigned($idea, $member->team_role));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
