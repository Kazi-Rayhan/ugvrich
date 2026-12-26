<?php

namespace App\Policies;

use App\Models\UgvosAdmissionRecord as Admission;
use App\Models\User;

/** Admission Integration. Admissions come from UGVOS, so nobody adds or deletes one here. */
class UgvosAdmissionRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->allowedTo('viewAny', Admission::class);
    }

    public function view(User $user, Admission $admission): bool
    {
        return $this->viewAny($user);
    }

    /** Confirm, reject or remove a matched PR lead, and add a remark. */
    public function update(User $user, Admission $admission): bool
    {
        return $this->viewAny($user) && $user->allowedTo('update', $admission);
    }

    /** Start, continue or retry a synchronization. */
    public function sync(User $user): bool
    {
        return $this->viewAny($user) && $user->allowedTo('sync', Admission::class);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Admission $admission): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
