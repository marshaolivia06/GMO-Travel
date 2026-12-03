<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Point of Hire jadi free text + wilayah entitlement eksplisit (null = Domestic)
        Schema::table('master_employees', function (Blueprint $table) {
            $table->string('point_of_hire', 100)->nullable()->after('grade');
            $table->string('hire_region', 20)->nullable()->after('point_of_hire');
        });

        // Salin kota & derivasi region dari master_destinations sebelum FK dibongkar
        DB::statement(<<<'SQL'
            UPDATE master_employees me
            JOIN master_destinations md ON md.id = me.eligible_destination_id
            SET me.point_of_hire = md.city_name,
                me.hire_region = CASE
                    WHEN LOWER(TRIM(md.country)) = 'indonesia' THEN NULL
                    WHEN LOWER(TRIM(md.country)) = 'singapore' THEN 'singapore'
                    ELSE 'overseas'
                END
            WHERE me.eligible_destination_id IS NOT NULL
        SQL);

        Schema::table('master_employees', function (Blueprint $table) {
            $table->dropForeign(['eligible_destination_id']);
            $table->dropColumn('eligible_destination_id');
        });

        Schema::dropIfExists('master_destinations');

        // Bersihkan permission master-destination.* beserta binding role & user-nya
        $ids = DB::table('permissions')->where('name', 'like', 'master-destination%')->pluck('id');

        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        Schema::create('master_destinations', function (Blueprint $table) {
            $table->id();
            $table->string('destination_code', 20)->unique();
            $table->string('city_name', 100);
            $table->string('country', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Rekonstruksi baris destination dari nilai point_of_hire yang unik
        DB::statement(<<<'SQL'
            INSERT INTO master_destinations (destination_code, city_name, country, is_active, created_at, updated_at)
            SELECT CONCAT('POH', LPAD(ROW_NUMBER() OVER (ORDER BY MIN(me.id)), 3, '0')),
                   me.point_of_hire,
                   CASE
                       WHEN me.hire_region IS NULL THEN 'Indonesia'
                       WHEN me.hire_region = 'singapore' THEN 'Singapore'
                       ELSE 'Overseas'
                   END,
                   1, NOW(), NOW()
            FROM master_employees me
            WHERE me.point_of_hire IS NOT NULL
            GROUP BY me.point_of_hire
        SQL);

        Schema::table('master_employees', function (Blueprint $table) {
            $table->foreignId('eligible_destination_id')
                ->nullable()
                ->after('hire_region')
                ->constrained('master_destinations')
                ->nullOnDelete();
        });

        DB::statement(<<<'SQL'
            UPDATE master_employees me
            JOIN master_destinations md ON md.city_name = me.point_of_hire
            SET me.eligible_destination_id = md.id
            WHERE me.point_of_hire IS NOT NULL
        SQL);

        Schema::table('master_employees', function (Blueprint $table) {
            $table->dropColumn(['point_of_hire', 'hire_region']);
        });
    }
};
