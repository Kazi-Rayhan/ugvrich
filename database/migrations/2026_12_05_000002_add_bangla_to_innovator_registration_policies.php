<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('innovator_registration_policies', function (Blueprint $table) {
            $table->string('title_bn', 200)->nullable();
            $table->text('description_bn')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('innovator_registration_policies', fn (Blueprint $table) => $table->dropColumn(['title_bn', 'description_bn']));
    }
};
