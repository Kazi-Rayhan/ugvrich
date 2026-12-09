<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partners who earn by referring people to UGV RICH (the "Earn with us" page).
 *
 * The affiliate row is the role: an account that already belongs to a
 * researcher, an innovator or a client gains it without losing the others.
 * Each programme it joins is an enrolment the Affiliate Management Cell
 * approves before any referral counts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('code', 20)->unique();
            $table->string('phone', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('affiliate_enrolments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->string('programme', 30);
            $table->string('status', 20)->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['affiliate_id', 'programme']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_enrolments');
        Schema::dropIfExists('affiliates');
    }
};
