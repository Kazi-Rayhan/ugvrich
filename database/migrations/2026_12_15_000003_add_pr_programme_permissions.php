<?php

use App\Helpers\PolicyHelper;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\AffiliateWithdrawal;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The PR programme pages in the admin were open to administrators only.
 * They now go by permissions like every other page, so a role can be given
 * them under Roles. The Consultancy Director runs the programme, so that
 * role receives all of them here; administrators hold every permission.
 */
return new class extends Migration
{
    private const DIRECTOR = 'consultancy_director';

    public function up(): void
    {
        $seeder = new RolePermissionSeeder;
        $seeder->syncPermissions();
        $seeder->syncAdminRolePermissions();

        Role::where('name', self::DIRECTOR)->first()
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
        return [
            ...PolicyHelper::forModel(AffiliateProgramme::class, ['viewAny', 'create', 'update', 'review']),
            ...PolicyHelper::forModel(AffiliateLead::class, ['viewAny', 'update']),
            ...PolicyHelper::forModel(AffiliateWithdrawal::class, ['viewAny', 'update']),
        ];
    }
};
