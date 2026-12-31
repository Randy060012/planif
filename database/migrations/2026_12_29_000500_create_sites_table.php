<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name', 150);
            $table->string('code', 30);
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('manager_name', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('import_id')->nullable();
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('businesses')->onDelete('restrict');
            $table->foreign(['business_id', 'import_id'])->references(['business_id', 'id'])->on('imports')->onDelete('restrict');
            $table->unique(['business_id', 'code']);
            // Cible des clés étrangères composites (business_id, x_id).
            $table->unique(['business_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};
