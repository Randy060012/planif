<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name', 100);
            $table->decimal('weekly_hours', 5, 2);
            $table->decimal('monthly_hours', 6, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('businesses')->onDelete('restrict');
            $table->unique(['business_id', 'name']);
            // Cible des clés étrangères composites (business_id, x_id).
            $table->unique(['business_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_types');
    }
};
