<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('satusehat_configs')) {
            Schema::create('satusehat_configs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->unique();
                $table->boolean('is_enabled')->default(false);
                $table->string('mode', 20)->default('mock'); // mock | staging | production
                $table->string('organization_id', 100)->nullable();
                $table->string('location_id', 100)->nullable();
                $table->string('location_name', 150)->nullable();
                $table->text('client_id')->nullable();
                $table->text('client_secret')->nullable();
                $table->boolean('auto_sync_on_rme')->default(false);
                $table->timestamp('last_tested_at')->nullable();
                $table->string('last_test_status', 20)->nullable();
                $table->text('last_test_message')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('satusehat_sync_logs')) {
            Schema::create('satusehat_sync_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->index();
                $table->unsignedBigInteger('visit_id')->nullable()->index();
                $table->unsignedBigInteger('medical_record_id')->nullable()->index();
                $table->unsignedBigInteger('patient_id')->nullable()->index();
                $table->string('resource_type', 40)->index();
                $table->string('action', 20)->default('create');
                $table->string('status', 20)->index(); // success | failed | skipped
                $table->string('mode', 20)->default('mock');
                $table->string('fhir_id', 100)->nullable()->index();
                $table->unsignedSmallInteger('http_status')->nullable();
                $table->json('request_payload')->nullable();
                $table->json('response_payload')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('patients', function (Blueprint $table) {
            if (! Schema::hasColumn('patients', 'ihs_number')) {
                $table->string('ihs_number', 64)->nullable()->index()->after('bpjs_number');
            }
        });

        Schema::table('doctors', function (Blueprint $table) {
            if (! Schema::hasColumn('doctors', 'nik')) {
                $table->string('nik', 20)->nullable()->index()->after('sip_number');
            }
            if (! Schema::hasColumn('doctors', 'ihs_number')) {
                $table->string('ihs_number', 64)->nullable()->index()->after('nik');
            }
        });

        Schema::table('medicines', function (Blueprint $table) {
            if (! Schema::hasColumn('medicines', 'kfa_code')) {
                $table->string('kfa_code', 64)->nullable()->index()->after('generic_name');
            }
            if (! Schema::hasColumn('medicines', 'kfa_display')) {
                $table->string('kfa_display', 255)->nullable()->after('kfa_code');
            }
        });

        Schema::table('visits', function (Blueprint $table) {
            if (! Schema::hasColumn('visits', 'satusehat_encounter_id')) {
                $table->string('satusehat_encounter_id', 100)->nullable()->index()->after('status');
            }
            if (! Schema::hasColumn('visits', 'satusehat_synced_at')) {
                $table->timestamp('satusehat_synced_at')->nullable()->after('satusehat_encounter_id');
            }
        });

        Schema::table('medical_records', function (Blueprint $table) {
            if (! Schema::hasColumn('medical_records', 'satusehat_condition_id')) {
                $table->string('satusehat_condition_id', 100)->nullable()->after('discharge_status');
            }
            if (! Schema::hasColumn('medical_records', 'satusehat_synced_at')) {
                $table->timestamp('satusehat_synced_at')->nullable()->after('satusehat_condition_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('medical_records', function (Blueprint $table) {
            $cols = array_filter(['satusehat_condition_id', 'satusehat_synced_at'], fn ($c) => Schema::hasColumn('medical_records', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('visits', function (Blueprint $table) {
            $cols = array_filter(['satusehat_encounter_id', 'satusehat_synced_at'], fn ($c) => Schema::hasColumn('visits', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('medicines', function (Blueprint $table) {
            $cols = array_filter(['kfa_code', 'kfa_display'], fn ($c) => Schema::hasColumn('medicines', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('doctors', function (Blueprint $table) {
            $cols = array_filter(['nik', 'ihs_number'], fn ($c) => Schema::hasColumn('doctors', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('patients', function (Blueprint $table) {
            if (Schema::hasColumn('patients', 'ihs_number')) {
                $table->dropColumn('ihs_number');
            }
        });

        Schema::dropIfExists('satusehat_sync_logs');
        Schema::dropIfExists('satusehat_configs');
    }
};
