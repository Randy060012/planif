<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('matricule', 40);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->unsignedBigInteger('home_site_id');
            $table->unsignedBigInteger('contract_type_id');
            $table->decimal('weekly_hours_override', 5, 2)->nullable();
            $table->decimal('monthly_hours_override', 6, 2)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('import_id')->nullable();
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('businesses')->onDelete('restrict');
            $table->foreign(['business_id', 'home_site_id'])->references(['business_id', 'id'])->on('sites')->onDelete('restrict');
            $table->foreign(['business_id', 'contract_type_id'])->references(['business_id', 'id'])->on('contract_types')->onDelete('restrict');
            $table->foreign(['business_id', 'import_id'])->references(['business_id', 'id'])->on('imports')->onDelete('restrict');
            $table->unique(['business_id', 'matricule']);
            // Cible des clés étrangères composites (business_id, x_id).
            $table->unique(['business_id', 'id']);
            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'last_name', 'first_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
