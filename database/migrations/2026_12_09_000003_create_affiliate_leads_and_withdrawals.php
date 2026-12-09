<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What an affiliate partner records and is paid for.
 *
 * A lead is a student or client the partner brings, recorded before the
 * admission or deal so UGV RICH knows who referred them. Staff move it from
 * pending through review to confirmed, and to paid once its reward is in the
 * partner's wallet. The wallet balance is paid rewards less withdrawals that
 * were not rejected; amounts are whole poisha (BDT x 100), as in the expert
 * wallet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->string('programme', 30);
            $table->string('name', 150);
            $table->string('phone', 40);
            $table->string('interest', 150)->nullable();
            $table->date('expected_on')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('reason', 255)->nullable();
            $table->unsignedBigInteger('reward_minor')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('affiliate_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('method', 10);
            $table->text('destination');
            $table->string('status', 20)->default('processing')->index();
            $table->string('note', 255)->nullable();
            $table->uuid('request_key')->unique();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_withdrawals');
        Schema::dropIfExists('affiliate_leads');
    }
};
