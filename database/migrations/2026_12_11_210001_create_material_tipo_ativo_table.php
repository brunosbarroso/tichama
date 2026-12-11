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
        Schema::create('material_tipo_ativo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('materiais')->cascadeOnDelete();
            $table->foreignId('tipo_ativo_id')->constrained('tipos_ativos')->cascadeOnDelete();

            $table->unique(['material_id', 'tipo_ativo_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_tipo_ativo');
    }
};
