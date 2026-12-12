<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cria as tabelas do módulo Checklist.
     */
    public function up(): void
    {
        Schema::create('checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('setor_id')->constrained('setores')->restrictOnDelete();
            $table->string('titulo', 150);
            $table->text('descricao')->nullable();
            $table->string('status', 20)->default('aberto');
            $table->timestamps();
        });

        Schema::create('checklist_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_id')->constrained('checklists')->cascadeOnDelete();
            $table->string('descricao', 255);
            $table->boolean('concluido')->default(false);
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('chamado_checklist', function (Blueprint $table) {
            $table->foreignId('chamado_id')->constrained('chamados')->cascadeOnDelete();
            $table->foreignId('checklist_id')->constrained('checklists')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['chamado_id', 'checklist_id']);
        });
    }

    /**
     * Remove as tabelas do módulo Checklist.
     */
    public function down(): void
    {
        Schema::dropIfExists('chamado_checklist');
        Schema::dropIfExists('checklist_itens');
        Schema::dropIfExists('checklists');
    }
};
