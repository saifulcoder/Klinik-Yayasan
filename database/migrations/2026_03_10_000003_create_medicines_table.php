<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('generic_name')->nullable();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->enum('form', ['tablet', 'kapsul', 'sirup', 'salep', 'injeksi', 'tetes', 'lainnya'])->default('tablet');
            $table->string('strength')->nullable();
            $table->string('unit')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('medicine_stocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('medicine_id')->index();
            $table->unsignedBigInteger('clinic_id')->index();
            $table->string('batch_number')->nullable();
            $table->date('expiry_date');
            $table->integer('quantity')->default(0);
            $table->integer('minimum_stock_limit')->default(10);
            $table->timestamps();

            $table->index(['medicine_id', 'clinic_id']);
            $table->index('expiry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_stocks');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('medicine_categories');
    }
};
