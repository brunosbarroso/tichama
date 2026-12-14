<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cria a tabela tipos_checklists e adiciona tipo_checklist_id obrigatório em checklists.
     */
    public function up(): void
    {
        Schema::create('tipos_checklists', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120)->unique();
            $table->timestamps();
        });

        Schema::table('checklists', function (Blueprint $table) {
            $table->unsignedBigInteger('tipo_checklist_id')->nullable()->after('area_id');
        });

        if (DB::table('checklists')->exists()) {
            $agora = now();
            $tipoPadraoId = DB::table('tipos_checklists')->insertGetId([
                'nome' => 'Geral',
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);

            DB::table('checklists')
                ->whereNull('tipo_checklist_id')
                ->update(['tipo_checklist_id' => $tipoPadraoId]);
        }

        Schema::table('checklists', function (Blueprint $table) {
            $table->unsignedBigInteger('tipo_checklist_id')->nullable(false)->change();
            $table->foreign('tipo_checklist_id')
                ->references('id')
                ->on('tipos_checklists')
                ->restrictOnDelete();
        });
    }

    /**
     * Remove o campo tipo_checklist_id e a tabela tipos_checklists.
     */
    public function down(): void
    {
        Schema::table('checklists', function (Blueprint $table) {
            $table->dropForeign(['tipo_checklist_id']);
            $table->dropColumn('tipo_checklist_id');
        });

        Schema::dropIfExists('tipos_checklists');
    }
};
