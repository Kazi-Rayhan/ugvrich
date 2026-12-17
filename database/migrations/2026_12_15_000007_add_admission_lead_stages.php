<?php

use App\Helpers\PolicyHelper;
use App\Models\AffiliateLead;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The lead stages of proposal 6.3: submitted, admission confirmed by the
 * Admission Office, verified by RICH within 7 days (the points reach the
 * wallet), or invalid; and an admission cancelled within 30 days.
 *
 * The Admission Office gets a role of its own that can only find a lead by
 * mobile number or lead ID and confirm the admission.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('affiliate_leads', function (Blueprint $table) {
            $table->timestamp('admitted_at')->nullable()->after('confirmed_on');
            $table->foreignId('admitted_by')->nullable()->after('admitted_at')->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->after('confirmed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable()->after('paid_at');
        });

        $seeder = new RolePermissionSeeder;
        $seeder->syncPermissions();
        $seeder->syncAdminRolePermissions();

        $office = Role::updateOrCreate(['name' => 'admission_office'], [
            'display_name' => 'Admission Office',
            'description' => 'Finds an Admission Ambassador lead by mobile number or lead ID and confirms the admission.',
            'group' => Role::DASHBOARD,
        ]);
        $office->permissions()->syncWithoutDetaching(Permission::whereIn('name', [User::ACCESS_PANEL, PolicyHelper::name('admit', AffiliateLead::class)])->pluck('id'));
    }

    public function down(): void
    {
        Role::where('name', 'admission_office')->first()?->delete();
        Permission::where('name', PolicyHelper::name('admit', AffiliateLead::class))->get()->each(function (Permission $permission) {
            $permission->roles()->detach();
            $permission->delete();
        });

        Schema::table('affiliate_leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admitted_by');
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['admitted_at', 'cancelled_at']);
        });
    }
};
