<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcu_semesters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('mcu_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('visit_id')->index();
            $table->unsignedBigInteger('patient_id')->index();
            $table->unsignedBigInteger('doctor_id')->index();
            $table->unsignedBigInteger('semester_id')->index();
            $table->text('physical_examination_notes')->nullable();
            $table->string('blood_pressure')->nullable();
            $table->integer('heart_rate')->nullable();
            $table->decimal('weight', 5, 1)->nullable();
            $table->decimal('height', 5, 1)->nullable();
            $table->decimal('bmi', 4, 1)->nullable();
            $table->decimal('blood_sugar', 6, 2)->nullable();
            $table->decimal('cholesterol', 6, 2)->nullable();
            $table->string('vision_left')->nullable();
            $table->string('vision_right')->nullable();
            $table->text('hearing_notes')->nullable();
            $table->text('general_conclusion')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_mcu_status', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id')->nullable()->index();
            $table->unsignedBigInteger('patient_id')->index();
            $table->unsignedBigInteger('semester_id')->index();
            $table->decimal('height', 5, 2)->nullable();
            $table->decimal('weight', 5, 2)->nullable();
            $table->string('blood_pressure')->nullable();
            $table->string('blood_type')->nullable();
            $table->text('physical_exam_summary')->nullable();
            $table->text('recommendation')->nullable();
            $table->unsignedBigInteger('mcu_record_id')->nullable();
            $table->string('status', 50)->default('fit');
            $table->date('scheduled_date')->nullable();
            $table->date('completed_date')->nullable();
            $table->timestamps();

            $table->unique(['patient_id', 'semester_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_mcu_status');
        Schema::dropIfExists('mcu_records');
        Schema::dropIfExists('mcu_semesters');
    }
};
