<?php

use App\Helpers\PolicyHelper;
use App\Models\Permission;
use App\Models\Role;
use App\Models\UgvosAdmissionRecord;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;

/** Admission Integration goes to the role that runs the PR programme, like its other pages. */
return new class extends Migration
{
    public function up(): void
    {
        $seeder = new RolePermissionSeeder;
        $seeder->syncPermissions();
        $seeder->syncAdminRolePermissions();

        Role::where('name', 'consultancy_director')->first()
            ?->permissions()->syncWithoutDetaching(Permission::whereIn('name', $this->names())->pluck('id'));
    }

    public function down(): void
    {
        Permission::whereIn('name', $this->names())->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });
    }

    /** @return array<int, string> */
    private function names(): array
    {
        return PolicyHelper::forModel(UgvosAdmissionRecord::class, ['viewAny', 'update', 'sync']);
    }
};
