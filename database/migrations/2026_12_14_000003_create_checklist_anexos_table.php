<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cria a tabela de fotos e arquivos vinculados a checklists e itens de checklist.
     */
    public function up(): void
    {
        Schema::create('checklist_anexos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_id')->constrained('checklists')->cascadeOnDelete();
            $table->foreignId('checklist_item_id')->nullable()->constrained('checklist_itens')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nome_original', 255);
            $table->string('caminho', 500);
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('tamanho')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Remove a tabela de anexos de checklists.
     */
    public function down(): void
    {
        Schema::dropIfExists('checklist_anexos');
    }
};
