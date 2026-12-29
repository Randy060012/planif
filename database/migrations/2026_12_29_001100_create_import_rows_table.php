<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('import_id');
            $table->unsignedInteger('row_number');
            $table->json('raw_data');
            $table->json('normalized_data')->nullable();
            $table->enum('status', ['to_create', 'to_update', 'duplicate', 'error', 'imported', 'skipped']);
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->json('previous_values')->nullable();
            $table->json('messages')->nullable();
            $table->timestamps();

            $table->foreign('import_id')->references('id')->on('imports')->onDelete('restrict');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('restrict');
            $table->index(['import_id', 'status']);
            $table->index(['import_id', 'row_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_rows');
    }
};
