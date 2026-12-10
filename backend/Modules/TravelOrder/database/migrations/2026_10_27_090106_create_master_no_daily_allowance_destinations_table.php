<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_no_daily_allowance_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->constrained('master_regions')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['region_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_no_daily_allowance_destinations');
    }
};
