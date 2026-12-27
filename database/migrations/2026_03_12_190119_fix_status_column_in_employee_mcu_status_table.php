<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if status column exists as an enum and drop/recreate it if needed
        Schema::table('employee_mcu_status', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('employee_mcu_status', function (Blueprint $table) {
            $table->string('status', 50)->default('fit')->after('recommendation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_mcu_status', function (Blueprint $table) {
            $table->dropColumn('status');
        });
        
        Schema::table('employee_mcu_status', function (Blueprint $table) {
            $table->enum('status', ['pending', 'scheduled', 'completed'])->default('pending')->after('recommendation');
        });
    }
};
