<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('innovator_registration_policies', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('description');
            $table->timestamps();
        });

        Schema::table('innovator_memberships', function (Blueprint $table) {
            $table->boolean('policy_review_required')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('innovator_memberships', fn (Blueprint $table) => $table->dropColumn('policy_review_required'));
        Schema::dropIfExists('innovator_registration_policies');
    }
};
