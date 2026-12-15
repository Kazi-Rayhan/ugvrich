<?php

use App\Helpers\PolicyHelper;
use App\Models\Affiliate;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a PR gives when signing up (proposal 6.1): who they are and the ID
 * that proves it, date of birth (18 or over), address, the bKash or Nagad
 * number in their own name that payouts go to, and consent to the terms.
 * Staff verify a PR afterwards and can block one; the PR partners page in
 * the admin goes by its own permissions, given to the Consultancy Director.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('affiliates', function (Blueprint $table) {
            $table->string('participant_type', 20)->nullable()->after('phone');
            $table->string('identity_number', 40)->nullable()->after('participant_type');
            $table->date('date_of_birth')->nullable()->after('identity_number');
            $table->string('address', 255)->nullable()->after('date_of_birth');
            $table->string('payout_method', 10)->nullable()->after('address');
            $table->string('payout_number', 20)->nullable()->after('payout_method');
            $table->timestamp('agreed_at')->nullable()->after('payout_number');
            $table->timestamp('verified_at')->nullable()->after('agreed_at');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->timestamp('blocked_at')->nullable()->after('verified_by');
            $table->text('block_reason')->nullable()->after('blocked_at');
        });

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

        Schema::table('affiliates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['participant_type', 'identity_number', 'date_of_birth', 'address', 'payout_method', 'payout_number', 'agreed_at', 'verified_at', 'blocked_at', 'block_reason']);
        });
    }

    /** @return array<int, string> */
    private function names(): array
    {
        return PolicyHelper::forModel(Affiliate::class, ['viewAny', 'update']);
    }
};
