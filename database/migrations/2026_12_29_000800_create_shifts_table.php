<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('site_id');
            // En UTC ; le fuseau de lecture est celui de l'entreprise.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('break_minutes')->default(0);
            $table->unsignedInteger('duration_minutes');
            $table->enum('status', ['draft', 'validated', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('validated_by')->nullable();
            $table->dateTime('validated_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('businesses')->onDelete('restrict');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('validated_by')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('cancelled_by')->references('id')->on('users')->onDelete('restrict');
            $table->foreign(['business_id', 'employee_id'])->references(['business_id', 'id'])->on('employees')->onDelete('restrict');
            $table->foreign(['business_id', 'site_id'])->references(['business_id', 'id'])->on('sites')->onDelete('restrict');
            $table->index(['business_id', 'employee_id', 'starts_at', 'ends_at']);
            $table->index(['business_id', 'site_id', 'starts_at']);
            $table->index(['business_id', 'status', 'starts_at']);
        });

        // Seule exception SQL prévue : Laravel ne sait pas écrire une contrainte CHECK.
        DB::statement('ALTER TABLE shifts ADD CONSTRAINT shifts_range_chk CHECK (ends_at > starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
