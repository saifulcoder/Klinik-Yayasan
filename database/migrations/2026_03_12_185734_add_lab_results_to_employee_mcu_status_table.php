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
            $table->string('blood_sugar')->nullable()->after('blood_pressure');
            $table->string('uric_acid')->nullable()->after('blood_sugar');
            $table->string('cholesterol')->nullable()->after('uric_acid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_mcu_status', function (Blueprint $table) {
            $table->dropColumn(['blood_sugar', 'uric_acid', 'cholesterol']);
        });
    }
};
