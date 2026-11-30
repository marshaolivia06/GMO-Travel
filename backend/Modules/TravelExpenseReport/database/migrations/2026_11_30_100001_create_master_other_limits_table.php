<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_other_limits', function (Blueprint $table) {
            $table->id();
            $table->string('item_code', 50);
            $table->string('item_name');
            $table->string('region_scope', 20);
            $table->string('currency', 3)->nullable();
            $table->decimal('per_day', 15, 2)->nullable();
            $table->decimal('max_per_trip', 15, 2)->nullable();
            $table->string('basis', 30);
            $table->text('notes')->nullable();
            $table->date('effective_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['item_code', 'region_scope']);
            $table->index('region_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_other_limits');
    }
};
