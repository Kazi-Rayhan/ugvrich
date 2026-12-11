<?php

use Database\Seeders\AffiliateLeadFormSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each programme's own lead form.
 *
 * Every lead still gives a name and phone number; a programme adds its own
 * questions (text, long text, number, date, file or image) as rows here.
 * A lead keeps its answers as a snapshot keyed by field id, with the label and
 * type it was asked with, so editing the form later never changes old leads.
 * Files go on the private local disk and are only served to the partner, the
 * programme's owner and administrators.
 *
 * A programme also names the date that confirms a lead (an admission date, a
 * deal closing date); the person confirming fills it in as confirmed_on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_programme_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained('affiliate_programmes')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('label', 120);
            $table->string('label_bn', 120)->nullable();
            $table->string('help', 255)->nullable();
            $table->string('help_bn', 255)->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::table('affiliate_programmes', function (Blueprint $table) {
            $table->string('confirm_label', 60)->nullable()->after('conduct_bn');
            $table->string('confirm_label_bn', 60)->nullable()->after('confirm_label');
        });

        Schema::table('affiliate_leads', function (Blueprint $table) {
            $table->json('answers')->nullable()->after('expected_on');
            $table->date('confirmed_on')->nullable()->after('reward_minor');
        });

        (new AffiliateLeadFormSeeder)->run();
    }

    public function down(): void
    {
        Schema::table('affiliate_leads', function (Blueprint $table) {
            $table->dropColumn(['answers', 'confirmed_on']);
        });
        Schema::table('affiliate_programmes', function (Blueprint $table) {
            $table->dropColumn(['confirm_label', 'confirm_label_bn']);
        });
        Schema::dropIfExists('affiliate_programme_fields');
    }
};
