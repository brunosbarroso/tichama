<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adiciona status e observação aos itens de checklist.
     */
    public function up(): void
    {
        Schema::table('checklist_itens', function (Blueprint $table) {
            $table->string('status', 20)->default('pendente')->after('concluido');
            $table->text('observacao')->nullable()->after('status');
        });

        DB::table('checklist_itens')
            ->where('concluido', true)
            ->update(['status' => 'concluido']);
    }

    /**
     * Remove os campos status e observação dos itens de checklist.
     */
    public function down(): void
    {
        Schema::table('checklist_itens', function (Blueprint $table) {
            $table->dropColumn(['status', 'observacao']);
        });
    }
};
