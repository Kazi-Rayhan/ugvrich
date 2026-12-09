<?php

use Database\Seeders\AffiliateProgrammeSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Earn with us programmes, which until now lived in config/affiliate.php
 * and the lang files.
 *
 * The slug is the key enrolments and leads already store in their programme
 * column (string, 30), so it never changes once partners have joined. Every
 * text field is English with a `_bn` twin (HasTranslations). A consultant who
 * owns a programme drafts it and sends it for review; staff put it live.
 * The six launch programmes are inserted live.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_programmes', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 30)->unique();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 30);
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedSmallInteger('position')->default(0);

            $table->string('title', 150);
            $table->string('title_bn', 150)->nullable();
            $table->string('short_title', 60)->nullable();
            $table->string('short_title_bn', 60)->nullable();
            $table->string('summary', 255);
            $table->string('summary_bn', 255)->nullable();
            $table->text('description')->nullable();
            $table->text('description_bn')->nullable();
            $table->json('instructions')->nullable();
            $table->json('instructions_bn')->nullable();
            $table->json('incentive')->nullable();
            $table->json('incentive_bn')->nullable();
            $table->text('eligibility')->nullable();
            $table->text('eligibility_bn')->nullable();
            $table->text('conduct')->nullable();
            $table->text('conduct_bn')->nullable();

            $table->string('thumbnail')->nullable();
            $table->string('video_url')->nullable();
            $table->unsignedBigInteger('reward_minor')->nullable();
            $table->boolean('asks_course')->default(false);
            $table->boolean('is_sample')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        (new AffiliateProgrammeSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_programmes');
    }
};
