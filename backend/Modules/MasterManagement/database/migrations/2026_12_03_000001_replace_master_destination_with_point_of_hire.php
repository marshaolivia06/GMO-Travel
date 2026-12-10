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

        // Salin kota & derivasi region dari master_destinations sebelum FK dibongkar.
        // Pakai query builder, bukan "UPDATE ... JOIN ... SET" (sintaks MySQL saja -
        // PostgreSQL memakai "UPDATE ... SET ... FROM"), supaya portabel di dua driver.
        $employees = DB::table('master_employees as me')
            ->join('master_destinations as md', 'md.id', '=', 'me.eligible_destination_id')
            ->whereNotNull('me.eligible_destination_id')
            ->get(['me.id', 'md.city_name', 'md.country']);

        foreach ($employees as $employee) {
            DB::table('master_employees')
                ->where('id', $employee->id)
                ->update([
                    'point_of_hire' => $employee->city_name,
                    'hire_region' => $this->resolveHireRegion($employee->country),
                ]);
        }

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

        // Rekonstruksi baris destination dari nilai point_of_hire yang unik.
        // Penomoran kode dilakukan di PHP, bukan ROW_NUMBER() + LPAD() di SQL,
        // karena LPAD PostgreSQL tidak menerima bigint dan GROUP BY longgar ala
        // MySQL (select kolom non-agregat) ditolak PostgreSQL.
        $rows = DB::table('master_employees')
            ->whereNotNull('point_of_hire')
            ->orderBy('id')
            ->get(['point_of_hire', 'hire_region']);

        $cities = [];
        foreach ($rows as $row) {
            $cities[$row->point_of_hire] ??= $row->hire_region;
        }

        $now = now();
        $sequence = 0;

        foreach ($cities as $cityName => $hireRegion) {
            $sequence++;

            DB::table('master_destinations')->insert([
                'destination_code' => 'POH'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
                'city_name' => $cityName,
                'country' => match ($hireRegion) {
                    null => 'Indonesia',
                    'singapore' => 'Singapore',
                    default => 'Overseas',
                },
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('master_employees', function (Blueprint $table) {
            $table->foreignId('eligible_destination_id')
                ->nullable()
                ->after('hire_region')
                ->constrained('master_destinations')
                ->nullOnDelete();
        });

        foreach (DB::table('master_destinations')->get(['id', 'city_name']) as $destination) {
            DB::table('master_employees')
                ->where('point_of_hire', $destination->city_name)
                ->update(['eligible_destination_id' => $destination->id]);
        }

        Schema::table('master_employees', function (Blueprint $table) {
            $table->dropColumn(['point_of_hire', 'hire_region']);
        });
    }

    private function resolveHireRegion(?string $country): ?string
    {
        return match (strtolower(trim((string) $country))) {
            'indonesia' => null,
            'singapore' => 'singapore',
            default => 'overseas',
        };
    }
};
