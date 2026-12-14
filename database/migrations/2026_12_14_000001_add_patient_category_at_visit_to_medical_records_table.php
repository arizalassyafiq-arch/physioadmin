<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('medical_records', 'patient_category_at_visit')) {
            Schema::table('medical_records', function (Blueprint $table) {
                $table->string('patient_category_at_visit', 20)->nullable()->after('patient_age_at_visit');
            });
        }

        // Existing pediatric fields identify the original form even if the patient profile changed.
        DB::table('medical_records')
            ->whereNull('patient_category_at_visit')
            ->whereNotNull('pediatric_data')
            ->update(['patient_category_at_visit' => 'anak']);

        DB::table('medical_records')
            ->whereNull('patient_category_at_visit')
            ->update([
                'patient_category_at_visit' => DB::table('patients')
                    ->select('kategori_pasien')
                    ->whereColumn('patients.id', 'medical_records.patient_id'),
            ]);
    }

    public function down(): void
    {
        Schema::table('medical_records', function (Blueprint $table) {
            $table->dropColumn('patient_category_at_visit');
        });
    }
};
