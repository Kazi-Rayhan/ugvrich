<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('innovation_expert_applications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 180)->index();
            $table->string('phone', 40);
            $table->string('status', 20)->default('received');
            $table->json('details');
            $table->json('proof');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('innovation_expert_applications');
    }
};
