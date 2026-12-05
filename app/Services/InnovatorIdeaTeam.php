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
    public const PENDING_SUPERVISORS = 'pending_idea_supervisors';
    public const PENDING_MEMBERS = 'pending_idea_members';

    public const RULES = [
        'team_member_ids' => ['nullable', 'string', 'max:800'],
        'supervisor_ids' => ['nullable', 'string', 'max:800'],
    ];

    public function resolveSubmissionTeam(array $data, User $leader): Collection
    {
        $roster = $this->resolve($data, $leader);

        if (! $roster->contains('assignment_role', 'supervisor')) {
            throw ValidationException::withMessages(['supervisor_ids' => __('innovator.membership.supervisor_required')]);
        }

        return $roster;
    }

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
                ->where('user_id', '!=', $leader->id)
                ->where(fn ($query) => $query->where('team_role', $role)
                    ->when($role === 'supervisor', fn ($query) => $query->orWhere('can_supervise', true)))
                ->get();
            if ($matches->count() !== count($codes) || $roster->whereIn('id', $matches->modelKeys())->isNotEmpty()) {
                throw ValidationException::withMessages([$field => __('innovator.membership.invalid_ids')]);
            }
            foreach ($matches as $match) {
                $match->assignment_role = $role;
            }
            $roster = $roster->concat($matches);
        }

        return $roster;
    }

    public function attach(IdeaSubmission $idea, Collection $roster): Collection
    {
        if ($roster->isEmpty()) {
            return $roster;
        }

        $existing = $idea->team()->pluck('users.id');
        $changes = $idea->team()->syncWithoutDetaching($roster->whereNotIn('user_id', $existing)->mapWithKeys(
            fn (InnovatorMembership $member) => [$member->user_id => ['team_role' => $member->assignment_role]],
        )->all());

        return $roster->whereIn('user_id', $changes['attached']);
    }

    public function notify(IdeaSubmission $idea, Collection $added): void
    {
        foreach ($added as $member) {
            try {
                $member->user->notifyNow(new InnovatorIdeaAssigned($idea, $member->assignment_role));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
