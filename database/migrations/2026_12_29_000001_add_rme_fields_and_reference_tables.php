<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('icd10_codes')) {
            Schema::create('icd10_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name_en');
                $table->string('name_id')->nullable();
                $table->string('category', 100)->nullable();
                $table->boolean('is_common')->default(false)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('icd9_codes')) {
            Schema::create('icd9_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name_en');
                $table->string('name_id')->nullable();
                $table->string('category', 100)->nullable();
                $table->boolean('is_common')->default(false)->index();
                $table->timestamps();
            });
        }

        Schema::table('medical_records', function (Blueprint $table) {
            if (! Schema::hasColumn('medical_records', 'respiratory_rate')) {
                $table->unsignedSmallInteger('respiratory_rate')->nullable()->after('oxygen_saturation');
            }
            if (! Schema::hasColumn('medical_records', 'consciousness')) {
                $table->string('consciousness', 32)->nullable()->after('respiratory_rate');
            }
            if (! Schema::hasColumn('medical_records', 'gcs_eye')) {
                $table->unsignedTinyInteger('gcs_eye')->nullable()->after('consciousness');
            }
            if (! Schema::hasColumn('medical_records', 'gcs_verbal')) {
                $table->unsignedTinyInteger('gcs_verbal')->nullable()->after('gcs_eye');
            }
            if (! Schema::hasColumn('medical_records', 'gcs_motor')) {
                $table->unsignedTinyInteger('gcs_motor')->nullable()->after('gcs_verbal');
            }
            if (! Schema::hasColumn('medical_records', 'gcs_total')) {
                $table->unsignedTinyInteger('gcs_total')->nullable()->after('gcs_motor');
            }
            if (! Schema::hasColumn('medical_records', 'bmi')) {
                $table->decimal('bmi', 5, 2)->nullable()->after('gcs_total');
            }
            if (! Schema::hasColumn('medical_records', 'bmi_category')) {
                $table->string('bmi_category', 40)->nullable()->after('bmi');
            }
            if (! Schema::hasColumn('medical_records', 'allergy_notes')) {
                $table->text('allergy_notes')->nullable()->after('bmi_category');
            }
            if (! Schema::hasColumn('medical_records', 'physical_exam_notes')) {
                $table->text('physical_exam_notes')->nullable()->after('allergy_notes');
            }
            if (! Schema::hasColumn('medical_records', 'secondary_diagnoses')) {
                $table->json('secondary_diagnoses')->nullable()->after('icd10_description');
            }
            if (! Schema::hasColumn('medical_records', 'icd9_procedures')) {
                $table->json('icd9_procedures')->nullable()->after('secondary_diagnoses');
            }
            if (! Schema::hasColumn('medical_records', 'discharge_status')) {
                $table->string('discharge_status', 32)->nullable()->after('follow_up_notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('medical_records', function (Blueprint $table) {
            $columns = [
                'respiratory_rate',
                'consciousness',
                'gcs_eye',
                'gcs_verbal',
                'gcs_motor',
                'gcs_total',
                'bmi',
                'bmi_category',
                'allergy_notes',
                'physical_exam_notes',
                'secondary_diagnoses',
                'icd9_procedures',
                'discharge_status',
            ];

            $existing = array_filter($columns, fn ($col) => Schema::hasColumn('medical_records', $col));
            if ($existing) {
                $table->dropColumn($existing);
            }
        });

        Schema::dropIfExists('icd9_codes');
        Schema::dropIfExists('icd10_codes');
    }
};
