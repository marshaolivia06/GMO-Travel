<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('travel_expense_reports', function (Blueprint $table) {
            // TER berbasis Travel Order (individu & grup) - satu TER per TO
            $table->foreignId('travel_order_id')->nullable()->constrained('travel_orders')->nullOnDelete();
            $table->unique('travel_order_id');
            $table->index('travel_order_id');

            // Snapshot travel advance dari TO (untuk settlement)
            $table->decimal('advance_meal_allowance', 15, 2)->nullable();
            $table->decimal('advance_pocket_money', 15, 2)->nullable();

            // Total eligible & actual yang dihitung dari rincian expense saat submit
            $table->decimal('total_eligible', 15, 2)->nullable();
        });

        // claim_type untuk TER travel order (rincian per hari/kategori)
        $this->setClaimTypes(['ticket_reimbursement', 'excess_settlement', 'expense_claim']);
    }

    public function down(): void
    {
        $this->setClaimTypes(['ticket_reimbursement', 'excess_settlement']);

        Schema::table('travel_expense_reports', function (Blueprint $table) {
            $table->dropUnique(['travel_order_id']);
            $table->dropForeign(['travel_order_id']);
            $table->dropColumn(['travel_order_id', 'advance_meal_allowance', 'advance_pocket_money', 'total_eligible']);
        });
    }

    /**
     * Set daftar nilai yang diizinkan untuk kolom claim_type.
     *
     * MySQL menyimpannya sebagai tipe ENUM native, sedangkan PostgreSQL
     * (standar AnD) menyimpan enum Laravel sebagai VARCHAR + CHECK constraint.
     * Keduanya butuh DDL yang berbeda, jadi dipisah per driver.
     *
     * @param  list<string>  $values
     */
    private function setClaimTypes(array $values): void
    {
        $quoted = implode(', ', array_map(
            static fn (string $value): string => "'".$value."'",
            $values,
        ));

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE travel_expense_reports DROP CONSTRAINT IF EXISTS travel_expense_reports_claim_type_check');
            DB::statement("ALTER TABLE travel_expense_reports ADD CONSTRAINT travel_expense_reports_claim_type_check CHECK (claim_type IN ({$quoted}))");

            return;
        }

        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            // SQLite: cukup string biasa, nilai tetap divalidasi di layer aplikasi
            return;
        }

        DB::statement("ALTER TABLE travel_expense_reports MODIFY claim_type ENUM({$quoted}) NOT NULL");
    }
};
