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
            $table->unsignedBigInteger('examined_by_user_id')->nullable()->after('clinic_id');
            $table->index('examined_by_user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_mcu_status', function (Blueprint $table) {
            $table->dropIndex(['examined_by_user_id']);
            $table->dropColumn('examined_by_user_id');
        });
    }
};

