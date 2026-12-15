<?php

use App\Helpers\PolicyHelper;
use App\Models\Affiliate;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\AffiliateWithdrawal;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Redemption as proposal 6.4 and section 7 set it out: a PR asks to redeem,
 * the Director of UGV-RICH certifies the list, and Accounts pays within 7
 * days to the PR's registered bKash or Nagad and records the transaction.
 *
 * The roles follow section 7: the Director certifies; Accounts pays; the
 * Consultancy Director (Deputy Director, consultancy wing) runs programmes,
 * checks PRs and verifies leads, and no longer pays withdrawals.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('affiliate_withdrawals', function (Blueprint $table) {
            $table->timestamp('certified_at')->nullable()->after('status');
            $table->foreignId('certified_by')->nullable()->after('certified_at')->constrained('users')->nullOnDelete();
            $table->foreignId('paid_by')->nullable()->after('paid_at')->constrained('users')->nullOnDelete();
        });

        $seeder = new RolePermissionSeeder;
        $seeder->syncPermissions();
        $seeder->syncAdminRolePermissions();

        $this->role('rich_director', 'RICH Director', 'Oversees the PR programme and certifies the redemption list before Accounts pays.', [
            User::ACCESS_PANEL,
            PolicyHelper::name('viewAny', AffiliateProgramme::class),
            PolicyHelper::name('viewAny', Affiliate::class),
            PolicyHelper::name('viewAny', AffiliateLead::class),
            PolicyHelper::name('viewAny', AffiliateWithdrawal::class),
            PolicyHelper::name('certify', AffiliateWithdrawal::class),
        ]);
        $this->role('accounts', 'Accounts', 'Pays certified PR redemptions to bKash or Nagad and records the transaction ID.', [
            User::ACCESS_PANEL,
            PolicyHelper::name('viewAny', AffiliateWithdrawal::class),
            PolicyHelper::name('update', AffiliateWithdrawal::class),
        ]);

        // Paying is Accounts' work now; the Consultancy Director still sees the requests.
        Role::where('name', 'consultancy_director')->first()
            ?->permissions()->detach(Permission::where('name', PolicyHelper::name('update', AffiliateWithdrawal::class))->pluck('id'));
    }

    public function down(): void
    {
        Role::where('name', 'consultancy_director')->first()
            ?->permissions()->syncWithoutDetaching(Permission::where('name', PolicyHelper::name('update', AffiliateWithdrawal::class))->pluck('id'));
        Role::whereIn('name', ['rich_director', 'accounts'])->get()->each(function (Role $role) {
            $role->permissions()->detach();
            $role->delete();
        });
        Permission::where('name', PolicyHelper::name('certify', AffiliateWithdrawal::class))->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });

        Schema::table('affiliate_withdrawals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('certified_by');
            $table->dropConstrainedForeignId('paid_by');
            $table->dropColumn('certified_at');
        });
    }

    /** @param  array<int, string>  $permissions */
    private function role(string $name, string $display, string $description, array $permissions): void
    {
        $role = Role::updateOrCreate(['name' => $name], ['display_name' => $display, 'description' => $description, 'group' => Role::DASHBOARD]);
        $role->permissions()->syncWithoutDetaching(Permission::whereIn('name', $permissions)->pluck('id'));
    }
};
