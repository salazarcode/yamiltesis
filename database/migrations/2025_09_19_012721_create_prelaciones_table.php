<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('prelaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('materia_id')->constrained('materias')->cascadeOnDelete();
            $table->foreignId('prelada_por_materia_id')->constrained('materias')->cascadeOnDelete();
            $table->timestamps();

            // Índice único para evitar duplicados
            $table->unique(['materia_id', 'prelada_por_materia_id']);

            // Índices para mejorar performance en consultas
            $table->index('materia_id');
            $table->index('prelada_por_materia_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prelaciones');
    }
};