<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rate (IDR per 1 unit currency) yang divalidasi Treasury Reviewer - { "USD": 15800, ... }
        Schema::table('travel_expense_reports', function (Blueprint $table) {
            $table->json('treasury_rates')->nullable()->after('employee_excess');
        });
    }

    public function down(): void
    {
        Schema::table('travel_expense_reports', function (Blueprint $table) {
            $table->dropColumn('treasury_rates');
        });
    }
};
