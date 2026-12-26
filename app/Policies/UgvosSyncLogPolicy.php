<?php

namespace App\Policies;

use App\Models\UgvosAdmissionRecord;
use App\Models\UgvosSyncLog;
use App\Models\User;

/** Synchronization history goes with Admission Integration and has no permissions of its own. */
class UgvosSyncLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('viewAny', UgvosAdmissionRecord::class);
    }

    public function view(User $user, UgvosSyncLog $run): bool
    {
        return $this->viewAny($user);
    }

    public function retry(User $user, UgvosSyncLog $run): bool
    {
        return $user->can('sync', UgvosAdmissionRecord::class);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, UgvosSyncLog $run): bool
    {
        return false;
    }

    public function delete(User $user, UgvosSyncLog $run): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
