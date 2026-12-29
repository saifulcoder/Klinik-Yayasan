<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pcare_configs')) {
            Schema::create('pcare_configs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->unique();
                $table->boolean('is_enabled')->default(false);
                $table->string('mode', 20)->default('mock'); // mock | dev | production
                $table->text('cons_id')->nullable();
                $table->text('secret_key')->nullable();
                $table->text('username')->nullable();
                $table->text('password')->nullable();
                $table->text('user_key')->nullable();
                $table->string('app_code', 20)->default('095');
                $table->string('default_poli_code', 20)->default('001');
                $table->string('default_poli_name', 100)->default('POLI UMUM');
                $table->boolean('auto_sync_on_rme')->default(false);
                $table->timestamp('last_tested_at')->nullable();
                $table->string('last_test_status', 20)->nullable();
                $table->text('last_test_message')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('pcare_sync_logs')) {
            Schema::create('pcare_sync_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->index();
                $table->unsignedBigInteger('visit_id')->nullable()->index();
                $table->unsignedBigInteger('medical_record_id')->nullable()->index();
                $table->unsignedBigInteger('patient_id')->nullable()->index();
                $table->string('action', 40)->index(); // test | lookup_peserta | pendaftaran | kunjungan
                $table->string('endpoint', 150);
                $table->string('status', 20)->index(); // success | failed
                $table->string('mode', 20)->default('mock');
                $table->string('reference_no', 100)->nullable()->index();
                $table->unsignedSmallInteger('http_status')->nullable();
                $table->json('request_payload')->nullable();
                $table->json('response_payload')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('doctors', function (Blueprint $table) {
            if (! Schema::hasColumn('doctors', 'pcare_doctor_code')) {
                $table->string('pcare_doctor_code', 32)->nullable()->index()->after('ihs_number');
            }
        });

        Schema::table('patients', function (Blueprint $table) {
            if (! Schema::hasColumn('patients', 'bpjs_status')) {
                $table->string('bpjs_status', 64)->nullable()->after('ihs_number');
            }
            if (! Schema::hasColumn('patients', 'bpjs_provider_code')) {
                $table->string('bpjs_provider_code', 32)->nullable()->after('bpjs_status');
            }
            if (! Schema::hasColumn('patients', 'bpjs_provider_name')) {
                $table->string('bpjs_provider_name', 150)->nullable()->after('bpjs_provider_code');
            }
            if (! Schema::hasColumn('patients', 'bpjs_checked_at')) {
                $table->timestamp('bpjs_checked_at')->nullable()->after('bpjs_provider_name');
            }
        });

        Schema::table('visits', function (Blueprint $table) {
            if (! Schema::hasColumn('visits', 'pcare_no_urut')) {
                $table->string('pcare_no_urut', 32)->nullable()->index()->after('satusehat_synced_at');
            }
            if (! Schema::hasColumn('visits', 'pcare_no_kunjungan')) {
                $table->string('pcare_no_kunjungan', 64)->nullable()->index()->after('pcare_no_urut');
            }
            if (! Schema::hasColumn('visits', 'pcare_synced_at')) {
                $table->timestamp('pcare_synced_at')->nullable()->after('pcare_no_kunjungan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $cols = array_filter(['pcare_no_urut', 'pcare_no_kunjungan', 'pcare_synced_at'], fn ($c) => Schema::hasColumn('visits', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('patients', function (Blueprint $table) {
            $cols = array_filter(['bpjs_status', 'bpjs_provider_code', 'bpjs_provider_name', 'bpjs_checked_at'], fn ($c) => Schema::hasColumn('patients', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('doctors', function (Blueprint $table) {
            if (Schema::hasColumn('doctors', 'pcare_doctor_code')) {
                $table->dropColumn('pcare_doctor_code');
            }
        });

        Schema::dropIfExists('pcare_sync_logs');
        Schema::dropIfExists('pcare_configs');
    }
};
