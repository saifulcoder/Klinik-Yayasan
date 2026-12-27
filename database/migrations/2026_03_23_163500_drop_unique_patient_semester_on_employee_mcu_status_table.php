<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employee_mcu_status', function (Blueprint $table) {
            $table->dropUnique('employee_mcu_status_patient_id_semester_id_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_mcu_status', function (Blueprint $table) {
            $table->unique(
                ['patient_id', 'semester_id'],
                'employee_mcu_status_patient_id_semester_id_unique'
            );
        });
    }
};

